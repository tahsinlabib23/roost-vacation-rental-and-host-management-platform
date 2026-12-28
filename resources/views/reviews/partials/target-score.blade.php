<a class="listing-review-panel" href="{{ $url }}">
    <span class="listing-review-panel-label">{{ $label }}</span>
    <strong>{{ $score['count'] ? number_format($score['average'], 1).' / 5' : 'No reviews yet' }}</strong>
    <span>{{ $target }}</span>
    <small>{{ $score['count'] }} {{ str('review')->plural($score['count']) }}</small>
    <span class="listing-review-panel-link">{{ $linkLabel }} <span aria-hidden="true">→</span></span>
</a>
