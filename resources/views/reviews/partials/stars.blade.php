<span class="review-display-stars" role="img" aria-label="{{ number_format($rating, 1) }} out of 5 stars">
    @for ($position = 1; $position <= 5; $position++)
        <span class="star-fill-{{ max(0, min(10, (int) round(($rating - $position + 1) * 10))) }}" aria-hidden="true">★</span>
    @endfor
</span>
