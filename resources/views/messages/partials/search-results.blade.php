<section class="message-search-results" aria-labelledby="message-search-results-heading">
    <div class="messages-section-heading">
        <h2 id="message-search-results-heading">Search results</h2>
        <span>{{ $results->total() }} found</span>
    </div>

    @if ($results->isEmpty())
        <div class="messages-empty-state">
            <h3>No available properties for this host email</h3>
            <p>Check the full email address and try again. Only hosts with published properties appear here.</p>
        </div>
    @else
        <div class="search-result-list">
            @foreach ($results as $result)
                @php
                    $isSubmittedProperty = (int) old('property_id') === $result['property']['id'];
                @endphp
                <details class="message-search-result" @if ($isSubmittedProperty) open @endif>
                    <summary>
                        <span>
                            <strong>{{ $result['property']['title'] }}</strong>
                            <small>{{ $result['property']['location'] }}</small>
                        </span>
                        <span class="search-result-host">Hosted by {{ $result['host']['name'] }}<small>{{ $result['host']['email'] }}</small></span>
                    </summary>

                    @if ($result['existing_conversation_url'])
                        <div class="first-message-form">
                            <p>You already have a conversation with this host.</p>
                            <a class="primary-button" href="{{ $result['existing_conversation_url'] }}">Continue conversation</a>
                        </div>
                    @else
                    <form method="POST" action="{{ route('messages.conversations.store') }}" class="first-message-form" data-message-form data-start-conversation>
                        @csrf
                        <input type="hidden" name="property_id" value="{{ $result['property']['id'] }}">
                        <input type="hidden" name="client_message_id" value="{{ $isSubmittedProperty ? old('client_message_id') : (string) \Illuminate\Support\Str::uuid() }}">

                        <div class="form-field">
                            <label for="first-message-{{ $result['property']['id'] }}">Your first message</label>
                            <textarea id="first-message-{{ $result['property']['id'] }}" name="body" rows="4" required maxlength="2000" placeholder="Ask about the property or your stay…">{{ $isSubmittedProperty ? old('body') : '' }}</textarea>
                        </div>

                        <button class="primary-button" type="submit">Send first message</button>
                        <p class="message-form-status" role="status" aria-live="polite" hidden data-form-status></p>
                    </form>
                    @endif
                </details>
            @endforeach
        </div>

        @if ($results->hasPages())
            <nav class="messages-pagination" aria-label="Search result pages">
                @if ($results->onFirstPage())<span>Previous</span>@else<a href="{{ $results->previousPageUrl() }}">Previous</a>@endif
                <span>Page {{ $results->currentPage() }} of {{ $results->lastPage() }}</span>
                @if ($results->hasMorePages())<a href="{{ $results->nextPageUrl() }}">Next</a>@else<span>Next</span>@endif
            </nav>
        @endif
    @endif
</section>
