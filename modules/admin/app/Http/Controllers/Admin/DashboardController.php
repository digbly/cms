<?php

namespace Modules\Admin\Http\Controllers\Admin;

use Digbly\Core\Http\Controllers\Controller;
use Digbly\Core\Models\MediaItem;
use Digbly\Core\Models\Pages\Page;
use Illuminate\Contracts\View\View;
use Modules\Auth\Models\User;

class DashboardController extends Controller
{
    /**
     * Display the admin dashboard.
     */
    public function index(): View
    {
        return view('admin::dashboard.index', [
            'title' => __('admin.nav.dashboard'),
            'stats' => [
                ['label' => __('admin.nav.users'), 'value' => $this->userCount()],
                ['label' => __('admin.nav.pages'), 'value' => Page::query()->count()],
                ['label' => __('admin.nav.media'), 'value' => MediaItem::query()->count()],
            ],
        ]);
    }

    /**
     * Number of registered users.
     */
    protected function userCount(): int
    {
        return User::query()->count();
    }
}
