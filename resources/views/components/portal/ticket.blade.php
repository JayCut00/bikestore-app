{{-- Page: the customer's repair, filled by Portal\CustomerTicketController. --}}
<x-portal.layout>
    <x-slot:header>
        <div class="ticket-block">
            <span class="ticket-label">Ihre Reparatur</span>
            <span class="ticket-no">Ticket {{ $ticket->number }}</span>
        </div>
    </x-slot:header>

    <section class="status-head">
        @if ($answerGiven)
            <span class="status-chip chip-{{ $answerGiven['chip'] }}">{{ $answerGiven['label'] }}</span>
            <h1 class="headline">{{ $answerGiven['headline'] }}</h1>
        @else
            <span class="status-chip chip-{{ $status->value }}">{{ $status->label() }}</span>
            <h1 class="headline">{{ $status->customerHeadline() }}</h1>
        @endif
        @if ($subline)
            <p class="subline">{{ $subline }}</p>
        @endif
    </section>

    {{-- The action comes first: it is the only thing the customer has to do. --}}
    @if ($approvalRequest)
        <x-portal.approval :$ticket :$approvalRequest :$total :$hasParts :$isAwaitingAnswer :$answer :$safetyWarning />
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
            <div @class(['info-box info-due', 'is-open' => $due['isOpen'] ?? false])>
                <span class="due-label">{{ $due['label'] }}</span>
                <span class="due-value">{{ $due['value'] }}</span>
            </div>
        @endif
    </div>

    <x-portal.work :$ticket />
    <x-portal.timeline :steps="$timeline" :$answerGiven />

    @if ($status === App\TicketStatus::Fertig)
        <x-portal.pickup />
    @endif
</x-portal.layout>
