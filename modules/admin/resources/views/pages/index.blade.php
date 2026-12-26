@extends('admin::layouts.app')

@section('content')
    @php
        $rows = $pages->items();
        $formFields = ['title', 'slug', 'content', 'description', 'status', 'template', 'locale'];
        $hasFormErrors = $errors->hasAny($formFields);
        $initialEditing = null;

        // Reopen the create/edit modal when validation fails so the inline
        // errors and the old input stay visible.
        if ($hasFormErrors && old('page_id')) {
            $pageId = (string) old('page_id');

            foreach ($rows as $row) {
                if ((string) $row['id'] === $pageId) {
                    $initialEditing = $row;
                    break;
                }
            }

            if ($initialEditing === null) {
                $initialEditing = [
                    'id' => $pageId,
                    'title' => old('title', ''),
                    'slug' => old('slug', ''),
                    'content' => old('content', ''),
                    'description' => old('description', ''),
                    'status' => old('status', 'published'),
                    'template' => old('template', ''),
                    'created_at' => null,
                ];
            }
        }

        $initialStatus = old('status', 'published');
        $initialStatus = in_array($initialStatus, ['published', 'draft'], true) ? $initialStatus : 'published';

        $deleteMessage = trans_or(
            'admin.pages.deleteDialog.description',
            'Are you sure you want to delete this page? This cannot be undone.'
        );

        $emptyTitle = trans_or('admin.pages.empty', 'No pages found.');
        $emptyHint = trans_or('admin.pages.emptyHint', 'Create your first page to get started.');

        $actionButton = 'rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800';
    @endphp

    <div
        x-data="{
            formOpen: @js($hasFormErrors),
            editing: @js($initialEditing),
            deleteTarget: null,
            slugTouched: @js($initialEditing !== null),
            createUrl: @js(route('admin.pages.store')),
            updateUrlTemplate: @js(route('admin.pages.update', ['page' => '__PAGE__'])),
            deleteUrlTemplate: @js(route('admin.pages.destroy', ['page' => '__PAGE__'])),
            deleteMessage: @js($deleteMessage),
            createTitle: @js(trans_or('admin.pages.form.createTitle', 'Create page')),
            editTitle: @js(trans_or('admin.pages.form.editTitle', 'Edit page')),
            createLabel: @js(trans_or('admin.pages.form.create', 'Create')),
            saveLabel: @js(trans_or('admin.pages.form.save', 'Save')),
            urlFor(template, id) {
                return template.replace('__PAGE__', encodeURIComponent(id));
            },
            slugify(value) {
                return (value || '')
                    .toLowerCase()
                    .trim()
                    .replace(/[^a-z0-9]+/g, '-')
                    .replace(/(^-|-$)/g, '');
            },
            setEditor(html) {
                if (window.RichEditor) {
                    window.RichEditor.set('#page-content', html ?? '');
                }
            },
            openCreate() {
                this.editing = null;
                this.slugTouched = false;

                if (this.$refs.titleInput) this.$refs.titleInput.value = '';
                if (this.$refs.slugInput) this.$refs.slugInput.value = '';
                if (this.$refs.descriptionInput) this.$refs.descriptionInput.value = '';
                if (this.$refs.statusInput) this.$refs.statusInput.value = 'published';
                if (this.$refs.templateInput) this.$refs.templateInput.value = '';

                this.setEditor('');
                this.formOpen = true;
            },
            openEdit(page) {
                this.editing = page;
                this.slugTouched = true;

                if (this.$refs.titleInput) this.$refs.titleInput.value = page.title ?? '';
                if (this.$refs.slugInput) this.$refs.slugInput.value = page.slug ?? '';
                if (this.$refs.descriptionInput) this.$refs.descriptionInput.value = page.description ?? '';
                if (this.$refs.statusInput) this.$refs.statusInput.value = page.status ?? 'published';
                if (this.$refs.templateInput) this.$refs.templateInput.value = page.template ?? '';

                this.setEditor(page.content ?? '');
                this.formOpen = true;
            },
            closeForm() {
                this.formOpen = false;
            },
            onTitleInput(event) {
                if (this.editing || this.slugTouched) {
                    return;
                }

                if (this.$refs.slugInput) {
                    this.$refs.slugInput.value = this.slugify(event.target.value);
                }
            },
            prepareSubmit() {
                if (this.editing || !this.$refs.slugInput) {
                    return;
                }

                if (!this.$refs.slugInput.value.trim()) {
                    this.$refs.slugInput.value = this.slugify(this.$refs.titleInput ? this.$refs.titleInput.value : '');
                }
            },
            askDelete(page) {
                this.deleteTarget = page;
            },
            closeDelete() {
                this.deleteTarget = null;
            },
        }"
        @keydown.escape.window="if (deleteTarget) closeDelete(); else if (formOpen) closeForm();"
    >
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <h1 class="truncate text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $title }}</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ trans_or('admin.pages.subtitle', 'Create and manage the static pages of your site.') }}</p>
            </div>

            @if ($abilities['create'])
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.button icon="plus" @click="openCreate()">
                        {{ trans_or('admin.pages.addPage', 'Add page') }}
                    </x-ui.button>
                </div>
            @endif
        </div>

        <form method="GET" action="{{ route('admin.pages.index') }}" class="mb-4 flex flex-wrap items-center gap-3">
            <div class="min-w-[200px] flex-1">
                <x-ui.input
                    name="search"
                    icon="search"
                    :value="$filters['search'] ?? ''"
                    :placeholder="trans_or('admin.pages.filters.searchPlaceholder', 'Search pages...')"
                />
            </div>

            <div class="w-full sm:w-48">
                {{-- Distinct id: the create/edit modal also renders a `status` select. --}}
                <x-ui.select id="filter-status" name="status" onchange="this.form.requestSubmit()">
                    <option value="">{{ trans_or('admin.pages.filters.allStatuses', 'All statuses') }}</option>
                    <option value="published" @selected(($filters['status'] ?? null) === 'published')>{{ trans_or('admin.pages.status.published', 'Published') }}</option>
                    <option value="draft" @selected(($filters['status'] ?? null) === 'draft')>{{ trans_or('admin.pages.status.draft', 'Draft') }}</option>
                </x-ui.select>
            </div>

            <x-ui.button type="submit" variant="secondary">
                {{ trans_or('admin.pages.filters.search', 'Search') }}
            </x-ui.button>
        </form>

        <x-ui.card class="overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3">{{ trans_or('admin.pages.form.title', 'Title') }}</th>
                            <th class="px-4 py-3">{{ trans_or('admin.pages.form.slug', 'Slug') }}</th>
                            <th class="px-4 py-3">{{ trans_or('admin.pages.form.status', 'Status') }}</th>
                            <th class="px-4 py-3">{{ trans_or('admin.pages.form.template', 'Template') }}</th>
                            <th class="px-4 py-3">{{ trans_or('admin.pages.table.created', 'Created') }}</th>
                            <th class="px-4 py-3 text-right">{{ trans_or('admin.users.table.actions', 'Actions') }}</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                        @forelse ($rows as $page)
                            <tr class="transition hover:bg-slate-50/70 dark:hover:bg-white/[0.03]">
                                <td class="px-4 py-3 font-medium text-slate-800 dark:text-slate-100">{{ $page['title'] }}</td>
                                <td class="px-4 py-3 font-mono text-xs text-slate-500 dark:text-slate-400">/{{ $page['slug'] }}</td>
                                <td class="px-4 py-3">
                                    @if ($page['status'] === 'published')
                                        <x-ui.badge variant="emerald" dot size="sm">{{ trans_or('admin.pages.status.published', 'Published') }}</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="amber" dot size="sm">{{ trans_or('admin.pages.status.draft', 'Draft') }}</x-ui.badge>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-500 dark:text-slate-400">{{ $page['template'] ?: '—' }}</td>
                                <td class="px-4 py-3 text-xs text-slate-500 dark:text-slate-400">
                                    @if (! empty($page['created_at']))
                                        {{ \Illuminate\Support\Carbon::parse($page['created_at'])->format('M j, Y') }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-0.5">
                                        @if ($abilities['update'])
                                            <button
                                                type="button"
                                                title="{{ trans_or('admin.pages.form.editTitle', 'Edit page') }}"
                                                aria-label="{{ trans_or('admin.pages.form.editTitle', 'Edit page') }}"
                                                @click="openEdit(@js($page))"
                                                class="{{ $actionButton }}"
                                            >
                                                <i data-lucide="pencil" class="h-4 w-4"></i>
                                            </button>
                                        @endif
                                        @if ($abilities['delete'])
                                            <button
                                                type="button"
                                                title="{{ trans_or('admin.pages.deleteDialog.title', 'Delete page') }}"
                                                aria-label="{{ trans_or('admin.pages.deleteDialog.title', 'Delete page') }}"
                                                @click="askDelete({ id: @js($page['id']), title: @js($page['title']) })"
                                                class="rounded-lg p-2 text-rose-500 transition hover:bg-rose-50 dark:hover:bg-rose-500/10"
                                            >
                                                <i data-lucide="trash-2" class="h-4 w-4"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <div class="flex flex-col items-center justify-center px-6 py-14 text-center">
                                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-500">
                                            <i data-lucide="file-text" class="h-6 w-6"></i>
                                        </span>
                                        <p class="mt-4 text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $emptyTitle }}</p>
                                        @if ($emptyHint !== '' && ! str_contains($emptyTitle, $emptyHint))
                                            <p class="mt-1 max-w-sm text-sm text-slate-500 dark:text-slate-400">{{ $emptyHint }}</p>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <x-ui.pagination :paginator="$pages" class="border-t border-slate-100 dark:border-white/[0.06]" />
        </x-ui.card>

        {{-- Create / edit modal --}}
        <div
            x-show="formOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            @keydown.escape.window="closeForm()"
        >
            <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" @click="closeForm()"></div>

            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="page-form-title"
                class="relative max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xl shadow-slate-900/20 dark:border-white/10 dark:bg-slate-900 dark:shadow-black/50"
            >
                <div class="mb-4 flex items-center justify-between">
                    <h2 id="page-form-title" class="text-lg font-semibold tracking-tight text-slate-900 dark:text-white" x-text="editing ? editTitle : createTitle">{{ trans_or('admin.pages.form.createTitle', 'Create page') }}</h2>
                    <button type="button" @click="closeForm()" aria-label="Close" class="rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800">
                        <i data-lucide="x" class="h-5 w-5"></i>
                    </button>
                </div>

                <form method="POST" :action="editing ? urlFor(updateUrlTemplate, editing.id) : createUrl" class="space-y-4" novalidate @submit="prepareSubmit()">
                    @csrf
                    <input type="hidden" name="_method" value="PUT" :disabled="!editing" />
                    <input type="hidden" name="page_id" :value="editing ? editing.id : ''" />
                    <input type="hidden" name="locale" value="{{ $locale }}" />

                    <x-ui.input
                        name="title"
                        x-ref="titleInput"
                        :label="trans_or('admin.pages.form.title', 'Title')"
                        :value="old('title', '')"
                        maxlength="255"
                        required
                        @input="onTitleInput($event)"
                    />

                    <x-ui.input
                        name="slug"
                        x-ref="slugInput"
                        :label="trans_or('admin.pages.form.slug', 'Slug')"
                        :value="old('slug', '')"
                        maxlength="190"
                        required
                        @input="slugTouched = true"
                    />

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                            {{ trans_or('admin.pages.form.content', 'Content') }}
                        </label>

                        <x-ui.rich-text-editor
                            id="page-content"
                            name="content"
                            :value="old('content', '')"
                            media
                            :media-label="trans_or('admin.media.insertImage', 'Insert image')"
                        />

                        @if ($errors->first('content'))
                            <p class="mt-1 text-xs text-rose-500">{{ $errors->first('content') }}</p>
                        @endif
                    </div>

                    <x-ui.input
                        name="description"
                        x-ref="descriptionInput"
                        :label="trans_or('admin.pages.form.description', 'Description')"
                        :value="old('description', '')"
                        maxlength="500"
                    />

                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.select
                            name="status"
                            x-ref="statusInput"
                            :label="trans_or('admin.pages.form.status', 'Status')"
                        >
                            <option value="published" @selected($initialStatus === 'published')>{{ trans_or('admin.pages.status.published', 'Published') }}</option>
                            <option value="draft" @selected($initialStatus === 'draft')>{{ trans_or('admin.pages.status.draft', 'Draft') }}</option>
                        </x-ui.select>

                        <x-ui.input
                            name="template"
                            x-ref="templateInput"
                            :label="trans_or('admin.pages.form.template', 'Template')"
                            :value="old('template', '')"
                            placeholder="landing"
                            maxlength="100"
                        />
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <x-ui.button variant="outline" @click="closeForm()">
                            {{ trans_or('admin.pages.form.cancel', 'Cancel') }}
                        </x-ui.button>
                        <x-ui.button type="submit">
                            <span x-show="!editing">{{ trans_or('admin.pages.form.create', 'Create') }}</span>
                            <span x-show="editing" x-cloak>{{ trans_or('admin.pages.form.save', 'Save') }}</span>
                        </x-ui.button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Delete confirmation --}}
        <div
            x-show="deleteTarget !== null"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            @keydown.escape.window="closeDelete()"
        >
            <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" @click="closeDelete()"></div>

            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="delete-page-title"
                class="relative max-h-[90vh] w-full max-w-md overflow-y-auto rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xl shadow-slate-900/20 dark:border-white/10 dark:bg-slate-900 dark:shadow-black/50"
            >
                <div class="mb-4 flex items-center justify-between">
                    <h2 id="delete-page-title" class="text-lg font-semibold tracking-tight text-slate-900 dark:text-white">{{ trans_or('admin.pages.deleteDialog.title', 'Delete page') }}</h2>
                    <button type="button" @click="closeDelete()" aria-label="Close" class="rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800">
                        <i data-lucide="x" class="h-5 w-5"></i>
                    </button>
                </div>

                <p class="mb-5 text-sm text-slate-600 dark:text-slate-300" x-text="deleteMessage.replace(/\{\{name\}\}/g, deleteTarget ? deleteTarget.title : '')"></p>

                <div class="flex justify-end gap-2">
                    <x-ui.button variant="secondary" @click="closeDelete()">
                        {{ trans_or('admin.pages.deleteDialog.cancel', 'Cancel') }}
                    </x-ui.button>
                    <form method="POST" :action="deleteTarget ? urlFor(deleteUrlTemplate, deleteTarget.id) : '#'">
                        @csrf
                        @method('DELETE')
                        <x-ui.button type="submit" variant="danger">
                            {{ trans_or('admin.pages.deleteDialog.confirm', 'Delete') }}
                        </x-ui.button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
