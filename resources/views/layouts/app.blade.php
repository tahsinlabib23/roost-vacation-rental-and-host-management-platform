<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#35422d">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · Roost</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/roost-mark.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&family=Source+Serif+4:opsz,wght@8..60,400;8..60,500;8..60,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/workspace-navigation.css') }}">
    @stack('styles')
    <script src="{{ asset('js/app.js') }}" defer></script>
    <script src="{{ asset('js/workspace-navigation.js') }}" defer></script>
    @stack('scripts')
    <script>
        // Some browsers (Safari, Brave) restore a page from memory on Back without asking the server.
        window.addEventListener('pageshow', (event) => { if (event.persisted) window.location.reload(); });
    </script>
</head>
<body class="dashboard-page">
    <a class="skip-link" href="#main-content">Skip to content</a>
    <div class="mobile-navigation-bar"><span>Roost · {{ $isHost ? 'Hosting' : ($isAdmin ? 'Administration' : 'Travel') }}</span><button type="button" data-navigation-open aria-controls="workspace-sidebar" aria-expanded="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>Menu</button></div>
    <button class="navigation-backdrop" data-navigation-backdrop aria-label="Close navigation" hidden tabindex="-1"></button>
    <div class="workspace">
        <aside class="sidebar" id="workspace-sidebar" aria-label="Account navigation">
            <button class="navigation-close" type="button" data-navigation-close aria-label="Close navigation">✕</button>
            @include('components.brand', ['href' => route('dashboard'), 'variant' => 'sidebar-brand'])

            <div class="sidebar-context"><span class="context-label">Your space</span><span class="context-name">{{ $isAdmin ? 'Administration' : ($isHost ? 'Hosting' : 'Travel') }}</span></div>

            <nav class="side-nav" aria-label="Main navigation">
                <a class="nav-link{{ request()->routeIs('dashboard') ? ' is-active' : '' }}" href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/></svg>
                    <span>Overview</span>
                </a>
                @if ($featuresUnlocked)
                    <a class="nav-link{{ request()->routeIs('reviews.*') ? ' is-active' : '' }}" href="{{ route('reviews.index') }}" @if(request()->routeIs('reviews.*')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9Z"/></svg>
                        <span>Reviews</span>
                    </a>
                @endif
                @if (in_array($user->role, ['guest', 'host'], true))
                    <a class="nav-link{{ request()->routeIs('verification.*') ? ' is-active' : '' }}" href="{{ route('verification.index') }}" @if (request()->routeIs('verification.*')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 8 3v6c0 4-4 7-8 9-4-2-8-5-8-9V6l8-3Z"/><path d="m8 12 3 3 5-6"/></svg>
                        <span>Verification</span>
                    </a>
                @endif
                <a class="nav-link{{ request()->routeIs('account.show') ? ' is-active' : '' }}" href="{{ route('account.show') }}" @if (request()->routeIs('account.show')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg><span>Account details</span>
                </a>
                <a class="nav-link{{ request()->routeIs('help.index') ? ' is-active' : '' }}" href="{{ route('help.index') }}" @if (request()->routeIs('help.index')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 3.5 2.3c-1 .4-1 1.2-1 2.2M12 17h.01"/></svg><span>Help</span>
                </a>
                @if (! $isAdmin && ! $featuresUnlocked)
                    <span class="nav-link verification-nav-locked" aria-disabled="true"><span>{{ $isHost ? 'Hosting features locked' : 'Stay-planning features locked' }}</span></span>
                @endif
                @if ($featuresUnlocked)
                @if ($isHost)
                    <a class="nav-link" href="{{ route('dashboard') }}#properties">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3.5 10 8.5-6 8.5 6v9.5a1 1 0 0 1-1 1h-15a1 1 0 0 1-1-1V10Z"/><path d="M9 20.5v-7h6v7"/></svg>
                        <span>My places</span>
                        @if ($propertyCount > 0)<span class="nav-count">{{ $propertyCount }}</span>@endif
                    </a>
                @endif
                <a class="nav-link{{ request()->routeIs('messages.*') ? ' is-active' : '' }}" href="{{ route('messages.index') }}" @if (request()->routeIs('messages.*')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5.5h16v11H9l-5 3v-14Z"/><path d="M8 10h8M8 13h5"/></svg>
                    <span>Messages</span>
                </a>
                @if ($isHost)
                    <a class="nav-link{{ request()->routeIs('promotions.*') ? ' is-active' : '' }}" href="{{ route('promotions.index') }}" @if (request()->routeIs('promotions.*')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 13.5 13.5 20.5 3.5 10.5V3.5h7l10 10Z"/><circle cx="8" cy="8" r="1.5"/></svg>
                        <span>Discounts</span>
                    </a>
                @endif
                @if ($user->role === 'guest')
                    <a class="nav-link{{ request()->routeIs('properties.index', 'properties.show') ? ' is-active' : '' }}" href="{{ route('properties.index') }}" @if (request()->routeIs('properties.index', 'properties.show')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/></svg>
                        <span>Find a place</span>
                    </a>
                    <a class="nav-link{{ request()->routeIs('bookings.*') ? ' is-active' : '' }}" href="{{ route('bookings.index') }}" @if (request()->routeIs('bookings.*')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5.5" width="17" height="15" rx="2"/><path d="M7.5 3.5v4M16.5 3.5v4M3.5 10h17"/></svg>
                        <span>My stays</span>
                    </a>
                    <a class="nav-link{{ request()->routeIs('notifications.*') ? ' is-active' : '' }}" href="{{ route('notifications.index') }}" @if (request()->routeIs('notifications.*')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 16.5V11a6 6 0 0 1 12 0v5.5l1.5 1.5h-15L6 16.5Z"/><path d="M10 20.5h4M12 5V3"/></svg>
                        <span>Notifications</span>
                        @if ($unreadNotificationCount > 0)<span class="nav-count">{{ $unreadNotificationCount }}<span class="sr-only"> unread</span></span>@endif
                    </a>
                @elseif ($isHost)
                    <a class="nav-link{{ request()->routeIs('host.reservations.*') ? ' is-active' : '' }}" href="{{ route('host.reservations.index') }}" @if (request()->routeIs('host.reservations.*')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5.5" width="17" height="15" rx="2"/><path d="M7.5 3.5v4M16.5 3.5v4M3.5 10h17"/></svg>
                        <span>Reservations</span>
                    </a>
                    <a class="nav-link{{ request()->routeIs('host.cleaning.*', 'host.cleaners.*') ? ' is-active' : '' }}" href="{{ route('host.cleaning.index') }}" @if (request()->routeIs('host.cleaning.*', 'host.cleaners.*')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 4l-7.5 7.5M9.5 10.5l4 4M11.5 8.5c-3 .5-6 2.5-8 5.5l7 7c3-2 5-5 5.5-8M7 17.5l2.5-2.5"/></svg>
                        <span>Cleaning</span>
                    </a>
                @else
                    <a class="nav-link" href="{{ route('dashboard') }}#reservation-list">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5.5" width="17" height="15" rx="2"/><path d="M7.5 3.5v4M16.5 3.5v4M3.5 10h17"/></svg>
                        <span>Reservations</span>
                    </a>
                @endif
                @endif
                @if ($isAdmin)
                    <a class="nav-link{{ request()->routeIs('admin.oversight.*') ? ' is-active' : '' }}" href="{{ route('admin.oversight.index') }}" @if (request()->routeIs('admin.oversight.*')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19h16M7 15V9M12 15V5M17 15v-3"/></svg>
                        <span>Platform oversight</span>
                    </a>
                    <a class="nav-link{{ request()->routeIs('admin.amenities.*') ? ' is-active' : '' }}" href="{{ route('admin.amenities.index') }}" @if (request()->routeIs('admin.amenities.*')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3.5v17M3.5 12h17M5.7 5.7l12.6 12.6M18.3 5.7 5.7 18.3"/></svg>
                        <span>Amenity catalog</span>
                    </a>
                    <a class="nav-link{{ request()->routeIs('admin.identity.*') ? ' is-active' : '' }}" href="{{ route('admin.identity.index') }}" @if (request()->routeIs('admin.identity.*')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 8 3v6c0 4-4 7-8 9-4-2-8-5-8-9V6l8-3Z"/><path d="m8 12 3 3 5-6"/></svg>
                        <span>Identity requests</span>
                    </a>
                @endif
                @if ($featuresUnlocked || $isAdmin)
                <a class="nav-link{{ request()->routeIs('deposits.*') ? ' is-active' : '' }}" href="{{ route('deposits.index') }}" @if (request()->routeIs('deposits.*')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3.5 5 6.5v5.5c0 4.5 3 7.8 7 9 4-1.2 7-4.5 7-9V6.5l-7-3Z"/><path d="M9.5 12.5 11.5 14.5 15 10.5"/></svg>
                    <span>Security deposits</span>
                </a>
                <a class="nav-link{{ request()->routeIs('disputes.*') ? ' is-active' : '' }}" href="{{ route('disputes.index') }}" @if (request()->routeIs('disputes.*')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v18M5 8h14M6 8l-2 6h4l-2-6ZM18 8l-2 6h4l-2-6ZM8 21h8"/></svg>
                    <span>Disputes &amp; mediation</span>
                    @if (($openDisputesCount ?? 0) > 0)<span class="nav-count">{{ $openDisputesCount }}</span>@endif
                </a>
                @if ($canViewEarnings)
                    <a class="nav-link{{ request()->routeIs('earnings.*') ? ' is-active' : '' }}" href="{{ route('earnings.index') }}" @if (request()->routeIs('earnings.*')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7.5h16v9H4z"/><circle cx="12" cy="12" r="2.2"/></svg>
                        <span>Earnings &amp; payouts</span>
                    </a>
                @endif
                @if ($isHost || $hasCoHostAccess)
                    <a class="nav-link{{ request()->routeIs('cohosts.*') ? ' is-active' : '' }}" href="{{ route('cohosts.index') }}" @if (request()->routeIs('cohosts.*')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8.5" r="3"/><path d="M3.5 19.5a5.5 5.5 0 0 1 11 0"/><circle cx="16.5" cy="9.5" r="2.5"/><path d="M15.5 19.5a4.5 4.5 0 0 1 5-4.4"/></svg>
                        <span>Co-hosts</span>
                    </a>
                @endif
                <a class="nav-link{{ request()->routeIs('wishlists.*') ? ' is-active' : '' }}" href="{{ route('wishlists.index') }}" @if (request()->routeIs('wishlists.*')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20s-7-4.5-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.5-7 10-7 10Z"/></svg>
                    <span>Wishlists</span>
                </a>
                @endif
            </nav>

            <div class="sidebar-note"><span class="note-rule" aria-hidden="true"></span><p>{{ $isAdmin ? 'Careful checks build trust.' : ($isHost ? 'The small details make a stay feel like home.' : 'Good trips begin with a place that feels right.') }}</p></div>

            <div class="sidebar-bottom">
                <div class="sidebar-user">
                    <span class="avatar">{{ mb_substr($user->name, 0, 1) }}</span>
                    <span class="sidebar-user-copy"><strong>{{ $user->name }}</strong><small>{{ $accountRoleLabel }}</small></span>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="signout-button" type="submit" aria-label="Sign out">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3.5M20.5 4v16h-8"/></svg>
                        <span>Sign out</span>
                    </button>
                </form>
            </div>
        </aside>

        <main class="main-content" id="main-content" tabindex="-1">
            @yield('content')
            <footer class="workspace-footer"><span>Roost</span><span>Make room for a better stay.</span></footer>
        </main>
    </div>
</body>
</html>
