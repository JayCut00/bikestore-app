<?php

namespace App\Models;

use App\ApprovalStatus;
use App\TicketStatus;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory;

    /**
     * Relations the board needs for every ticket.
     *
     * @var list<string>
     */
    public const BOARD_RELATIONS = ['customer', 'bike', 'mechanic', 'statusChangedBy', 'customStatus', 'items.service', 'latestApprovalRequest', 'statusChanges'];

    /**
     * Relations the ticket page needs: everything on the board plus who last edited it, the notes and the status history.
     *
     * @var list<string>
     */
    public const DETAIL_RELATIONS = [...self::BOARD_RELATIONS, 'updatedBy', 'notes.author', 'approvalRequests.items', 'approvalRequests.proposer', 'statusHistory.changedBy'];

    /** Days after pickup that the customer's personal link keeps working. */
    public const CUSTOMER_LINK_DAYS = 30;

    /** Waiting longer than this for parts counts as a delay. */
    public const PARTS_DELAY_DAYS = 3;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'number',
        'customer_id',
        'bike_id',
        'subject',
        'description',
        'status',
        'custom_status_id',
        'priority',
        'mechanic_id',
        'status_changed_by',
        'updated_by',
        'due_at',
        'parts_days',
        'parts_eta',
        'closed_at',
    ];

    /**
     * Whoever knows the token can answer for the customer.
     *
     * @var list<string>
     */
    protected $hidden = ['public_token'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'due_at' => 'datetime',
            'parts_days' => 'integer',
            'parts_eta' => 'date',
            'parts_delay_sms_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    /**
     * Give every new ticket a number like "2026-0137" (counter restarts each year) and a personal link.
     */
    protected static function booted(): void
    {
        static::creating(function (Ticket $ticket): void {
            $ticket->number ??= self::nextNumber();
            $ticket->public_token ??= Str::random(40);
        });
        static::created(fn (Ticket $ticket) => $ticket->recordStatus());
        static::updated(function (Ticket $ticket): void {
            if ($ticket->wasChanged('status')) {
                $ticket->recordStatus();
            }
        });
    }

    /**
     * The next free ticket number for the current year.
     */
    public static function nextNumber(): string
    {
        $year = now()->year;
        $lastNumber = self::query()->where('number', 'like', "{$year}-%")->max('number');
        $sequence = $lastNumber ? (int) substr($lastNumber, 5) + 1 : 1;

        return sprintf('%d-%04d', $year, $sequence);
    }

    /**
     * Only tickets still on the board (not picked up yet).
     *
     * @param  Builder<Ticket>  $query
     */
    public function scopeOnBoard(Builder $query): void
    {
        $query->where('status', '!=', TicketStatus::Abgeholt);
    }

    /**
     * Waiting for parts for more than 3 days, counted from the day they were ordered.
     *
     * @param  Builder<Ticket>  $query
     */
    public function scopeDelayedByParts(Builder $query): void
    {
        $query->where('status', TicketStatus::Teile)
            ->whereRaw("date(parts_eta, '-' || parts_days || ' days') < ?", [today()->subDays(self::PARTS_DELAY_DAYS)->toDateString()]);
    }

    /**
     * The customer who opened this ticket.
     *
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * The bike this ticket is about.
     *
     * @return BelongsTo<Bike, $this>
     */
    public function bike(): BelongsTo
    {
        return $this->belongsTo(Bike::class);
    }

    /**
     * The staff member assigned to repair the bike.
     *
     * @return BelongsTo<User, $this>
     */
    public function mechanic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mechanic_id');
    }

    /**
     * The staff member who last changed the status (picked from a list on the tablet).
     *
     * @return BelongsTo<User, $this>
     */
    public function statusChangedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'status_changed_by');
    }

    /**
     * Optional sub-status inside the ticket's board column.
     *
     * @return BelongsTo<CustomStatus, $this>
     */
    public function customStatus(): BelongsTo
    {
        return $this->belongsTo(CustomStatus::class);
    }

    /**
     * The logged-in user who last edited the ticket's details.
     *
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * The customer's personal link; opens without logging in.
     */
    public function customerUrl(): string
    {
        return route('customer.ticket', $this->public_token);
    }

    public function isCustomerLinkExpired(): bool
    {
        return $this->status === TicketStatus::Abgeholt
            && $this->closed_at !== null
            && $this->closed_at->copy()->addDays(self::CUSTOMER_LINK_DAYS)->isPast();
    }

    /**
     * Extra work the customer already approved on this ticket, without credited diagnoses.
     */
    public function approvedExtraWorkCents(): int
    {
        return (int) ApprovalRequestItem::query()
            ->whereHas('approvalRequest', fn (Builder $query) => $query
                ->where('ticket_id', $this->id)
                ->where('status', ApprovalStatus::Approved))
            ->where('price_cents', '>', 0)
            ->sum('price_cents');
    }

    /**
     * Proposed extra work, newest first.
     *
     * @return HasMany<ApprovalRequest, $this>
     */
    public function approvalRequests(): HasMany
    {
        return $this->hasMany(ApprovalRequest::class)->latest('id');
    }

    /**
     * @return HasOne<ApprovalRequest, $this>
     */
    public function latestApprovalRequest(): HasOne
    {
        return $this->hasOne(ApprovalRequest::class)->latestOfMany();
    }

    /**
     * The last proposed extra work when the customer answered it; null once there is a newer proposal
     * or staff moved the ticket on. The step back that the answer itself causes has no staff member.
     */
    public function answeredByCustomer(): ?ApprovalRequest
    {
        $latest = $this->latestApprovalRequest;

        if (! in_array($latest?->status, [ApprovalStatus::Approved, ApprovalStatus::Declined], true)) {
            return null;
        }
        $isMovedOn = $this->statusChanges->contains(
            fn (TicketStatusChange $change): bool => $change->changed_by !== null && $change->changed_at?->gt($latest->decided_at),
        );

        return $isMovedOn ? null : $latest;
    }

    private function recordStatus(): void
    {
        $this->statusChanges()->create(['status' => $this->status, 'changed_at' => now(), 'changed_by' => $this->status_changed_by]);
    }

    /**
     * After an undo: marks the mistake as undone and drops the step back, which only repeats the
     * status before it. The customer never sees either.
     */
    public function forgetUndoneStatus(): void
    {
        [$stepBack, $mistake] = $this->statusChanges()->reorder('id', 'desc')->limit(2)->get()->pad(2, null);
        $stepBack?->delete();
        $mistake?->update(['undone_at' => now()]);
    }

    /**
     * Steps of the customer's timeline, in the order they happened, then the main path still ahead.
     *
     * @param  TicketStatus  $current  The status the customer sees.
     * @return list<array{status: TicketStatus, date: ?Carbon, state: 'done'|'current'|'next'}>
     */
    public function customerTimeline(TicketStatus $current): array
    {
        $steps = $this->statusChanges->map(fn (TicketStatusChange $change): array => ['status' => $change->status, 'date' => $change->changed_at])->all();
        if (($steps[0]['status'] ?? null) !== TicketStatus::Angenommen) {
            array_unshift($steps, ['status' => TicketStatus::Angenommen, 'date' => $this->created_at]);
        }
        if (end($steps)['status'] !== $this->status) {
            $steps[] = ['status' => $this->status, 'date' => null];
        }
        // The customer may see another status than the board, see CustomerTicketController.
        $steps[array_key_last($steps)]['status'] = $current;

        $reached = [];
        foreach ($steps as $index => $step) {
            $previous = end($reached) ?: null;
            // "Fertig" or "Abgeholt" that was taken back never really happened.
            while ($previous && $previous['status']->isFinal() && ! ($previous['status'] === TicketStatus::Fertig && $step['status'] === TicketStatus::Abgeholt)) {
                array_pop($reached);
                $previous = end($reached) ?: null;
            }
            // Back to "Angenommen" in between, like after an answer, is no progress for the customer.
            $isStepBack = $previous && $step['status'] === TicketStatus::Angenommen && $index !== array_key_last($steps);
            if ($isStepBack || ($previous && $previous['status'] === $step['status'])) {
                continue;
            }
            $reached[] = $step;
        }

        $seen = array_column($reached, 'status');
        $ahead = match ($current) {
            TicketStatus::Abgeholt => [],
            TicketStatus::Fertig => [TicketStatus::Abgeholt],
            default => array_values(array_filter(
                [TicketStatus::InArbeit, TicketStatus::Fertig, TicketStatus::Abgeholt],
                fn (TicketStatus $status): bool => ! in_array($status, $seen, true),
            )),
        };
        $last = array_key_last($reached);

        return [
            ...array_map(fn (array $step, int $index): array => [...$step, 'state' => $index === $last ? 'current' : 'done'], $reached, array_keys($reached)),
            ...array_map(fn (TicketStatus $status): array => ['status' => $status, 'date' => null, 'state' => 'next'], $ahead),
        ];
    }

    /**
     * While waiting for parts: ready one workday after the expected delivery. Null once the delivery is late.
     */
    public function readyAfterParts(): ?Carbon
    {
        if ($this->status !== TicketStatus::Teile || ! $this->parts_eta || $this->parts_eta->isBefore(today())) {
            return null;
        }
        $day = $this->parts_eta->copy()->addDay();
        while (! in_array($day->dayOfWeek, config('shop.workdays'), true)) {
            $day->addDay();
        }

        return $day;
    }

    /**
     * When the ticket got its current status, if known.
     */
    public function statusSince(): ?Carbon
    {
        $last = $this->statusChanges->last();

        return $last?->status === $this->status ? $last->changed_at : null;
    }

    /**
     * Work agreed at drop-off; approved extra work does not count.
     */
    public function hasAgreedWork(): bool
    {
        return $this->items->contains('approval_request_id', null);
    }

    /**
     * True while nobody knows yet what has to be repaired: only a diagnosis was agreed.
     */
    public function isDiagnosis(): bool
    {
        $work = $this->items->whereNull('removed_at');

        return $work->isNotEmpty() && $work->every(fn (TicketItem $item): bool => $item->service?->credited_on_repair ?? false);
    }

    public function agreedCents(): int
    {
        return (int) $this->items->sum('agreed_price_cents');
    }

    public function currentCents(): int
    {
        return (int) $this->items->sum(fn (TicketItem $item): int => $item->currentCents());
    }

    /**
     * Agreed work: from drop-off first, then approved extra work.
     *
     * @return HasMany<TicketItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(TicketItem::class)->orderByRaw('COALESCE(approval_request_id, 0)')->orderBy('id');
    }

    /**
     * Steps that count, for everything the customer sees or is told.
     *
     * @return HasMany<TicketStatusChange, $this>
     */
    public function statusChanges(): HasMany
    {
        return $this->statusHistory()->whereNull('undone_at');
    }

    /**
     * Every step including undone ones, for staff only.
     *
     * @return HasMany<TicketStatusChange, $this>
     */
    public function statusHistory(): HasMany
    {
        return $this->hasMany(TicketStatusChange::class)->orderBy('id');
    }

    /**
     * Internal notes, newest first.
     *
     * @return HasMany<TicketNote, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(TicketNote::class)->latest('id');
    }
}
