<div class="cancellation-policy">
    @if ($showBadge ?? true)<span class="cancellation-badge">{{ $policyDetails['label'] }} policy</span>@endif
    <ol class="cancellation-rule-list" aria-label="Refund rules">
        @foreach ($policyDetails['rules'] as $rule)
            <li><div class="cancellation-rule-rate"><strong>{{ $rule['percentage'] }}%</strong><span>refund</span></div>
                <div class="cancellation-rule-detail"><strong>{{ $rule['condition'] }}</strong>
                @if ($rule['deadline'])<small>Cancel by {{ $rule['deadline'] }}.</small>@endif</div>
            </li>
        @endforeach
    </ol>
    @if ($policyDetails['check_in_at'])
        <div class="cancellation-arrival"><span>Booked check-in</span><strong>{{ $policyDetails['check_in_at'] }}</strong></div>
    @endif
    <p class="booking-note cancellation-policy-note">Refunds use the booking total after discounts. Cancellation is available before check-in. {{ ($isListing ?? false) ? 'These terms are saved with your booking when you reserve.' : 'Your booked terms stay the same if the property’s policy changes later.' }}</p>
    @if ($policyDetails['legacy'])
        <p class="booking-note">This older booking was assigned the initial Flexible policy when cancellation policies were introduced.</p>
    @endif
</div>
