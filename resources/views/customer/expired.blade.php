@extends('customer.layout')

@section('content')
    <section class="status-head">
        <span class="status-chip chip-abgelaufen">Link abgelaufen</span>
        <h1 class="headline">Dieser Link ist abgelaufen</h1>
        <p class="subline">Ihr Fahrrad ist abgeholt – die Details finden Sie auf Ihrer Rechnung.</p>
    </section>
    <section class="panel">
        <h2 class="panel-title">Noch Fragen?</h2>
        <p>Rufen Sie uns an, wir helfen Ihnen gern weiter.</p>
        @if (config('shop.phone'))
            <a class="btn-route" href="tel:{{ preg_replace('/[^+\d]/', '', config('shop.phone')) }}">{{ config('shop.phone') }}</a>
        @endif
        <p class="pickup-times">{!! implode('<br>', array_map(e(...), config('shop.hours'))) !!}</p>
    </section>
@endsection
