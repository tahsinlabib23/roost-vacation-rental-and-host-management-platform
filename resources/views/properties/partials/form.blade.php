@php
    $isEditing = $property->exists;
    $defaultRooms = [[
        'name' => 'Bedroom 1',
        'room_type' => 'bedroom',
        'beds' => [['bed_type' => 'queen', 'quantity' => 1]],
    ]];
    $storedRooms = $isEditing
        ? $property->rooms->map(fn ($room) => [
            'name' => $room->name,
            'room_type' => $room->room_type,
            'beds' => $room->beds->map(fn ($bed) => [
                'bed_type' => $bed->bed_type,
                'quantity' => $bed->quantity,
            ])->all(),
        ])->all()
        : $defaultRooms;
    $roomValues = array_values(old('rooms', $storedRooms));
    $selectedAmenities = collect(old('amenities', $isEditing ? $property->amenities->pluck('id')->all() : []))
        ->map(fn ($id) => (int) $id)
        ->all();
    $errorKeys = array_keys($errors->getMessages());
    $firstErrorKey = $errorKeys[0] ?? '';
    $errorStep = str_starts_with($firstErrorKey, 'rooms.')
        ? 1
        : (str_starts_with($firstErrorKey, 'amenities')
            ? 2
            : (str_starts_with($firstErrorKey, 'photos') || str_starts_with($firstErrorKey, 'photo_alt_texts') || str_starts_with($firstErrorKey, 'remove_photos') ? 3 : null));
@endphp

