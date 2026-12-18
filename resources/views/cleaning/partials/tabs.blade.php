<nav class="reservation-tabs cleaning-sections" aria-label="Cleaning sections">
    <a href="{{ route('host.cleaning.index') }}" @if (request()->routeIs('host.cleaning.*')) aria-current="page" @endif>Schedule</a>
    <a href="{{ route('host.cleaners.index') }}" @if (request()->routeIs('host.cleaners.*')) aria-current="page" @endif>Cleaning crew</a>
</nav>
