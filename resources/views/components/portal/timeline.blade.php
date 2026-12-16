{{-- $answerGiven: the current step is the answer the customer gave, not one we wait for. --}}
@props(['steps', 'answerGiven' => null])
<section class="panel">
    <h2 class="panel-title">Wo Ihre Reparatur steht</h2>
    <ol class="timeline">
        @foreach ($steps as $step)
            @php($isAnswer = $answerGiven && $step['state'] === 'current')
            @php($date = $isAnswer ? $answerGiven['date'] : $step['date'])
            <li class="step {{ $step['state'] }}" @if ($step['state'] === 'current') aria-current="step" @endif>
                <span class="step-dot" aria-hidden="true">{{ $step['state'] === 'done' ? '✓' : '' }}</span>
                <span>
                    <span class="step-label">{{ $isAnswer ? $answerGiven['label'] : ($step['status'] === App\TicketStatus::Freigabe ? 'Freigabe' : $step['status']->label()) }}@if ($step['state'] === 'current')<span class="step-now">Jetzt</span>@endif</span>
                    @if ($date)
                        <span class="step-date">{{ $date->format('d.m.') }}</span>
                    @endif
                </span>
            </li>
        @endforeach
    </ol>
</section>
