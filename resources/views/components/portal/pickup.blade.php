<section class="panel">
    <h2 class="panel-title">Abholung</h2>
    <p class="pickup-place">{{ config('shop.display_name') }}<br>{{ config('shop.street') }}<br>{{ config('shop.postal_code') }} {{ config('shop.city') }}</p>
    <x-portal.hours class="pickup-times" />
    <a class="btn-route" href="https://www.google.com/maps/search/?api=1&amp;query={{ rawurlencode(config('shop.street').', '.config('shop.postal_code').' '.config('shop.city')) }}" target="_blank" rel="noopener noreferrer">Route öffnen</a>
</section>
