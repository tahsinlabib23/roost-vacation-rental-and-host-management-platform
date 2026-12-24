<div class="cancellation-policy">
    <h3>{{ $policyDetails['label'] }} cancellation policy</h3>
    <ul>
        @foreach ($policyDetails['rules'] as $rule)
            <li>{{ $rule['text'] }}
                @if ($rule['deadline'])<small>Cancel by {{ $rule['deadline'] }}.</small>@endif
            </li>
        @endforeach
    </ul>
    @if ($policyDetails['check_in_at'])
        <p class="booking-note">Booked check-in time {{ $policyDetails['check_in_at'] }}.</p>
    @endif
    <p class="booking-note">Refunds use the booking total after discounts. Cancellation is available before check-in.</p>
    @if ($policyDetails['legacy'])
        <p class="booking-note">This older booking was assigned the initial Flexible policy when cancellation policies were introduced.</p>
    @endif
</div>
