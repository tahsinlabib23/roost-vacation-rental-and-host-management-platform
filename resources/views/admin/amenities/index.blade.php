@extends('layouts.app')

@section('title', 'Amenity catalog')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/property-listings.css') }}">
@endpush

@section('content')
    <div class="dashboard-content listing-page amenity-catalog-page">
        <header class="page-header">
            <div>
                <p class="eyebrow">Administrator workspace · F17</p>
                <h1>Amenity catalog.</h1>
                <p class="page-intro">Maintain the shared comfort, safety, and accessibility choices hosts use in their listings.</p>
            </div>
            <a class="listing-back-link" href="{{ route('dashboard') }}">Back to dashboard</a>
        </header>

        @if (session('status'))
            <div class="listing-status-note" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="listing-error-summary" role="alert" tabindex="-1" data-error-summary>
                <strong>Check the catalog details and try again.</strong>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <section class="catalog-create-card" aria-labelledby="new-category-heading">
            <div class="catalog-card-heading">
                <div><h2 id="new-category-heading">Add a category</h2><p>Examples: Comfort, Safety, Accessibility, or Outdoor spaces.</p></div>
            </div>
            <form class="catalog-form-grid" method="POST" action="{{ route('admin.amenities.categories.store') }}">
                @csrf
                <div class="listing-field"><label for="new-category-name">Category name</label><input class="listing-input" id="new-category-name" name="name" maxlength="100" required placeholder="Outdoor spaces"></div>
                <div class="listing-field"><label for="new-category-description">Description</label><input class="listing-input" id="new-category-description" name="description" maxlength="1000" placeholder="Optional note shown to hosts"></div>
                <div class="listing-field"><label for="new-category-order">Display order</label><input class="listing-input" id="new-category-order" name="sort_order" type="number" min="0" max="10000" value="0"></div>
                <button class="button button-primary" type="submit">Add category</button>
            </form>
        </section>

        @forelse ($categories as $category)
            <section class="catalog-category-card {{ $category->is_active ? '' : 'is-inactive' }}" aria-labelledby="category-{{ $category->id }}">
                <div class="catalog-card-heading">
                    <div>
                        <p class="eyebrow">{{ $category->amenities->count() }} catalog items · {{ $category->is_active ? 'Visible to hosts' : 'Hidden from hosts' }}</p>
                        <h2 id="category-{{ $category->id }}">{{ $category->name }}</h2>
                        @if ($category->description)<p>{{ $category->description }}</p>@endif
                    </div>
                    <form method="POST" action="{{ route('admin.amenities.categories.toggle', $category) }}">
                        @csrf @method('PATCH')
                        <button class="listing-secondary-button" type="submit">{{ $category->is_active ? 'Hide category' : 'Show category' }}</button>
                    </form>
                </div>

                <form class="catalog-form-grid catalog-category-edit" method="POST" action="{{ route('admin.amenities.categories.update', $category) }}">
                    @csrf @method('PUT')
                    <div class="listing-field"><label for="category-{{ $category->id }}-name">Edit category name</label><input class="listing-input" id="category-{{ $category->id }}-name" name="name" maxlength="100" required value="{{ $category->name }}"></div>
                    <div class="listing-field"><label for="category-{{ $category->id }}-description">Description</label><input class="listing-input" id="category-{{ $category->id }}-description" name="description" maxlength="1000" value="{{ $category->description }}"></div>
                    <div class="listing-field"><label for="category-{{ $category->id }}-order">Display order</label><input class="listing-input" id="category-{{ $category->id }}-order" name="sort_order" type="number" min="0" max="10000" value="{{ $category->sort_order }}"></div>
                    <button class="listing-secondary-button" type="submit">Save category</button>
                </form>

                <div class="catalog-item-list" aria-label="{{ $category->name }} items">
                    @foreach ($category->amenities as $amenity)
                        <div class="catalog-item-row {{ $amenity->is_active ? '' : 'is-inactive' }}">
                            <form class="catalog-item-edit" method="POST" action="{{ route('admin.amenities.items.update', $amenity) }}">
                                @csrf @method('PUT')
                                <div class="listing-field"><label for="amenity-{{ $amenity->id }}-name">Item name</label><input class="listing-input" id="amenity-{{ $amenity->id }}-name" name="name" maxlength="120" required value="{{ $amenity->name }}"></div>
                                <div class="listing-field"><label for="amenity-{{ $amenity->id }}-description">Description</label><input class="listing-input" id="amenity-{{ $amenity->id }}-description" name="description" maxlength="1000" value="{{ $amenity->description }}"></div>
                                <div class="listing-field"><label for="amenity-{{ $amenity->id }}-order">Order</label><input class="listing-input" id="amenity-{{ $amenity->id }}-order" name="sort_order" type="number" min="0" max="10000" value="{{ $amenity->sort_order }}"></div>
                                <button class="listing-secondary-button" type="submit">Save item</button>
                            </form>
                            <div class="catalog-item-actions">
                                <span class="catalog-usage">Used by {{ $amenity->properties_count }} {{ \Illuminate\Support\Str::plural('listing', $amenity->properties_count) }}</span>
                                    <form method="POST" action="{{ route('admin.amenities.items.toggle', $amenity) }}">
                                        @csrf @method('PATCH')
                                        <button class="listing-secondary-button" type="submit">{{ $amenity->is_active ? 'Deactivate' : 'Reactivate' }}</button>
                                    </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                <form class="catalog-form-grid catalog-add-item" method="POST" action="{{ route('admin.amenities.items.store', $category) }}">
                    @csrf
                    <div class="listing-field"><label for="new-item-{{ $category->id }}">New catalog item</label><input class="listing-input" id="new-item-{{ $category->id }}" name="name" maxlength="120" required placeholder="EV charger"></div>
                    <div class="listing-field"><label for="new-item-description-{{ $category->id }}">Description</label><input class="listing-input" id="new-item-description-{{ $category->id }}" name="description" maxlength="1000" placeholder="Optional detail for hosts"></div>
                    <div class="listing-field"><label for="new-item-order-{{ $category->id }}">Display order</label><input class="listing-input" id="new-item-order-{{ $category->id }}" name="sort_order" type="number" min="0" max="10000" value="0"></div>
                    <button class="button button-primary" type="submit">Add item</button>
                </form>
            </section>
        @empty
            <div class="listing-empty-catalog"><strong>No categories yet.</strong><span>Add one above to start the shared catalog.</span></div>
        @endforelse
    </div>
@endsection
