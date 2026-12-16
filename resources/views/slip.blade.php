@php use App\Models\ApprovalRequestItem; @endphp
<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Auftragsbeleg {{ $number }}</title>
    <x-favicon />
    @vite('resources/css/slip.css')
</head>

<body>
    <nav class="toolbar">
        <a href="{{ url('/') }}#/tickets/{{ $number }}">← Zurück</a>
        <button type="button" onclick="window.print()">Drucken</button>
        <span>A4 Querformat, einseitig. Linke Hälfte ans Fahrrad, rechte Hälfte für den Kunden.</span>
    </nav>

    <main class="sheet size-{{ $size }}">
        {{-- Hangs on the bike in public view: last name and bike colour only. No first name, contact details or free text about the customer. --}}
        <section class="half shop-half">
            <div class="punch" aria-hidden="true"></div>
            <p class="shop-number">{{ $number }}</p>
            <div class="shop-name">
                <p>{{ $lastName }}</p>
                <p class="shop-color"><span class="color-dot" style="background: {{ $ticket->bike->color->hex() }}" aria-hidden="true"></span>{{ $ticket->bike->color->value }}</p>
            </div>
            <h2 class="label">Arbeiten</h2>
            @if ($work->isEmpty())
                <p>Noch nicht festgelegt</p>
                <div class="write-lines" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
            @else
                <ul class="shop-work">
                    @foreach ($work as $label)
                        <li>{{ $label }}</li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="half customer-half">
            <header class="slip-head">
                <img class="slip-logo" src="{{ asset('icons/kettenblatt-icon.svg') }}" alt="">
                <div>
                    <p class="slip-shop">{{ config('shop.display_name') }}</p>
                    <p>{{ config('shop.street') }}, {{ config('shop.postal_code') }} {{ config('shop.city') }}</p>
                    <p>Tel. {{ config('shop.phone') }}</p>
                    <p>{{ config('shop.email') }}</p>
                </div>
                <div class="slip-ticket">
                    <p class="slip-doc">Auftragsbeleg</p>
                    <p class="slip-number">{{ $number }}</p>
                    <p>Datum: {{ now()->format('d.m.Y') }}</p>
                </div>
            </header>

            <div class="slip-grid">
                <div>
                    <h2 class="label">Kunde</h2>
                    <p class="value">{{ $ticket->customer->first_name }} {{ $ticket->customer->last_name }}</p>
                </div>
                <div>
                    <h2 class="label">Fahrrad</h2>
                    <p class="value">{{ $ticket->bike->brand }} {{ $ticket->bike->model }}</p>
                    <p>{{ $ticket->bike->color->value }}</p>
                </div>
            </div>

            <h2 class="label">Vereinbarte Arbeiten</h2>
            <ul class="slip-work">
                @unless ($ticket->hasAgreedWork())
                    <li><span>{{ $ticket->subject }}</span></li>
                @endunless
                @foreach ($ticket->items as $item)
                    <li>
                        <span>{{ $item->label() }}@if ($item->removed_at) (entfällt)@endif</span>
                        <span class="price">@if ($item->isReduced())<s>{{ ApprovalRequestItem::euro($item->agreed_price_cents) }}</s> @endif{{ ApprovalRequestItem::euro($item->currentCents()) }}</span>
                    </li>
                @endforeach
            </ul>
            @if ($ticket->hasAgreedWork())
                <p class="slip-total"><span>Summe (voraussichtlich)</span><span class="price">{{ ApprovalRequestItem::euro($ticket->currentCents()) }}</span></p>
                <p>Alle Preise inkl. 19 % MwSt.</p>
            @else
                <p>Den Preis vereinbaren wir noch mit Ihnen.</p>
            @endif

            <footer class="slip-foot">
                <div>
                    <h2 class="label">Öffnungszeiten</h2>
                    @foreach (config('shop.hours') as $line)
                        <p>{{ $line }}</p>
                    @endforeach
                    <p>Bitte bringen Sie diesen Beleg zur Abholung mit.</p>
                </div>
                {{-- Reserved for the QR code to the customer's status page (task I2). --}}
                <div class="qr-box">QR-Code</div>
            </footer>
        </section>
    </main>
</body>

</html>
