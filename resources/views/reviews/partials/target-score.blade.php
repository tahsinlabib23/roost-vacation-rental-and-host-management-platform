<a class="listing-review-panel" href="{{ $url }}">
    <span class="listing-review-panel-top"><span class="published-target-icon" aria-hidden="true"><svg viewBox="0 0 24 24">@if ($label === 'Host rating')<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>@else<path d="m3 10 9-7 9 7v10H3Z"/><path d="M9 20v-7h6v7"/>@endif</svg></span><span class="listing-review-panel-label">{{ $label }}</span></span>
    <span class="listing-review-panel-score"><strong>{{ $score['count'] ? number_format($score['average'], 1) : '—' }} <small>/ 5</small></strong><span aria-hidden="true">★</span></span>
    <span class="listing-review-panel-target">{{ $target }}</span>
    <small>{{ $score['count'] ? 'Based on '.$score['count'].' '.str('review')->plural($score['count']) : 'No reviews yet' }}</small>
    <span class="listing-review-panel-link">{{ $linkLabel }} <span aria-hidden="true">→</span></span>
</a>
