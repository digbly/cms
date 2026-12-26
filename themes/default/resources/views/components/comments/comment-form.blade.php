@php
    $parentId = $parentId ?? null;
    $compact = $compact ?? false;
    $submitLabel = $submitLabel ?? 'Submit comment';
    $user = auth()->user();
    $fieldClass = 'w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20';
    $oldContent = (string) old('parent_id', '') === (string) ($parentId ?? '') ? old('content', '') : '';
@endphp
<form action="{{ home_url('posts/'.$postId.'/comments', app()->getLocale()) }}" method="POST" class="space-y-3">
    @csrf

    @if ($parentId !== null && $parentId !== '')
        <input type="hidden" name="parent_id" value="{{ $parentId }}">
    @endif

    <div class="{{ $compact ? 'grid gap-3' : 'grid gap-3 sm:grid-cols-2' }}">
        <div>
            <label class="mb-1 block text-xs font-semibold text-slate-600">Name</label>
            <input
                type="text"
                name="name"
                value="{{ old('name', $user?->name ?? '') }}"
                autocomplete="name"
                class="{{ $fieldClass }}"
            >
            @if (isset($errors) && $errors->has('name'))
                <p class="mt-1 text-xs text-rose-500">{{ $errors->first('name') }}</p>
            @endif
        </div>

        <div>
            <label class="mb-1 block text-xs font-semibold text-slate-600">Email</label>
            <input
                type="email"
                name="email"
                value="{{ old('email', $user?->email ?? '') }}"
                autocomplete="email"
                class="{{ $fieldClass }}"
            >
            @if (isset($errors) && $errors->has('email'))
                <p class="mt-1 text-xs text-rose-500">{{ $errors->first('email') }}</p>
            @endif
        </div>
    </div>

    <div>
        <label class="mb-1 block text-xs font-semibold text-slate-600">Comment</label>
        <textarea
            name="content"
            rows="{{ $compact ? 3 : 4 }}"
            class="{{ $fieldClass }}"
        >{{ $oldContent }}</textarea>
        @if (isset($errors) && $errors->has('content'))
            <p class="mt-1 text-xs text-rose-500">{{ $errors->first('content') }}</p>
        @endif
    </div>

    <button
        type="submit"
        class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-indigo-500 disabled:opacity-60"
    >
        {{ $submitLabel }}
    </button>
</form>
