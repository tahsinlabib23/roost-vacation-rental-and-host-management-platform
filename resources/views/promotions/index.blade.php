@extends('layouts.app')

@section('title', 'Coupons and discounts')

@section('content')
    <div class="dashboard-content promotions-page">
        <header class="page-header promotions-header">
            <div>
                <p class="eyebrow">Pricing tools</p>
                <h1>Coupons &amp; seasonal discounts</h1>
                <p class="page-intro">Create offers that reward early plans and longer stays.</p>
            </div>
            <a class="button button-primary promotion-create-button" href="{{ route('promotions.create') }}">
                <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M10 3v14M3 10h14"/></svg>
                <span>New promotion</span>
            </a>
        </header>

        @if (session('status'))
            <div class="notice notice-success" role="status">{{ session('status') }}</div>
        @endif

        @if (session('error'))
            <div class="notice promotion-error-summary" role="alert">{{ session('error') }}</div>
        @endif

        <section class="promotion-stats" aria-label="Promotion overview">
            <article class="promotion-stat">
                <span class="promotion-stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M20.5 13.5 13.5 20.5 3.5 10.5V3.5h7l10 10Z"/><circle cx="8" cy="8" r="1.5"/></svg></span>
                <span><small>Active promotions</small><strong>{{ number_format($overview['active']) }}</strong></span>
            </article>
            <article class="promotion-stat">
                <span class="promotion-stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3.5" y="5.5" width="17" height="15" rx="2"/><path d="M7.5 3.5v4M16.5 3.5v4M3.5 10h17"/></svg></span>
                <span><small>Scheduled</small><strong>{{ number_format($overview['scheduled']) }}</strong></span>
            </article>
            <article class="promotion-stat">
                <span class="promotion-stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 20.5V10M5.5 10h13v10.5h-13V10ZM4 6.5h16V10H4V6.5Z"/><path d="M12 6.5H8.5a2 2 0 1 1 2-2c0 1.5 1.5 2 1.5 2Zm0 0h3.5a2 2 0 1 0-2-2c0 1.5-1.5 2-1.5 2Z"/></svg></span>
                <span><small>Redemptions</small><strong>{{ number_format($overview['redemptions']) }}</strong></span>
            </article>
        </section>

        <section class="section-block" aria-labelledby="promotion-list-heading">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">Your offers</p>
                    <h2 id="promotion-list-heading">Promotion manager</h2>
                </div>
                <span class="section-caption">{{ $promotions->total() }} {{ str('promotion')->plural($promotions->total()) }}</span>
            </div>

            @if ($promotions->isEmpty())
                <div class="empty-state promotion-empty">
                    <span class="empty-symbol" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M20.5 13.5 13.5 20.5 3.5 10.5V3.5h7l10 10Z"/><circle cx="8" cy="8" r="1.5"/></svg></span>
                    <h3>Create your first promotion.</h3>
                    <p>Choose one of your existing properties and set a coupon or seasonal offer for guests.</p>
                    <a class="button button-primary" href="{{ route('promotions.create') }}">New promotion</a>
                </div>
            @else
                <div class="promotion-list">
                    @foreach ($promotions as $promotion)
                        <article class="promotion-card">
                            <div class="promotion-property-art" aria-hidden="true">
                                @if ($promotion->property?->cover_image_url)
                                    <img src="{{ $promotion->property->cover_image_url }}" alt="" loading="lazy">
                                @else
                                    <svg viewBox="0 0 24 24"><path d="m3.5 10 8.5-6 8.5 6v9.5a1 1 0 0 1-1 1h-15a1 1 0 0 1-1-1V10Z"/><path d="M9 20.5v-7h6v7"/></svg>
                                @endif
                            </div>

                            <div class="promotion-card-main">
                                <div class="promotion-title-row">
                                    <div>
                                        <h3>{{ $promotion->name }}</h3>
                                        <p>{{ $promotion->code ?: config('promotion_seasons.'.$promotion->season.'.label', 'Seasonal').' seasonal discount' }}</p>
                                    </div>
                                    <span class="promotion-status promotion-status-{{ $promotion->derived_status }}">{{ ucfirst($promotion->derived_status) }}</span>
                                </div>

                                <div class="promotion-card-meta">
                                    <span><strong>{{ $promotion->discount_type === 'percentage' ? rtrim(rtrim(number_format((float) $promotion->discount_value, 2), '0'), '.').'%' : '৳'.number_format((float) $promotion->discount_value, 2) }}</strong> off</span>
                                    <span>{{ $promotion->property?->title ?? 'Property unavailable' }}</span>
                                    <span>{{ $promotion->starts_at?->format('M j, Y') ?? 'No start date' }} <span aria-hidden="true">–</span> {{ $promotion->ends_at?->format('M j, Y') ?? 'No end date' }}</span>
                                    <span>{{ number_format($promotion->redemptions_count) }} / {{ $promotion->usage_limit ? number_format($promotion->usage_limit) : 'Unlimited' }} used</span>
                                </div>
                            </div>

                            <div class="promotion-actions" aria-label="Actions for {{ $promotion->name }}">
                                <a class="promotion-action-link" href="{{ route('promotions.show', $promotion) }}">View</a>
                                <a class="promotion-action-link" href="{{ route('promotions.edit', $promotion) }}">Edit</a>
                                @if ($promotion->status === 'active')
                                    <form method="POST" action="{{ route('promotions.pause', $promotion) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="promotion-action-link promotion-action-button" type="submit">Pause</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('promotions.activate', $promotion) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="promotion-action-link promotion-action-button" type="submit">Activate</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('promotions.destroy', $promotion) }}" onsubmit="return confirm('Delete this promotion? This action cannot be undone.');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="promotion-action-link promotion-action-button promotion-delete-button" type="submit">Delete</button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($promotions->hasPages())
                    <nav class="promotion-pagination" aria-label="Promotion pages">
                        @if ($promotions->onFirstPage())
                            <span aria-disabled="true">Previous</span>
                        @else
                            <a href="{{ $promotions->previousPageUrl() }}" rel="prev">Previous</a>
                        @endif
                        <span>Page {{ $promotions->currentPage() }} of {{ $promotions->lastPage() }}</span>
                        @if ($promotions->hasMorePages())
                            <a href="{{ $promotions->nextPageUrl() }}" rel="next">Next</a>
                        @else
                            <span aria-disabled="true">Next</span>
                        @endif
                    </nav>
                @endif
            @endif
        </section>
    </div>
@endsection
