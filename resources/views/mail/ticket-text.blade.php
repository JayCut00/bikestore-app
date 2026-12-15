Guten Tag {!! $customerName !!},

{!! implode("\n\n", $paragraphs) !!}

{!! $bikeName !!}, Ticket {{ $ticketNumber }}
@foreach ($rows as [$label, $value])
{!! $label !!}: {!! $value !!}
@endforeach

{!! $button !!}: {!! $url !!}
Dieser Link ist persönlich für Sie. Bitte geben Sie ihn nicht weiter.

Fragen? Rufen Sie uns an: {{ config('shop.phone') }}
{!! config('shop.legal_name') !!}
{{ config('shop.street') }}, {{ config('shop.postal_code') }} {{ config('shop.city') }}
