@extends('layouts.app')

@section('title', 'Notifications')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/bookings.css') }}">
    <link rel="stylesheet" href="{{ asset('css/reservations.css') }}">
    <link rel="stylesheet" href="{{ asset('css/notifications.css') }}">
@endpush

@section('content')
    <div class="dashboard-content booking-page notification-page">
        <header class="page-header">
            <div>
                <p class="eyebrow">Keep up with your stays</p>
                <h1>Notifications</h1>
                <p class="page-intro">Reminders for check-in, your stay and check-out.</p>
            </div>
            @if ($unreadCount)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf @method('PATCH')
                    <button class="promotion-secondary-button" type="submit">Mark all as read</button>
                </form>
            @endif
        </header>

        @if (session('status'))
            <div class="notice notice-success" role="status">{{ session('status') }}</div>
        @endif

        <nav class="reservation-tabs notification-tabs" aria-label="Filter notifications">
            <a href="{{ route('notifications.index') }}" @if ($filter === 'all') aria-current="true" @endif>All</a>
            <a href="{{ route('notifications.index', ['filter' => 'unread']) }}" @if ($filter === 'unread') aria-current="true" @endif>Unread ({{ $unreadCount }})</a>
        </nav>

        @if ($notifications->isEmpty())
            <div class="table-shell">
                <div class="empty-state">
                    <h3>{{ $filter === 'unread' ? 'You are all caught up.' : 'No notifications yet.' }}</h3>
                    <p>{{ $filter === 'unread' ? 'New reminders will appear here.' : 'Reminders arrive here shortly before a confirmed stay.' }}</p>
                </div>
            </div>
        @else
            <div class="notification-list">
                @foreach ($notifications as $notification)
                    @include('notifications.partials.card', ['booking' => $bookings->get($notification->data['booking_id'] ?? null)])
                @endforeach
            </div>
        @endif
        {{ $notifications->links('bookings.partials.pagination') }}
    </div>
@endsection
