<?php

namespace Modules\Admin\Http\Controllers\Admin;

use Digbly\Core\Enums\PageStatus;
use Digbly\Core\Http\Controllers\Controller;
use Digbly\Core\Models\Pages\Page;
use Digbly\Core\Support\HtmlSanitizer;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Modules\Admin\Enums\PagePermission;
use Modules\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Modules\Admin\Http\Requests\Admin\IndexPageRequest;
use Modules\Admin\Http\Requests\Admin\PageRequest;
use Modules\Admin\Http\Resources\PageResource;

class PageController extends Controller
{
    use AuthorizesAdmin;

    public function index(IndexPageRequest $request): View
    {
        $filters = $request->validated();

        $pages = Page::query()
            ->withTranslation()
            ->when(
                $filters['search'] ?? null,
                fn (Builder $query, string $search) => $query->whereHas(
                    'translations',
                    fn (Builder $query) => $query->where('title', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                )
            )
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->orderByDesc('created_at')
            ->paginate((int) ($filters['per_page'] ?? 15))
            ->withQueryString()
            ->through(fn (Page $page): array => PageResource::make($page)->resolve());

        return view('admin::pages.index', [
            'title' => __('admin.pages.title'),
            'pages' => $pages,
            'filters' => [
                'search' => $filters['search'] ?? null,
                'status' => $filters['status'] ?? null,
            ],
            'abilities' => [
                'create' => $this->allows($request, PagePermission::Create->value),
                'update' => $this->allows($request, PagePermission::Update->value),
                'delete' => $this->allows($request, PagePermission::Delete->value),
            ],
        ]);
    }

    public function store(PageRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data = $this->sanitizeContent($data);

        $page = Page::create([
            'status' => $data['status'] ?? PageStatus::Published->value,
            'template' => $data['template'] ?? null,
        ]);

        $page->fillTranslation($data['locale'] ?? app()->getLocale(), $data);

        return back()->with('success', __('admin.pages.notices.created'));
    }

    public function update(PageRequest $request, Page $page): RedirectResponse
    {
        $data = $request->validated();
        $data = $this->sanitizeContent($data);

        $page->status = $data['status'] ?? $page->status?->value ?? PageStatus::Published->value;

        if (array_key_exists('template', $data)) {
            $page->template = $data['template'];
        }

        $page->save();

        $page->fillTranslation($data['locale'] ?? app()->getLocale(), $data);

        return back()->with('success', __('admin.pages.notices.updated'));
    }

    public function destroy(Page $page): RedirectResponse
    {
        $page->delete();

        return back()->with('success', __('admin.pages.notices.deleted'));
    }

    /**
     * Sanitize rich-text content against the shared allowlist before storage so
     * page HTML cannot execute scripts when rendered publicly.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function sanitizeContent(array $data): array
    {
        if (isset($data['content']) && is_string($data['content'])) {
            $data['content'] = app(HtmlSanitizer::class)->sanitize($data['content']);
        }

        return $data;
    }
}
