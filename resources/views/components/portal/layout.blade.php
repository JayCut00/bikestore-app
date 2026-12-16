<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kettenblatt – Ihre Reparatur</title>
    <x-favicon />
    @vite('resources/css/portal.css')
</head>

<body>
    <header class="site-header">
        <div class="wrap">
            <img class="brand-logo" src="{{ asset('icons/kettenblatt-logo-dark.png') }}" alt="{{ config('shop.name') }}, {{ config('shop.subtitle') }}" width="1200" height="320">
            {{ $header ?? '' }}
        </div>
    </header>

    <main>
        <div class="wrap page">
            {{ $slot }}
        </div>
    </main>

    <footer class="site-footer">
        <div class="wrap">
            <p class="footer-cta">Fragen? Rufen Sie uns an</p>
            <x-portal.phone class="footer-phone" />
            <x-portal.hours class="footer-hours" />
            <p class="footer-note">Dieser Link ist persönlich für Sie. Bitte geben Sie ihn nicht weiter.</p>
        </div>
    </footer>
</body>

</html>
