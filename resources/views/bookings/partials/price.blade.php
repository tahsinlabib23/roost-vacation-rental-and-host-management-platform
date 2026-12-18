<dl class="booking-price">
    <div><dt>{{ $booking->nights }} {{ str('night')->plural($booking->nights) }}</dt><dd>৳{{ number_format((float) ($booking->subtotal ?? $booking->total_amount), 2) }}</dd></div>
    @if ((float) $booking->discount_amount > 0)
        @php($promotion = $booking->promotionRedemption?->promotion)
        <div><dt>{{ $promotion?->name ?? 'Discount' }}@if ($promotion?->code) ({{ $promotion->code }})@endif</dt><dd class="booking-saving">−৳{{ number_format((float) $booking->discount_amount, 2) }}</dd></div>
    @endif
    <div class="booking-price-total"><dt>Total</dt><dd>৳{{ number_format((float) $booking->total_amount, 2) }}</dd></div>
</dl>
