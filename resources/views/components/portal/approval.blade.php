{{-- Extra work the customer is asked about, the confirmation step, or the answer given. --}}
@props(['ticket', 'approvalRequest', 'total', 'hasParts', 'isAwaitingAnswer', 'answer', 'safetyWarning'])
<section class="action-card" id="freigabe">
    <h2 class="action-title">Zusätzliche Arbeit ist nötig</h2>
    <p class="action-sub">{{ $approvalRequest->reason }}</p>

    <ul class="extra-list">
        @foreach ($approvalRequest->items as $item)
            <li class="extra-row">
                <span class="extra-main">
                    <span class="extra-name">{{ $item->name }}</span>
                    <span class="extra-meta">{{ $item->detail() }}</span>
                    @if ($item->safety_critical)
                        <span class="extra-safety">Sicherheitsrelevant</span>
                    @endif
                </span>
                <span class="extra-price">{{ App\Models\ApprovalRequestItem::euro($item->price_cents) }}</span>
            </li>
        @endforeach
    </ul>
    <div class="action-total"><span>Summe (voraussichtlich)</span><span>{{ $total }}</span></div>
    <p class="action-note">Alle Preise inkl. 19 % MwSt.</p>

    @if (session('notice'))
        <p class="confirm-question" role="alert">{{ session('notice') }}</p>
    @endif

    @if ($isAwaitingAnswer && $answer === null)
        @if ($safetyWarning)
            <x-portal.safety-warning :text="$safetyWarning" />
        @endif
        <div class="confirm-box">
            <a class="btn-approve" href="{{ $ticket->customerUrl() }}?antwort=freigeben#antwort">Freigeben</a>
            <a class="btn-decline" href="{{ $ticket->customerUrl() }}?antwort=ablehnen#antwort">Ablehnen</a>
        </div>
    @elseif ($isAwaitingAnswer)
        <form class="confirm-box" id="antwort" method="POST" action="{{ route('customer.decide', $ticket->public_token) }}">
            <input type="hidden" name="approval_request_id" value="{{ $approvalRequest->id }}">
            @if ($answer === 'freigeben')
                <p class="confirm-question">Zusätzliche Arbeit für {{ $total }} freigeben?</p>
                <p class="confirm-warning">Ihre Antwort können wir danach nicht mehr ändern. Bei Fragen rufen Sie uns an.</p>
                <button class="btn-approve" type="submit" name="decision" value="approve">Ja, freigeben</button>
            @else
                <p class="confirm-question">Zusätzliche Arbeit ablehnen?</p>
                @if ($safetyWarning)
                    <x-portal.safety-warning :text="$safetyWarning" />
                    <input type="hidden" name="warning_shown" value="1">
                @endif
                <p class="confirm-warning">Wir führen nur die bereits vereinbarte Arbeit aus. Sie können uns danach jederzeit anrufen.</p>
                <button class="btn-decline" type="submit" name="decision" value="decline">Ja, ablehnen</button>
            @endif
            <a class="btn-back" href="{{ $ticket->customerUrl() }}#freigabe">Zurück</a>
        </form>
    @elseif ($approvalRequest->decided_at)
        <div class="confirm-box">
            @if ($approvalRequest->status === App\ApprovalStatus::Approved)
                <p class="result-stamp">Freigegeben am {{ $approvalRequest->decided_at->format('d.m.Y \u\m H:i') }}</p>
                <p class="result-body">Danke. {{ $hasParts ? 'Wir bestellen das Teil' : 'Wir führen die Arbeit aus' }} und melden uns, sobald Ihr Fahrrad fertig ist.</p>
            @else
                <p class="result-stamp">Abgelehnt am {{ $approvalRequest->decided_at->format('d.m.Y \u\m H:i') }}</p>
                @if ($safetyWarning)
                    <x-portal.safety-warning :text="$safetyWarning" />
                @endif
                <p class="result-body">Danke für Ihre Rückmeldung. Wir führen nur die bereits vereinbarte Arbeit aus. Sie können uns danach jederzeit anrufen.</p>
            @endif
        </div>
    @endif
</section>
