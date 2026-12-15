@if (config('shop.phone'))
    <a {{ $attributes }} href="tel:{{ preg_replace('/[^+\d]/', '', config('shop.phone')) }}">{{ config('shop.phone') }}</a>
@endif
