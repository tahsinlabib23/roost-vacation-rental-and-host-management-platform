@can('update', $review)
    <div class="review-manage">
        <p>Edit or delete before your stay’s review deadline.</p>
        <div class="review-manage-actions">
            <a class="button button-secondary" href="{{ route('reviews.edit', $review) }}">Edit review</a>
            <form method="POST" action="{{ route('reviews.destroy', $review) }}" data-review-delete data-confirm-message="{{ $review->reviewer_role === 'guest' ? 'Delete your host and property feedback for this stay? Both will be removed, and the stay will return to Pending reviews until its original deadline.' : 'Delete your review of this guest? The stay will return to Pending reviews until its original deadline.' }}">
                @csrf
                @method('DELETE')
                <button class="button review-delete-button" type="submit">Delete review</button>
            </form>
        </div>
    </div>
@endcan
