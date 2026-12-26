<?php

namespace App\Http\Middleware;

use App\Facades\Menu;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shares the data every Blade layout needs (authenticated user, admin sidebar,
 * flash messages and locale) with the view layer.
 */
class ShareAdminViewData
{
    /**
     * Permission names resolved once per request for the current user.
     *
     * @var list<string>|null
     */
    protected ?array $permissions = null;

    public function handle(Request $request, Closure $next): Response
    {
        View::share([
            'authUser' => fn (): ?array => $this->user($request),
            'adminMenu' => fn (): array => $this->adminMenu($request),
            'adminPrefix' => (string) config('app.admin_prefix', 'admin'),
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
                'warning' => $request->session()->get('warning'),
            ],
            'locale' => app()->getLocale(),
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
            'permissions' => $this->permissions($user),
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
        $permissions = $this->permissions($user);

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

        return $filter(Menu::tree('admin'));
    }

    /**
     * Permission names of a user, memoised for the current request so the
     * layout's user payload and the sidebar filter do not query twice.
     *
     * @return list<string>
     */
    protected function permissions($user): array
    {
        if ($user === null || ! method_exists($user, 'permissionNames')) {
            return [];
        }

        return $this->permissions ??= $user->permissionNames();
    }
}
