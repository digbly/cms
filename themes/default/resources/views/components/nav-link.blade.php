@php
    $label = $item['label'] ?? '';
    $url = $item['url'] ?? null;
    $target = $item['target'] ?? null;

    // A menu destination is internal only when it is a root-relative path or an
    // in-page anchor; anything else (absolute, protocol-relative, mailto:, tel:)
    // leaves the site and uses a plain anchor.
    $isInternal = is_string($url) && $url !== '' && (str_starts_with($url, '/') || str_starts_with($url, '#'));
@endphp
@if (! is_string($url) || $url === '')
    <span class="{{ $class }}">{{ $label }}</span>
@elseif ($isInternal)
    <a href="{{ $url }}"@if ($target) target="{{ $target }}"@endif class="{{ $class }}">{{ $label }}</a>
@else
    <a href="{{ $url }}" target="{{ $target ?? '_blank' }}" rel="noreferrer" class="{{ $class }}">{{ $label }}</a>
@endif
