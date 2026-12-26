<?php

namespace Modules\Admin\Http\Controllers\Admin;

use Digbly\Core\Http\Controllers\Controller;
use Digbly\Core\Models\Menus\Menu;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Modules\Admin\Actions\Menu\UpdateMenu;
use Modules\Admin\Enums\MenuPermission;
use Modules\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Modules\Admin\Http\Requests\Admin\MenuRequest;
use Modules\Admin\Http\Resources\MenuResource;
use Modules\Admin\Support\MenuCatalog;

class MenuController extends Controller
{
    use AuthorizesAdmin;

    public function index(Request $request, MenuCatalog $catalog): View
    {
        $menus = Menu::withDataItems()->orderBy('name')->get();

        $menuData = MenuResource::collection($menus)->resolve();
        $homeItems = $this->homeItemFlags($menus);
        $menuData = array_map(
            fn (array $menu): array => array_merge($menu, [
                'items' => $this->withHomeFlag($menu['items'] ?? [], $homeItems),
            ]),
            $menuData
        );

        return view('admin::menus.index', [
            'title' => __('admin.menus.title'),
            'menus' => $menuData,
            'boxes' => $catalog->boxes(),
            'locations' => $catalog->locations(),
            'selectedMenuId' => $request->query('menu'),
            'abilities' => [
                'create' => $this->allows($request, MenuPermission::Create->value),
                'update' => $this->allows($request, MenuPermission::Update->value),
                'delete' => $this->allows($request, MenuPermission::Delete->value),
            ],
        ]);
    }

    /**
     * JSON feed of the items available inside a builder box (session-authenticated).
     */
    public function boxItems(string $box, Request $request): JsonResponse
    {
        return response()->json([
            'results' => app(MenuCatalog::class)->boxItems($box, $request->string('q')->toString()),
        ]);
    }

    public function store(MenuRequest $request): RedirectResponse
    {
        $menu = Menu::create([
            'name' => $request->validated('name'),
        ]);

        return redirect()
            ->route('admin.menus.index', ['menu' => $menu->getKey()])
            ->with('success', __('admin.menus.notices.created'));
    }

    public function update(MenuRequest $request, Menu $menu): RedirectResponse
    {
        app(UpdateMenu::class)->handle(
            $menu,
            $request->validated('name'),
            json_decode($request->validated('content'), true, 512, JSON_THROW_ON_ERROR),
            $request->validated('locale') ?? app()->getLocale(),
            $request->has('location') ? (array) $request->input('location', []) : null,
        );

        return back()->with('success', __('admin.menus.notices.updated'));
    }

    public function destroy(Menu $menu): RedirectResponse
    {
        $menu->delete();

        return back()->with('success', __('admin.menus.notices.deleted'));
    }

    /**
     * Collect the ids of menu items flagged as the home link so the builder can
     * send the flag back when the menu is saved.
     *
     * @param  Collection<int, Menu>  $menus
     * @return array<string, true>
     */
    protected function homeItemFlags(Collection $menus): array
    {
        $flags = [];

        $walk = function ($items) use (&$walk, &$flags): void {
            foreach ($items as $item) {
                if ($item->is_home) {
                    $flags[(string) $item->getKey()] = true;
                }

                $walk($item->children);
            }
        };

        foreach ($menus as $menu) {
            $walk($menu->items);
        }

        return $flags;
    }

    /**
     * Add the home flag to every resolved menu item (MenuItemResource does not
     * expose it, but the builder needs it to preserve the setting on save).
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<string, true>  $flags
     * @return array<int, array<string, mixed>>
     */
    protected function withHomeFlag(array $items, array $flags): array
    {
        return array_map(function (array $item) use ($flags): array {
            $item['is_home'] = isset($flags[(string) ($item['id'] ?? '')]);

            if (! empty($item['children'])) {
                $item['children'] = $this->withHomeFlag($item['children'], $flags);
            }

            return $item;
        }, $items);
    }
}
