<?php

namespace App\Http\Middleware;

use App\Facades\Menu;
use App\Support\AdminTranslations;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shares the data every Blade layout needs (authenticated user, admin sidebar,
 * flash messages and locale) with the view layer.
 */
class ShareAdminViewData
{
    public function handle(Request $request, Closure $next): Response
    {
        View::share([
            'authUser' => $this->user($request),
            'adminMenu' => fn (): array => $this->adminMenu($request),
            'adminPrefix' => (string) config('app.admin_prefix', 'admin'),
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
                'warning' => $request->session()->get('warning'),
            ],
            'locale' => app()->getLocale(),
            'adminLocales' => fn (): array => app(AdminTranslations::class)->locales(),
        ]);

        return $next($request);
    }

    /**
     * Serializable representation of the authenticated user.
     *
     * @return array<string, mixed>|null
     */
    protected function user(Request $request): ?array
    {
        $user = $request->user();

        if ($user === null) {
            return null;
        }

        return [
            'id' => $user->getKey(),
            'name' => $user->name,
            'email' => $user->email,
            'avatar_url' => method_exists($user, 'avatarUrl') ? $user->avatarUrl() : null,
            'is_super_admin' => method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin(),
            'permissions' => method_exists($user, 'permissionNames') ? $user->permissionNames() : [],
        ];
    }

    /**
     * Admin sidebar tree filtered by the current user's permissions.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function adminMenu(Request $request): array
    {
        $user = $request->user();
        $permissions = $user && method_exists($user, 'permissionNames')
            ? $user->permissionNames()
            : [];

        $isSuperAdmin = in_array('*', $permissions, true);

        $filter = function (Collection $items) use (&$filter, $isSuperAdmin, $permissions): array {
            return $items
                ->map(function (array $item) use ($filter): array {
                    $item['children'] = $filter(collect($item['children'] ?? []));

                    return $item;
                })
                ->filter(function (array $item) use ($isSuperAdmin, $permissions): bool {
                    $permission = $item['permission'] ?? null;
                    $granted = $permission === null
                        || $isSuperAdmin
                        || in_array($permission, $permissions, true);

                    // Keep granted items that are links or still have children.
                    return $granted && (($item['to'] ?? null) !== null || $item['children'] !== []);
                })
                ->values()
                ->all();
        };

        return Cache::remember(
            'admin.menu.'.app()->getLocale().'.'.($user?->getKey() ?? 'guest').'.'.$isSuperAdmin.'.'.md5(implode(',', $permissions)),
            now()->addMinutes(5),
            fn (): array => $filter(Menu::tree('admin'))
        );
    }
}
