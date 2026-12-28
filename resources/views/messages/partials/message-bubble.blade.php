<article class="message-row{{ $message['is_mine'] ? ' is-mine' : ' is-theirs' }}{{ $message['deleted_at'] ? ' is-deleted' : '' }}" data-message-id="{{ $message['id'] }}" data-message-direction="{{ $message['is_mine'] ? 'outgoing' : 'incoming' }}" data-update-url="{{ $message['update_url'] }}" data-delete-url="{{ $message['delete_url'] }}">
    <div class="message-bubble">
        <p data-message-body>{{ $message['body'] }}</p>
        <footer>
            <time datetime="{{ $message['created_at'] }}">{{ \Illuminate\Support\Carbon::parse($message['created_at'])->format('M j, g:i A') }}</time>
            <span data-message-edited @if (! $message['edited_at'] || $message['deleted_at']) hidden @endif>Edited</span>
            @if ($message['is_mine'])
                <span data-message-receipt @if ($message['deleted_at'] || $message['id'] > ($history['partner_read_through_id'] ?? 0)) hidden @endif>Read</span>
            @endif
        </footer>
    </div>
    @if ($message['is_mine'] && ! $message['deleted_at'])
        @include('messages.partials.message-actions')
    @endif
</article>