<form class="listing-wizard" data-listing-wizard data-max-photos="{{ $maxPhotos }}" data-error-step="{{ $errorStep ?? '' }}" method="POST"
      action="{{ $isEditing ? route('properties.update', $property) : route('properties.store') }}"
      enctype="multipart/form-data" novalidate>
    @csrf
    @if ($isEditing) @method('PUT') @endif

    @if ($errors->any())
        <div class="listing-error-summary" data-error-summary tabindex="-1" role="alert">
            <strong>Some details need your attention.</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    @if (session('status'))
        <div class="listing-status-note" role="status">{{ session('status') }}</div>
    @endif

    <nav class="listing-stepper" aria-label="Listing setup steps" data-wizard-stepper>
        <button type="button" class="listing-step is-current" data-wizard-nav="0" aria-current="step">
            <span class="listing-step-number">1</span><span><strong>Details</strong><small>Place and rate</small></span>
        </button>
        <button type="button" class="listing-step" data-wizard-nav="1">
            <span class="listing-step-number">2</span><span><strong>Rooms</strong><small>Beds and layout</small></span>
        </button>
        <button type="button" class="listing-step" data-wizard-nav="2">
            <span class="listing-step-number">3</span><span><strong>Amenities</strong><small>Comfort and safety</small></span>
        </button>
        <button type="button" class="listing-step" data-wizard-nav="3">
            <span class="listing-step-number">4</span><span><strong>Photos</strong><small>Review and finish</small></span>
        </button>
    </nav>

    <section class="listing-panel" data-wizard-panel="0" aria-labelledby="listing-details-heading">
        <div class="listing-panel-heading">
            <p class="eyebrow">Step 1 of 4</p>
            <h2 id="listing-details-heading">Start with the essentials</h2>
            <p>Give your place a clear introduction and set the basics for your guests.</p>
        </div>

        <div class="listing-fields-grid">
            <div class="listing-field listing-field-wide">
                <label for="listing-title">Listing title <span aria-hidden="true">*</span></label>
                <input id="listing-title" class="listing-input" name="title" type="text" maxlength="160" required
                       value="{{ old('title', $property->title) }}" placeholder="e.g. Garden cottage near the tea gardens"
                       @error('title') aria-invalid="true" @enderror data-review-title>
                @error('title')<span class="listing-field-error">{{ $message }}</span>@enderror
            </div>

            <div class="listing-field listing-field-wide">
                <label for="listing-description">About this place <span class="listing-optional">Required to publish</span></label>
                <textarea id="listing-description" class="listing-textarea" name="description" rows="5" maxlength="5000"
                          placeholder="Describe the space, what makes it special, and what guests can expect."
                          data-publish-required @error('description') aria-invalid="true" @enderror>{{ old('description', $property->description) }}</textarea>
                @error('description')<span class="listing-field-error">{{ $message }}</span>@enderror
            </div>

            <div class="listing-field listing-field-wide">
                <label for="listing-location">Location <span aria-hidden="true">*</span></label>
                <input id="listing-location" class="listing-input" name="location" type="text" maxlength="180" required
                       value="{{ old('location', $property->location) }}" placeholder="Area, city, and region"
                       @error('location') aria-invalid="true" @enderror data-review-location>
                @error('location')<span class="listing-field-error">{{ $message }}</span>@enderror
            </div>

            <div class="listing-field listing-field-wide">
                <label for="listing-geo-preset">Map neighborhood preset <span class="listing-optional">Optional — enables distance search</span></label>
                <select id="listing-geo-preset" class="listing-select" data-geo-preset>
                    <option value="">Choose a preset area to fill coordinates…</option>
                    @foreach (($geoPresets ?? []) as $presetKey => $preset)
                        <option value="{{ $presetKey }}" data-lat="{{ $preset['lat'] }}" data-lng="{{ $preset['lng'] }}">{{ $preset['label'] }}</option>
                    @endforeach
                </select>
            </div>

            <div class="listing-field">
                <label for="listing-latitude">Latitude <span class="listing-optional">Optional</span></label>
                <input id="listing-latitude" class="listing-input" name="latitude" type="number" step="0.000001" min="-90" max="90"
                       value="{{ old('latitude', $property->latitude) }}" placeholder="e.g. 23.792500"
                       @error('latitude') aria-invalid="true" @enderror>
                @error('latitude')<span class="listing-field-error">{{ $message }}</span>@enderror
            </div>

            <div class="listing-field">
                <label for="listing-longitude">Longitude <span class="listing-optional">Optional</span></label>
                <input id="listing-longitude" class="listing-input" name="longitude" type="number" step="0.000001" min="-180" max="180"
                       value="{{ old('longitude', $property->longitude) }}" placeholder="e.g. 90.407800"
                       @error('longitude') aria-invalid="true" @enderror>
                @error('longitude')<span class="listing-field-error">{{ $message }}</span>@enderror
            </div>

            <div class="listing-field">
                <label for="listing-rate">Nightly rate <span aria-hidden="true">*</span></label>
                <div class="listing-input-with-prefix"><span>৳</span><input id="listing-rate" class="listing-input" name="nightly_rate" type="number" min="0.01" max="99999999.99" step="0.01" required value="{{ old('nightly_rate', $property->nightly_rate) }}" placeholder="4500" data-review-rate></div>
                @error('nightly_rate')<span class="listing-field-error">{{ $message }}</span>@enderror
            </div>

            <div class="listing-field">
                <label for="listing-capacity">Guest capacity <span aria-hidden="true">*</span></label>
                <input id="listing-capacity" class="listing-input" name="guest_capacity" type="number" min="1" max="1000" step="1" required value="{{ old('guest_capacity', $property->guest_capacity ?: 2) }}" data-review-capacity>
                @error('guest_capacity')<span class="listing-field-error">{{ $message }}</span>@enderror
            </div>

            <div class="listing-field">
                <label for="listing-minimum-nights">Minimum stay (nights) <span class="listing-optional">Default 1</span></label>
                <input id="listing-minimum-nights" class="listing-input" name="minimum_nights" type="number" min="1" max="{{ config('booking.max_nights', 60) }}" step="1" value="{{ old('minimum_nights', $property->minimum_nights ?: 1) }}" @error('minimum_nights') aria-invalid="true" @enderror>
                @error('minimum_nights')<span class="listing-field-error">{{ $message }}</span>@enderror
            </div>

            <div class="listing-field listing-field-wide">
                <label for="listing-cancellation-policy">Cancellation policy <span aria-hidden="true">*</span></label>
                <select id="listing-cancellation-policy" class="listing-input" name="cancellation_policy" required
                        aria-describedby="listing-policy-help" @error('cancellation_policy') aria-invalid="true" @enderror>
                    @foreach ($cancellationPolicies as $key => $terms)
                        <option value="{{ $key }}" @selected(old('cancellation_policy', $property->cancellation_policy ?? config('cancellation.default')) === $key)>{{ $terms['label'] }}</option>
                    @endforeach
                </select>
                <div id="listing-policy-help">
                    @foreach ($cancellationPolicies as $terms)
                        <p><strong>{{ $terms['label'] }}</strong> — {{ collect($terms['rules'])->pluck('text')->join(' ') }}</p>
                    @endforeach
                    <small>Changes apply to future bookings. Existing bookings keep their saved terms.</small>
                </div>
                @error('cancellation_policy')<span class="listing-field-error">{{ $message }}</span>@enderror
            </div>

            <div class="listing-field listing-field-wide">
                <span class="listing-label">Booking</span>
                <input type="hidden" name="instant_book" value="0">
                <label class="listing-amenity-option">
                    <input type="checkbox" name="instant_book" value="1" @checked(old('instant_book', $property->instant_book))>
                    <span class="listing-amenity-check" aria-hidden="true"></span>
                    <span><strong>Instant Book</strong><small>Guests are confirmed right away. Leave this off to review each request first.</small></span>
                </label>
                @error('instant_book')<span class="listing-field-error">{{ $message }}</span>@enderror
            </div>
        </div>

        <div class="listing-step-actions listing-step-actions-end">
            <button class="button button-primary" type="button" data-wizard-next="1">Continue to rooms <span aria-hidden="true">→</span></button>
        </div>
    </section>

    <section class="listing-panel" data-wizard-panel="1" aria-labelledby="listing-rooms-heading">
        <div class="listing-panel-heading">
            <p class="eyebrow">Step 2 of 4</p>
            <h2 id="listing-rooms-heading">Map the sleeping spaces</h2>
            <p>Add each room and its bed setup so guests know what to expect.</p>
        </div>

        @error('rooms')<p class="listing-field-error listing-section-error">{{ $message }}</p>@enderror
        <div class="listing-room-list" data-room-list>
            @foreach ($roomValues as $roomIndex => $room)
                <article class="listing-room-card" data-room-card data-next-bed-index="{{ count($room['beds'] ?? []) }}">
                    <div class="listing-room-heading"><div><span class="listing-room-kicker">Space {{ $loop->iteration }}</span><h3>Room details</h3></div><button class="listing-text-button" type="button" data-remove-room>Remove space</button></div>
                    <div class="listing-fields-grid">
                        <div class="listing-field">
                            <label for="room-{{ $roomIndex }}-name">Room name <span aria-hidden="true">*</span></label>
                            <input id="room-{{ $roomIndex }}-name" class="listing-input" name="rooms[{{ $roomIndex }}][name]" type="text" maxlength="120" required data-publish-required value="{{ $room['name'] ?? '' }}" placeholder="Main bedroom">
                            @error("rooms.$roomIndex.name")<span class="listing-field-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="listing-field">
                            <label for="room-{{ $roomIndex }}-type">Space type <span aria-hidden="true">*</span></label>
                            <select id="room-{{ $roomIndex }}-type" class="listing-select" name="rooms[{{ $roomIndex }}][room_type]" required data-publish-required>
                                @foreach ($roomTypes as $typeKey => $typeLabel)
                                    <option value="{{ $typeKey }}" @selected(($room['room_type'] ?? '') === $typeKey)>{{ $typeLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="listing-bed-section">
                        <div class="listing-bed-heading"><strong>Beds in this space</strong><button class="listing-text-button" type="button" data-add-bed>Add a bed</button></div>
                        @error("rooms.$roomIndex.beds")<span class="listing-field-error">{{ $message }}</span>@enderror
                        <div class="listing-bed-list" data-bed-list>
                            @foreach (($room['beds'] ?? []) as $bedIndex => $bed)
                                <div class="listing-bed-row" data-bed-row>
                                    <div class="listing-field"><label for="room-{{ $roomIndex }}-bed-{{ $bedIndex }}">Bed type</label><select id="room-{{ $roomIndex }}-bed-{{ $bedIndex }}" class="listing-select" name="rooms[{{ $roomIndex }}][beds][{{ $bedIndex }}][bed_type]" required data-publish-required>@foreach ($bedTypes as $bedKey => $bedLabel)<option value="{{ $bedKey }}" @selected(($bed['bed_type'] ?? '') === $bedKey)>{{ $bedLabel }}</option>@endforeach</select></div>
                                    <div class="listing-field"><label for="room-{{ $roomIndex }}-quantity-{{ $bedIndex }}">Number</label><input id="room-{{ $roomIndex }}-quantity-{{ $bedIndex }}" class="listing-input" name="rooms[{{ $roomIndex }}][beds][{{ $bedIndex }}][quantity]" type="number" min="1" max="20" step="1" value="{{ $bed['quantity'] ?? 1 }}" required data-publish-required></div>
                                    <button class="listing-icon-button" type="button" data-remove-bed aria-label="Remove bed">×</button>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <template data-room-template>
            <article class="listing-room-card" data-room-card data-next-bed-index="1">
                <div class="listing-room-heading"><div><span class="listing-room-kicker">New space</span><h3>Room details</h3></div><button class="listing-text-button" type="button" data-remove-room>Remove space</button></div>
                <div class="listing-fields-grid">
                    <div class="listing-field"><label for="room-__ROOM__-name">Room name <span aria-hidden="true">*</span></label><input id="room-__ROOM__-name" class="listing-input" name="rooms[__ROOM__][name]" type="text" maxlength="120" required data-publish-required placeholder="Guest bedroom"></div>
                    <div class="listing-field"><label for="room-__ROOM__-type">Space type <span aria-hidden="true">*</span></label><select id="room-__ROOM__-type" class="listing-select" name="rooms[__ROOM__][room_type]" required data-publish-required>@foreach ($roomTypes as $typeKey => $typeLabel)<option value="{{ $typeKey }}">{{ $typeLabel }}</option>@endforeach</select></div>
                </div>
                <div class="listing-bed-section"><div class="listing-bed-heading"><strong>Beds in this space</strong><button class="listing-text-button" type="button" data-add-bed>Add a bed</button></div><div class="listing-bed-list" data-bed-list>
                    <div class="listing-bed-row" data-bed-row><div class="listing-field"><label for="room-__ROOM__-bed-0">Bed type</label><select id="room-__ROOM__-bed-0" class="listing-select" name="rooms[__ROOM__][beds][0][bed_type]" required data-publish-required>@foreach ($bedTypes as $bedKey => $bedLabel)<option value="{{ $bedKey }}" @selected($bedKey === 'queen')>{{ $bedLabel }}</option>@endforeach</select></div><div class="listing-field"><label for="room-__ROOM__-quantity-0">Number</label><input id="room-__ROOM__-quantity-0" class="listing-input" name="rooms[__ROOM__][beds][0][quantity]" type="number" min="1" max="20" value="1" required data-publish-required></div><button class="listing-icon-button" type="button" data-remove-bed aria-label="Remove bed">×</button></div>
                </div></div>
            </article>
        </template>
        <template data-bed-template>
            <div class="listing-bed-row" data-bed-row><div class="listing-field"><label for="room-__ROOM__-bed-__BED__">Bed type</label><select id="room-__ROOM__-bed-__BED__" class="listing-select" name="rooms[__ROOM__][beds][__BED__][bed_type]" required>@foreach ($bedTypes as $bedKey => $bedLabel)<option value="{{ $bedKey }}">{{ $bedLabel }}</option>@endforeach</select></div><div class="listing-field"><label for="room-__ROOM__-quantity-__BED__">Number</label><input id="room-__ROOM__-quantity-__BED__" class="listing-input" name="rooms[__ROOM__][beds][__BED__][quantity]" type="number" min="1" max="20" value="1" required></div><button class="listing-icon-button" type="button" data-remove-bed aria-label="Remove bed">×</button></div>
        </template>

        <button class="listing-add-room" type="button" data-add-room><span aria-hidden="true">＋</span> Add another room or space</button>
        <div class="listing-step-actions">
            <button class="listing-secondary-button" type="button" data-wizard-back="0">Back</button>
            <button class="button button-primary" type="button" data-wizard-next="2">Continue to amenities <span aria-hidden="true">→</span></button>
        </div>
    </section>

    <section class="listing-panel" data-wizard-panel="2" aria-labelledby="listing-amenities-heading">
        <div class="listing-panel-heading">
            <p class="eyebrow">Step 3 of 4</p>
            <h2 id="listing-amenities-heading">Share the thoughtful details</h2>
            <p>Choose the amenities and safety features available at this place.</p>
        </div>

        @error('amenities')<p class="listing-field-error listing-section-error">{{ $message }}</p>@enderror
        <div class="listing-amenity-categories">
            @forelse ($amenityCategories as $category)
                <fieldset class="listing-amenity-category">
                    <legend><span>{{ $category->name }}</span>@if ($category->description)<small>{{ $category->description }}</small>@endif</legend>
                    <div class="listing-amenity-grid">
                        @foreach ($category->activeAmenities as $amenity)
                            <label class="listing-amenity-option">
                                <input type="checkbox" name="amenities[]" value="{{ $amenity->id }}" @checked(in_array($amenity->id, $selectedAmenities, true))>
                                <span class="listing-amenity-check" aria-hidden="true"></span>
                                <span><strong>{{ $amenity->name }}</strong>@if ($amenity->description)<small>{{ $amenity->description }}</small>@endif</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @empty
                <div class="listing-empty-catalog"><strong>The amenity catalog is empty.</strong><span>An administrator needs to add active catalog items before hosts can select them.</span></div>
            @endforelse
        </div>

        <div class="listing-step-actions">
            <button class="listing-secondary-button" type="button" data-wizard-back="1">Back</button>
            <button class="button button-primary" type="button" data-wizard-next="3">Continue to photos <span aria-hidden="true">→</span></button>
        </div>
    </section>

    <section class="listing-panel" data-wizard-panel="3" aria-labelledby="listing-photos-heading">
        <div class="listing-panel-heading">
            <p class="eyebrow">Step 4 of 4</p>
            <h2 id="listing-photos-heading">Finish with a photo gallery</h2>
            <p>Upload up to {{ $maxPhotos }} clear photos. Add a short description for accessibility.</p>
        </div>

        @error('photos')<p class="listing-field-error listing-section-error">{{ $message }}</p>@enderror
        @if ($property->cover_image_url && $property->photos->isEmpty())
            <div class="listing-legacy-cover"><img src="{{ $property->cover_image_url }}" alt=""><span>Current cover image</span></div>
        @endif
        @if ($property->photos->isNotEmpty())
            <div class="listing-photo-grid" aria-label="Current photo gallery">
                @foreach ($property->photos as $photo)
                    <label class="listing-existing-photo">
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('property_photos')->url($photo->path) }}" alt="{{ $photo->alt_text ?? '' }}" loading="lazy">
                        <span class="listing-photo-remove"><input type="checkbox" name="remove_photos[]" value="{{ $photo->id }}"> Remove photo</span>
                    </label>
                @endforeach
            </div>
        @endif
        <label class="listing-upload-zone" for="listing-photos">
            <span class="listing-upload-icon" aria-hidden="true">＋</span>
            <strong>Choose photos from your device</strong>
            <small>JPG, PNG, or WebP · up to 5 MB each · {{ $maxPhotos }} total</small>
            <input id="listing-photos" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple data-photo-input>
        </label>
        <p class="listing-photo-count-note" data-photo-count-note aria-live="polite"></p>
        <div class="listing-new-photo-list" data-photo-preview></div>

        <div class="listing-review-card" aria-live="polite">
            <p class="eyebrow">Listing overview</p>
            <h3 data-review-title>{{ old('title', $property->title) ?: 'Your property title' }}</h3>
            <p data-review-location>{{ old('location', $property->location) ?: 'Location will appear here' }}</p>
            <div><span>Nightly rate</span><strong>৳<span data-review-rate>{{ old('nightly_rate', $property->nightly_rate) ?: '0' }}</span></strong><span>·</span><span>Up to <strong data-review-capacity>{{ old('guest_capacity', $property->guest_capacity ?: 2) }}</strong> guests</span></div>
            <small>Your listing is only visible to guests when you publish it.</small>
        </div>

        <div class="listing-step-actions listing-finish-actions">
            <button class="listing-secondary-button" type="button" data-wizard-back="2">Back</button>
            <div class="listing-submit-actions">
                <button class="listing-secondary-button" type="submit" name="intent" value="draft">Save draft</button>
                @if ($isEditing)
                    <button class="listing-secondary-button" type="submit" name="intent" value="save">Save changes</button>
                @endif
                <button class="button button-primary" type="submit" name="intent" value="publish">{{ $isEditing && $property->status === 'published' ? 'Save and publish' : 'Publish listing' }} <span aria-hidden="true">→</span></button>
            </div>
        </div>
    </section>
</form>
