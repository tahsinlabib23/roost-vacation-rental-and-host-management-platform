{{-- Plain text, so nothing is HTML-escaped here. --}}
Hello {!! $guestName !!},

{!! $intro !!}

@foreach ($facts as $label => $value)
{!! $label !!}: {!! $value !!}
@endforeach
@foreach ($sections as $heading => $text)

{!! $heading !!}
{!! $text !!}
@endforeach

View your check-in details: {!! $url !!}

Roost
