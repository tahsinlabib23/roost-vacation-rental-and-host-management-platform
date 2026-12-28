<section class="message-search-results" aria-labelledby="message-search-results-heading">
    <div class="messages-section-heading">
        <h2 id="message-search-results-heading">Search results</h2>
        <span>{{ $results->total() }} found</span>
    </div>

    @if ($results->isEmpty())
        <div class="messages-empty-state">
            <h3>No matching host</h3>
            <p>Check the full email address and try again. Only hosts with published properties appear here.</p>
        </div>
    @else
        @foreach ($results as $result)
            @php
                $isSubmittedHost = (int) old('property_id') === $result['property_id'];
            @endphp
            <article class="message-search-result host-result-card">
                <div class="host-result-header">
                    <div class="host-result-identity">
                        <h3>{{ $result['host']['name'] }}</h3>
                        <p>{{ $result['host']['email'] }}</p>
                    </div>
                    @if ($result['existing_conversation_url'])
                        <a class="primary-button" href="{{ $result['existing_conversation_url'] }}">Continue conversation</a>
                    @endif
                </div>

                @unless ($result['existing_conversation_url'])
                    <details class="host-result-start" @if ($isSubmittedHost) open @endif>
                        <summary class="primary-button">Start conversation</summary>
                        <form method="POST" action="{{ route('messages.conversations.store') }}" class="first-message-form" data-message-form data-start-conversation>
                            @csrf
                            <input type="hidden" name="property_id" value="{{ $result['property_id'] }}">
                            <input type="hidden" name="client_message_id" value="{{ $isSubmittedHost ? old('client_message_id') : (string) \Illuminate\Support\Str::uuid() }}">
                            <div class="form-field">
                                <label for="first-message-{{ $result['host']['id'] }}">Your first message</label>
                                <textarea id="first-message-{{ $result['host']['id'] }}" name="body" rows="3" required maxlength="2000" placeholder="Write your message to the host…">{{ $isSubmittedHost ? old('body') : '' }}</textarea>
                            </div>
                            <button class="primary-button" type="submit">Send message</button>
                            <p class="message-form-status" role="status" aria-live="polite" hidden data-form-status></p>
                        </form>
                    </details>
                @endunless
            </article>
        @endforeach
    @endif
</section>
