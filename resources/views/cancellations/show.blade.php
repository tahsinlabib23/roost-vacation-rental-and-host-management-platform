@extends('layouts.app')
@section('title', 'Cancellation — '.$booking->property->title)
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/bookings.css') }}">
    <link rel="stylesheet" href="{{ asset('css/cancellations.css') }}">
@endpush
@push('scripts')<script src="{{ asset('js/cancellations.js') }}" defer></script>@endpush
@section('content')
<div class="dashboard-content booking-page cancellation-page">
    <header class="page-header cancellation-header">
        <div class="cancellation-heading"><span class="cancellation-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M7 3v4m10-4v4M3 10h18M5 5h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Z"/><path d="m9 14 6 4m0-4-6 4"/></svg></span>
        <div><p class="eyebrow">Manage your stay</p><h1>{{ $booking->cancellation ? 'Cancellation details' : ($booking->status === 'pending' ? 'Withdraw your request' : 'Booking cancellation') }}</h1>
        <p class="page-intro">{{ $booking->cancellation ? 'Your saved cancellation record and refund breakdown.' : 'Review your booked terms and refund before making a decision.' }}</p></div></div>
        <a class="booking-back cancellation-back" href="{{ route('bookings.show', $booking) }}">← Back to your stay</a>
    </header>
    <section class="booking-card cancellation-stay" aria-label="Stay details">
        <div><p class="eyebrow">Booking #{{ $booking->id }}</p><h2>{{ $booking->property->title }}</h2><p>{{ $booking->property->location }} · Hosted by {{ $booking->property->host->name }}</p></div>
        <div class="cancellation-stay-dates"><span>Stay dates</span><strong>{{ $booking->check_in->format('M j, Y') }} – {{ $booking->check_out->format('M j, Y') }}</strong><span class="status-pill status-{{ $booking->status }}">{{ $booking->status_label }}</span></div>
    </section>
    @if ($errors->any())
        <div class="booking-errors" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @if ($booking->cancellation)
        @include('cancellations.partials.summary')
    @else
        <div class="cancellation-layout">
            <section class="booking-card cancellation-card">
                <p class="eyebrow">Your protection</p><h2>Your booked policy</h2>
                @include('cancellations.partials.policy')
            </section>
            <section class="booking-card cancellation-card">
                @if ($cancellationQuote)
                    <p class="eyebrow">Before you confirm</p><h2>{{ $booking->status === 'pending' ? 'Withdrawal summary' : 'Your refund estimate' }}</h2>
                    @if ($booking->status === 'pending')
                        <p>Your request has not been confirmed. Withdrawing it has no cancellation charge.</p>
                    @endif
                    @include('cancellations.partials.amounts', ['amounts' => $cancellationQuote])
                    <form method="POST" action="{{ route('bookings.cancellation.store', $booking) }}" class="cancellation-form" data-cancellation-form>
                        @csrf
                        <input type="hidden" name="quote_reference" value="{{ $quoteReference }}">
                        <div class="booking-field">
                            <label for="cancellation-reason">Reason for {{ $booking->status === 'pending' ? 'withdrawal' : 'cancellation' }} <span>(optional)</span></label>
                            <textarea id="cancellation-reason" name="reason" maxlength="500" rows="3" aria-describedby="cancellation-reason-count" placeholder="Tell us what changed…" @error('reason') aria-invalid="true" @enderror>{{ old('reason') }}</textarea>
                            <p class="cancellation-counter" id="cancellation-reason-count"><span data-cancellation-count>{{ mb_strlen((string) old('reason', '')) }}</span> / 500 characters</p>
                        </div>
                        <label class="cancellation-confirm">
                            <input type="checkbox" name="confirm_cancellation" value="1" required>
                            <span>I have reviewed the amounts above and confirm {{ $booking->status === 'pending' ? 'withdrawal of this request' : 'cancellation of this booking' }}. *</span>
                        </label>
                        <p class="booking-note">Amounts are checked again when you confirm. If they change, you will be asked to review them again.</p>
                        <div class="cancellation-actions">
                            <a class="button button-secondary" href="{{ route('bookings.show', $booking) }}">Keep my {{ $booking->status === 'pending' ? 'request' : 'booking' }}</a>
                            <button type="submit" class="button cancellation-danger" data-cancellation-submit>{{ $booking->status === 'pending' ? 'Confirm withdrawal' : 'Confirm cancellation' }}</button>
                        </div>
                    </form>
                @else
                    <span class="cancellation-badge">Unavailable</span><h2>Cancellation unavailable</h2>
                    <p role="status">
                        @if ($booking->request_expired)
                            This booking request expired.
                        @elseif ($booking->status === 'cancelled')
                            This booking was cancelled before cancellation history was recorded.
                        @else
                            {{ $cancellationProblem }}
                        @endif
                    </p>
                @endif
            </section>
        </div>
    @endif
</div>
@endsection
