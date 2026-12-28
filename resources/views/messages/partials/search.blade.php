<section class="message-search" aria-labelledby="message-search-heading">
    <div class="messages-section-heading">
        <div>
            <p class="eyebrow">Start a conversation</p>
            <h2 id="message-search-heading">Find a host</h2>
        </div>
    </div>

    <p class="field-hint" id="message-search-help">Enter the host’s full email address, shown on their property page.</p>

    <form method="GET" action="{{ route('messages.search') }}" class="message-search-form" aria-describedby="message-search-help">
        <div class="form-field">
            <label for="host_email">Host email</label>
            <input id="host_email" name="host_email" type="email" required maxlength="255" value="{{ old('host_email', request('host_email')) }}" placeholder="host@example.com" autocomplete="off" autocapitalize="none" spellcheck="false" @error('host_email') aria-invalid="true" @enderror>
            @error('host_email')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        <button class="primary-button message-search-button" type="submit">Search</button>
    </form>
</section>
