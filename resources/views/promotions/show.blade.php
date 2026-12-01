@extends('layouts.app')

@section('title', $promotion->name)

@section('content')
    @php
        $preview = session('promotion_preview');
        $discountLabel = $promotion->discount_type === 'percentage'
            ? rtrim(rtrim(number_format((float) $promotion->discount_value, 2), '0'), '.').' %'
            : '৳'.number_format((float) $promotion->discount_value, 2);
        $defaultCheckIn = now()->addDays(7)->format('Y-m-d');
        $defaultCheckOut = now()->addDays(10)->format('Y-m-d');
        $defaultSubtotal = (float) ($promotion->property?->nightly_rate ?? 0) * 3;
    @endphp

    <div class="dashboard-content promotion-details-page">
        <nav class="promotion-breadcrumbs" aria-label="Breadcrumb">
            <a href="{{ route('promotions.index') }}">Discounts</a><span aria-hidden="true">/</span><span>{{ $promotion->code ?: $promotion->name }}</span>
        </nav>

        <header class="page-header promotion-details-header">
            <div>
                <p class="eyebrow">Promotion performance</p>
                <div class="promotion-heading-line">
                    <h1>{{ $promotion->name }}</h1>
                    <span class="promotion-status promotion-status-{{ $promotion->derived_status }}">{{ ucfirst($promotion->derived_status) }}</span>
                </div>
                <p class="page-intro">{{ $promotion->property?->title ?? 'Property unavailable' }} · {{ $promotion->code ? 'Coupon code '.$promotion->code : 'Automatic seasonal discount' }}</p>
            </div>
            <div class="promotion-header-actions">
                <a class="promotion-secondary-button" href="{{ route('promotions.edit', $promotion) }}">Edit</a>
                @if ($promotion->status === 'active')
                    <form method="POST" action="{{ route('promotions.pause', $promotion) }}">
                        @csrf
                        @method('PATCH')
                        <button class="promotion-danger-button" type="submit">Pause promotion</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('promotions.activate', $promotion) }}">
                        @csrf
                        @method('PATCH')
                        <button class="button button-primary" type="submit">Activate promotion</button>
                    </form>
                @endif
            </div>
        </header>

        @if (session('status'))
            <div class="notice notice-success" role="status">{{ session('status') }}</div>
        @endif

        <section class="promotion-performance-stats" aria-label="Promotion performance summary">
            <article class="promotion-stat">
                <span class="promotion-stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 20.5V10M5.5 10h13v10.5h-13V10ZM4 6.5h16V10H4V6.5Z"/><path d="M12 6.5H8.5a2 2 0 1 1 2-2c0 1.5 1.5 2 1.5 2Zm0 0h3.5a2 2 0 1 0-2-2c0 1.5-1.5 2-1.5 2Z"/></svg></span>
                <span><small>Redemptions</small><strong>{{ number_format($performance['redemptions']) }}</strong></span>
            </article>
            <article class="promotion-stat">
                <span class="promotion-stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M20.5 13.5 13.5 20.5 3.5 10.5V3.5h7l10 10Z"/><circle cx="8" cy="8" r="1.5"/></svg></span>
                <span><small>Discount given</small><strong>৳{{ number_format($performance['discount_given'], 2) }}</strong></span>
            </article>
            <article class="promotion-stat">
                <span class="promotion-stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m4 8 8-4 8 4-8 4-8-4Z"/><path d="m4 12 8 4 8-4M4 16l8 4 8-4"/></svg></span>
                <span><small>Revenue after discounts</small><strong>৳{{ number_format($performance['revenue_after_discounts'], 2) }}</strong></span>
            </article>
        </section>

        <div class="promotion-detail-grid">
            <section class="promotion-detail-panel" aria-labelledby="promotion-rules-heading">
                <h2 id="promotion-rules-heading">Promotion rules</h2>
                <dl class="promotion-rule-list">
                    <div><dt>Discount</dt><dd>{{ $discountLabel }}</dd></div>
                    <div><dt>Rule type</dt><dd>{{ str($promotion->promotion_type)->replace('_', ' ')->title() }}</dd></div>
                    @if ($promotion->season)
                        <div><dt>Season</dt><dd>{{ config('promotion_seasons.'.$promotion->season.'.label', str($promotion->season)->title()) }}</dd></div>
                    @endif
                    <div><dt>Minimum stay</dt><dd>{{ $promotion->minimum_nights }} {{ str('night')->plural($promotion->minimum_nights) }}</dd></div>
                    <div><dt>Minimum subtotal</dt><dd>৳{{ number_format((float) $promotion->minimum_subtotal, 2) }}</dd></div>
                    @if ($promotion->minimum_advance_days)
                        <div><dt>Advance notice</dt><dd>{{ $promotion->minimum_advance_days }} days</dd></div>
                    @endif
                    <div><dt>Valid</dt><dd>{{ $promotion->starts_at?->format('M j, Y') ?? 'No start date' }} – {{ $promotion->ends_at?->format('M j, Y') ?? 'No end date' }}</dd></div>
                    <div><dt>Usage</dt><dd>{{ $performance['redemptions'] }} of {{ $promotion->usage_limit ?? 'Unlimited' }}</dd></div>
                    <div><dt>Per guest</dt><dd>{{ $promotion->per_guest_limit ?? 'Unlimited' }}</dd></div>
                </dl>
            </section>

            <section class="promotion-detail-panel" aria-labelledby="promotion-tester-heading">
                <h2 id="promotion-tester-heading">Test this promotion</h2>
                <p class="promotion-panel-intro">Preview eligibility with a new sample guest. This does not create a booking or use a redemption.</p>

                @if ($errors->any())
                    <div class="promotion-inline-error" role="alert">{{ $errors->first() }}</div>
                @endif

                <form class="promotion-test-form" method="POST" action="{{ route('promotions.preview', $promotion) }}">
                    @csrf
                    <input type="hidden" name="property_id" value="{{ $promotion->property_id }}">
                    @if ($promotion->code)<input type="hidden" name="coupon_code" value="{{ $promotion->code }}">@endif
                    <div class="promotion-field-pair">
                        <div class="promotion-field">
                            <label for="preview-check-in">Check-in</label>
                            <input id="preview-check-in" name="check_in" type="date" value="{{ old('check_in', $defaultCheckIn) }}" required>
                        </div>
                        <div class="promotion-field">
                            <label for="preview-check-out">Check-out</label>
                            <input id="preview-check-out" name="check_out" type="date" value="{{ old('check_out', $defaultCheckOut) }}" required>
                        </div>
                    </div>
                    <div class="promotion-field">
                        <label for="preview-subtotal">Stay subtotal (৳)</label>
                        <input id="preview-subtotal" name="base_subtotal" type="number" value="{{ old('base_subtotal', $defaultSubtotal) }}" min="0" step="0.01" required>
                    </div>
                    <button class="button button-primary promotion-test-button" type="submit">Check eligibility</button>
                </form>

                @if ($preview)
                    <div class="promotion-preview-result {{ $preview['eligible'] ? 'is-eligible' : 'is-ineligible' }}" role="status">
                        <strong>{{ $preview['eligible'] ? 'Eligible' : 'Not eligible' }}</strong>
                        <span>{{ $preview['explanation'] }}</span>
                        <dl>
                            <div><dt>Nights</dt><dd>{{ $preview['nights'] }}</dd></div>
                            <div><dt>Original</dt><dd>৳{{ number_format($preview['original_amount'], 2) }}</dd></div>
                            <div><dt>Discount</dt><dd>−৳{{ number_format($preview['discount_amount'], 2) }}</dd></div>
                            <div><dt>Final total</dt><dd>৳{{ number_format($preview['final_amount'], 2) }}</dd></div>
                        </dl>
                    </div>
                @endif
            </section>
        </div>

        <section class="promotion-history" aria-labelledby="redemption-history-heading">
            <div class="section-heading">
                <div><p class="eyebrow">Recorded usage</p><h2 id="redemption-history-heading">Recent redemptions</h2></div>
                <span class="section-caption">{{ $promotion->redemptions->count() }} shown</span>
            </div>

            @if ($promotion->redemptions->isEmpty())
                <div class="empty-state promotion-empty">
                    <h3>No redemptions recorded yet.</h3>
                    <p>Seeded demonstration history or future completed bookings will appear here.</p>
                </div>
            @else
                <div class="table-shell">
                    <div class="table-scroll">
                        <table class="reservation-table promotion-redemption-table">
                            <thead><tr><th>Guest</th><th>Stay dates</th><th>Original</th><th>Discount</th><th>Final total</th><th>Used</th></tr></thead>
                            <tbody>
                                @foreach ($promotion->redemptions as $redemption)
                                    <tr>
                                        <td data-label="Guest"><div class="person-cell"><span class="avatar avatar-table">{{ mb_substr($redemption->guest?->name ?? 'G', 0, 1) }}</span><span><strong>{{ $redemption->guest?->name ?? 'Guest unavailable' }}</strong><small>{{ $redemption->guest?->email ?? 'Sample history' }}</small></span></div></td>
                                        <td data-label="Stay dates" class="date-range">{{ $redemption->booking ? $redemption->booking->check_in->format('M j').' – '.$redemption->booking->check_out->format('M j, Y') : 'Sample history' }}</td>
                                        <td data-label="Original" class="amount-cell">৳{{ number_format((float) $redemption->original_amount, 2) }}</td>
                                        <td data-label="Discount" class="amount-cell promotion-discount-amount">−৳{{ number_format((float) $redemption->discount_amount, 2) }}</td>
                                        <td data-label="Final total" class="amount-cell">৳{{ number_format((float) $redemption->final_amount, 2) }}</td>
                                        <td data-label="Used" class="date-range">{{ $redemption->redeemed_at->diffForHumans() }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </section>
    </div>
@endsection
