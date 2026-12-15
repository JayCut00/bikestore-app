@props(['steps'])
<section class="panel">
    <h2 class="panel-title">Wo Ihre Reparatur steht</h2>
    <ol class="timeline">
        @foreach ($steps as $step)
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
