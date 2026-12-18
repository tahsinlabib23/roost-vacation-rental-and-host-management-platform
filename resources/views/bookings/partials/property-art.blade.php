@if ($property?->cover_image_url)
    <img src="{{ $property->cover_image_url }}" alt="" loading="lazy">
@else
    <span class="property-art-mark" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m3.5 10 8.5-6 8.5 6v9.5a1 1 0 0 1-1 1h-15a1 1 0 0 1-1-1V10Z"/><path d="M9 20.5v-7h6v7"/></svg></span>
@endif
