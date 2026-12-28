@props(['title', 'eyebrow', 'intro', 'icon' => 'tag'])
@once
    @push('styles')<link rel="stylesheet" href="{{ asset('css/promotion-headers.css') }}">@endpush
@endonce
<header class="page-header f15-page-header">
    <div class="f15-heading-group">
        <span class="f15-heading-icon" aria-hidden="true"><svg viewBox="0 0 24 24">@if ($icon === 'home')<path d="m3 10 9-7 9 7v10H3Z"/><path d="M9 20v-7h6v7"/>@else<path d="m21 13-8 8L3 11V3h8Z"/><circle cx="8" cy="8" r="1.5"/>@endif</svg></span>
        <div class="f15-heading-copy"><p class="eyebrow">{{ $eyebrow }}</p><div class="f15-title-row"><h1>{{ $title }}</h1>{{ $meta ?? '' }}</div><p class="page-intro">{{ $intro }}</p></div>
    </div>
    @if ($slot->isNotEmpty())<div class="f15-header-actions">{{ $slot }}</div>@endif
</header>
