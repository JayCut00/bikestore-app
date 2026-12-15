@extends('customer.layout')

@section('ticket-block')
    <div class="ticket-block">
        <span class="ticket-label">Ihre Reparatur</span>
        <span class="ticket-no">Ticket {{ $ticket->number }}</span>
    </div>
@endsection

@section('content')
    <section class="status-head">
        <span class="status-chip chip-{{ $status->value }}">{{ $status->label() }}</span>
        <h1 class="headline">{{ $status->customerHeadline() }}</h1>
        @if ($subline)
            <p class="subline">{{ $subline }}</p>
        @endif
    </section>

    {{-- The action comes first: it is the only thing the customer has to do. --}}
    @if ($approvalRequest)
        @include('customer.approval')
    @endif

    <div @class(['info-row', 'single' => ! $due])>
        <section class="info-box info-bike" aria-label="Ihr Fahrrad">
            <span class="bike-dot" style="--bike-color: {{ $ticket->bike->color->hex() }}" aria-hidden="true"></span>
            <div>
                <p class="bike-name">{{ $ticket->bike->brand }} {{ $ticket->bike->model }}</p>
                <p class="bike-owner">{{ mb_substr($ticket->customer->first_name, 0, 1) }}. {{ $ticket->customer->last_name }}</p>
            </div>
        </section>
        @if ($due)
            <div class="info-box info-due">
                <span class="due-label">{{ $due['label'] }}</span>
                <span class="due-value">{{ $due['value'] }}</span>
            </div>
        @endif
    </div>

    @include('customer.work')

    <section class="panel">
        <h2 class="panel-title">Wo Ihre Reparatur steht</h2>
        <ol class="timeline">
            @foreach ($timeline as $step)
                <li class="step {{ $step['state'] }}" @if ($step['state'] === 'current') aria-current="step" @endif>
                    <span class="step-dot" aria-hidden="true">{{ $step['state'] === 'done' ? '✓' : '' }}</span>
                    <span>
                        <span class="step-label">{{ $step['status'] === App\TicketStatus::Freigabe ? 'Freigabe' : $step['status']->label() }}@if ($step['state'] === 'current')<span class="step-now">Jetzt</span>@endif</span>
                        @if ($step['date'])
                            <span class="step-date">{{ $step['date']->format('d.m.') }}</span>
                        @endif
                    </span>
                </li>
            @endforeach
        </ol>
    </section>

    @if ($status === App\TicketStatus::Fertig)
        <section class="panel">
            <h2 class="panel-title">Abholung</h2>
            <p class="pickup-place">{{ config('shop.display_name') }}<br>{{ config('shop.street') }}<br>{{ config('shop.postal_code') }} {{ config('shop.city') }}</p>
            <p class="pickup-times">{!! implode('<br>', array_map(e(...), config('shop.hours'))) !!}</p>
            <a class="btn-route" href="https://www.google.com/maps/search/?api=1&amp;query={{ rawurlencode(config('shop.street').', '.config('shop.postal_code').' '.config('shop.city')) }}" target="_blank" rel="noopener noreferrer">Route öffnen</a>
        </section>
    @endif
@endsection
