{{-- The agreed work with its prices. --}}
@use('App\Models\ApprovalRequestItem')
@props(['ticket'])
<section class="panel">
    <h2 class="panel-title">Was wir machen</h2>
    <ul class="work-list">
        {{-- Nothing agreed in writing yet: only the task, without a price. --}}
        @unless ($ticket->hasAgreedWork())
            <li class="work-row"><span class="work-name">{{ $ticket->subject }}</span></li>
        @endunless
        @foreach ($ticket->items as $item)
            <li class="work-row">
                <span class="work-name">
                    @if ($item->removed_at)
                        <s>{{ $item->label() }}</s> <span class="work-note">entfällt</span>
                    @else
                        {{ $item->label() }}
                    @endif
                </span>
                <span class="work-price">
                    @if ($item->isReduced())
                        <s class="work-agreed"><span class="sr-only">Ursprünglich </span>{{ ApprovalRequestItem::euro($item->agreed_price_cents) }}</s>
                    @endif
                    {{ ApprovalRequestItem::euro($item->currentCents()) }}
                </span>
            </li>
        @endforeach
    </ul>
    @if ($ticket->hasAgreedWork())
        <div class="total-row"><span>Summe (voraussichtlich)</span><span>{{ ApprovalRequestItem::euro($ticket->currentCents()) }}</span></div>
        @if ($ticket->currentCents() !== $ticket->agreedCents())
            <p class="vat-note">Ursprünglich vereinbart: {{ ApprovalRequestItem::euro($ticket->agreedCents()) }}</p>
        @endif
    @endif
    @if ($ticket->items->isNotEmpty())
        <p class="vat-note">Alle Preise inkl. 19 % MwSt.</p>
    @endif
</section>
