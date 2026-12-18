{{-- Shared by the add and edit forms. $cleaner is null when adding. --}}
<div class="booking-field">
    <label for="cleaner-name">Name</label>
    <input id="cleaner-name" name="name" type="text" required maxlength="100" autocomplete="off" value="{{ old('name', $cleaner?->name) }}" @error('name') aria-invalid="true" @enderror>
    @error('name')<p class="booking-note is-problem">{{ $message }}</p>@enderror
</div>
<div class="booking-field">
    <label for="cleaner-phone">Phone</label>
    <input id="cleaner-phone" name="phone" type="tel" required maxlength="25" autocomplete="off" value="{{ old('phone', $cleaner?->phone) }}" @error('phone') aria-invalid="true" @enderror>
    @error('phone')<p class="booking-note is-problem">{{ $message }}</p>@enderror
</div>
<div class="booking-field">
    <label for="cleaner-email">Email <span>(optional)</span></label>
    <input id="cleaner-email" name="email" type="email" maxlength="255" autocomplete="off" value="{{ old('email', $cleaner?->email) }}" @error('email') aria-invalid="true" @enderror>
    @error('email')<p class="booking-note is-problem">{{ $message }}</p>@enderror
</div>
<div class="booking-field">
    <label for="cleaner-notes">Notes <span>(optional)</span></label>
    <textarea id="cleaner-notes" name="notes" rows="3" maxlength="1000" placeholder="Working days, areas covered, rates" @error('notes') aria-invalid="true" @enderror>{{ old('notes', $cleaner?->notes) }}</textarea>
    @error('notes')<p class="booking-note is-problem">{{ $message }}</p>@enderror
</div>
