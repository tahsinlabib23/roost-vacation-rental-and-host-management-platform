<section class="review-section review-form-section" aria-labelledby="{{ $target }}-heading">
    <header class="review-form-heading"><span class="review-detail-icon" aria-hidden="true"><svg viewBox="0 0 24 24">@if ($target === 'property')<path d="m3 10 9-7 9 7v10H3Z"/><path d="M9 20v-7h6v7"/>@else<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>@endif</svg></span>
    <div><p class="eyebrow">{{ $target === 'property' ? 'Property review' : ($target === 'host' ? 'Host review' : 'Guest review') }}</p>
    <h2 id="{{ $target }}-heading">{{ $heading }}</h2><p>{{ $description }}</p></div></header>
    <div class="review-form-body"><div class="review-form-rating">
    <fieldset class="review-rating" @error($target.'_rating') aria-describedby="{{ $target }}-rating-error" @enderror>
        <legend>Overall rating <span aria-hidden="true">*</span></legend>
        <div class="review-stars">
            @for ($star = 1; $star <= 5; $star++)
                <label><input type="radio" name="{{ $target }}_rating" value="{{ $star }}" required @checked((string) old($target.'_rating', isset($editingReview) ? $editingReview->{$target.'_rating'} : null) === (string) $star)><span aria-hidden="true">★</span><span class="review-sr-only">{{ $star }} {{ $star === 1 ? 'star' : 'stars' }} out of 5</span></label>
            @endfor
        </div>
    </fieldset>
    <div class="review-rating-status"><span class="review-rating-value" data-rating-score aria-hidden="true">— / 5</span><p class="review-rating-selection" data-rating-selection role="status">Choose a rating from 1 to 5</p></div>
    @error($target.'_rating')<p class="review-field-error" id="{{ $target }}-rating-error">{{ $message }}</p>@enderror
    </div><div class="review-form-text">
    <label class="review-text-label" for="{{ $target }}-review">Written review <span aria-hidden="true">*</span></label>
    <textarea id="{{ $target }}-review" name="{{ $target }}_review" rows="4" maxlength="500" required data-review-text aria-describedby="{{ $target }}-count{{ $errors->has($target.'_review') ? ' '.$target.'-text-error' : '' }}" @if($errors->has($target.'_review')) aria-invalid="true" @endif placeholder="{{ $target === 'guest' ? 'Share your experience with communication, care and house rules…' : ($target === 'host' ? 'Share your experience with communication and hospitality…' : 'Share your experience with comfort, cleanliness and the location…') }}">{{ old($target.'_review', isset($editingReview) ? $editingReview->{$target.'_review'} : '') }}</textarea>
    <p class="review-counter" id="{{ $target }}-count"><span data-review-count>{{ mb_strlen((string) old($target.'_review', isset($editingReview) ? $editingReview->{$target.'_review'} : '')) }}</span> / 500 characters</p>
    @error($target.'_review')<p class="review-field-error" id="{{ $target }}-text-error">{{ $message }}</p>@enderror
    </div></div>
</section>
