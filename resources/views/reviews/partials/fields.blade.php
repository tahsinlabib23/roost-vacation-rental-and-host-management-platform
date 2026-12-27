<section class="review-section review-form-section" aria-labelledby="{{ $target }}-heading">
    <p class="eyebrow">{{ $target === 'property' ? 'The place' : ($target === 'host' ? 'Your host' : 'Your guest') }}</p>
    <h2 id="{{ $target }}-heading">{{ $heading }}</h2><p>{{ $description }}</p>
    <fieldset class="review-rating" @error($target.'_rating') aria-describedby="{{ $target }}-rating-error" @enderror>
        <legend>Rating <span aria-hidden="true">*</span></legend>
        <div class="review-stars">
            @for ($star = 1; $star <= 5; $star++)
                <label><input type="radio" name="{{ $target }}_rating" value="{{ $star }}" required @checked((string) old($target.'_rating') === (string) $star)><span aria-hidden="true">★</span><span class="review-sr-only">{{ $star }} {{ $star === 1 ? 'star' : 'stars' }} out of 5</span></label>
            @endfor
        </div>
    </fieldset>
    @error($target.'_rating')<p class="review-field-error" id="{{ $target }}-rating-error">{{ $message }}</p>@enderror
    <label class="review-text-label" for="{{ $target }}-review">Written review <span aria-hidden="true">*</span></label>
    <textarea id="{{ $target }}-review" name="{{ $target }}_review" rows="5" maxlength="500" required data-review-text aria-describedby="{{ $target }}-count{{ $errors->has($target.'_review') ? ' '.$target.'-text-error' : '' }}" @if($errors->has($target.'_review')) aria-invalid="true" @endif placeholder="Share your experience…">{{ old($target.'_review') }}</textarea>
    <p class="review-counter" id="{{ $target }}-count"><span data-review-count>{{ mb_strlen((string) old($target.'_review', '')) }}</span> / 500 characters</p>
    @error($target.'_review')<p class="review-field-error" id="{{ $target }}-text-error">{{ $message }}</p>@enderror
</section>
