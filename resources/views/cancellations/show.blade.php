@extends('layouts.app')
@section('title', 'Cancellation — '.$booking->property->title)
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/bookings.css') }}">
    <link rel="stylesheet" href="{{ asset('css/cancellations.css') }}">
@endpush
@section('content')
<div class="dashboard-content booking-page cancellation-page">
    <a class="booking-back" href="{{ route('bookings.show', $booking) }}">← Back to your stay</a>
    <header class="page-header">
        <div><h1>{{ $booking->status === 'pending' ? 'Withdraw your request' : 'Booking cancellation' }}</h1>
        <p class="page-intro">{{ $booking->property->title }} · {{ $booking->check_in->format('M j, Y') }} – {{ $booking->check_out->format('M j, Y') }}</p></div>
    </header>
    @if ($errors->any())
        <div class="booking-errors" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @if ($booking->cancellation)
        @include('cancellations.partials.summary')
    @else
        <div class="cancellation-layout">
            <section class="booking-card cancellation-card">
                <h2>Your booked policy</h2>
                @include('cancellations.partials.policy')
            </section>
            <section class="booking-card cancellation-card">
                @if ($cancellationQuote)
                    <h2>Review your cancellation</h2>
                    @if ($booking->status === 'pending')
                        <p>Your request has not been confirmed. Withdrawing it has no cancellation charge.</p>
                    @endif
                    @include('cancellations.partials.amounts', ['amounts' => $cancellationQuote])
                    <form method="POST" action="{{ route('bookings.cancellation.store', $booking) }}" class="cancellation-form">
                        @csrf
                        <input type="hidden" name="quote_reference" value="{{ $quoteReference }}">
                        <div class="booking-field">
                            <label for="cancellation-reason">Reason <span>(optional)</span></label>
                            <textarea id="cancellation-reason" name="reason" maxlength="500" rows="3" @error('reason') aria-invalid="true" @enderror>{{ old('reason') }}</textarea>
                        </div>
                        <label class="cancellation-confirm">
                            <input type="checkbox" name="confirm_cancellation" value="1" required>
                            <span>I have reviewed the amounts above and confirm {{ $booking->status === 'pending' ? 'withdrawal of this request' : 'cancellation of this booking' }}. *</span>
                        </label>
                        <p class="booking-note">Amounts are checked again when you confirm. If they change, you will be asked to review them again.</p>
                        <div class="cancellation-actions">
                            <a class="button button-secondary" href="{{ route('bookings.show', $booking) }}">Keep my {{ $booking->status === 'pending' ? 'request' : 'booking' }}</a>
                            <button type="submit" class="button button-primary">{{ $booking->status === 'pending' ? 'Confirm withdrawal' : 'Confirm cancellation' }}</button>
                        </div>
                    </form>
                @else
                    <h2>Cancellation unavailable</h2>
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
