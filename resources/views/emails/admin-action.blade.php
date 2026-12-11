<x-mail::message>
Halo, {{ $recipientName }}.

{{ $body }}

@if ($reason)
<x-mail::panel>
**Catatan dari admin Scholr:**<br>
{{ $reason }}
</x-mail::panel>
@endif

@if ($actionUrl && $actionLabel)
<x-mail::button :url="$actionUrl">
{{ $actionLabel }}
</x-mail::button>
@endif

Salam,<br>
Tim Scholr
</x-mail::message>
