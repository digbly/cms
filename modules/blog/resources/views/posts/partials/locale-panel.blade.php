@php
    $fieldPrefix = "translations[$locale]";
    $descriptionId = 'field-translations-'.preg_replace('/[^a-zA-Z0-9_-]+/', '-', $locale).'-description';
@endphp

<input type="hidden" name="{{ $fieldPrefix }}[locale]" value="{{ $locale }}" />

<x-ui.input
    name="{{ $fieldPrefix }}[title]"
    :label="trans_or('blog.posts.form.title', 'Title')"
    :value="$draft['title']"
    :placeholder="trans_or('blog.posts.form.titlePlaceholder', 'Post title')"
    data-field="title"
/>

<x-ui.input
    name="{{ $fieldPrefix }}[slug]"
    :label="trans_or('blog.posts.form.slug', 'Slug')"
    :value="$draft['slug']"
    :placeholder="trans_or('blog.posts.form.slugPlaceholder', 'post-slug')"
    data-field="slug"
/>

<div>
    <label for="{{ $descriptionId }}" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">
        {{ trans_or('blog.posts.form.description', 'Description') }}
    </label>
    <textarea
        id="{{ $descriptionId }}"
        name="{{ $fieldPrefix }}[description]"
        rows="2"
        data-field="description"
        class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-white/[0.08] dark:bg-slate-900/60 dark:text-white"
    >{{ $draft['description'] }}</textarea>
    @error("translations.$locale.description")
        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
    @enderror
</div>

<div>
    <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">
        {{ trans_or('blog.posts.form.content', 'Content') }}
    </label>
    <x-ui.rich-text-editor
        :name="$fieldPrefix.'[content]'"
        :value="$draft['content']"
        :placeholder="trans_or('blog.posts.form.contentPlaceholder', 'Write your post content...')"
        :media-label="trans_or('admin.media.insertImage', 'Insert image')"
        media
    />
    @error("translations.$locale.content")
        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
    @enderror
</div>
