<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kettenblatt – Ihre Reparatur</title>
    @vite('resources/css/customer.css')
</head>

<body>
    <header class="site-header">
        <div class="wrap">
            <div class="brand">
                <span class="brand-mark" aria-hidden="true"></span>
                <div>
                    <div class="brand-name">{{ config('shop.name') }}</div>
                    <div class="brand-sub">{{ config('shop.subtitle') }}</div>
                </div>
            </div>
            @yield('ticket-block')
        </div>
    </header>

    <main>
        <div class="wrap page">
            @yield('content')
        </div>
    </main>

    <footer class="site-footer">
        <div class="wrap">
            <p class="footer-cta">Fragen? Rufen Sie uns an</p>
            @if (config('shop.phone'))
                <a class="footer-phone" href="tel:{{ preg_replace('/[^+\d]/', '', config('shop.phone')) }}">{{ config('shop.phone') }}</a>
            @endif
            <p class="footer-hours">{!! implode('<br>', array_map(e(...), config('shop.hours'))) !!}</p>
            <p class="footer-note">Dieser Link ist persönlich für Sie. Bitte geben Sie ihn nicht weiter.</p>
        </div>
    </footer>
</body>

</html>
