<?php

namespace App\Models;

use App\ApprovalEvent;
use App\ApprovalItemType;
use App\ApprovalStatus;
use App\Notifications\ExtraWorkRequested;
use App\ReviewReason;
use App\TicketStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Extra work proposed on a ticket. It goes to the customer directly, or first to the owner
 * when one of his rules applies. Every step is written to the append-only log.
 */
class ApprovalRequest extends Model
{
    public const SAFETY_WARNING = 'Ohne diese Reparatur ist Ihr Fahrrad nicht verkehrssicher.';

    /**
     * @var list<string>
     */
    protected $fillable = ['status', 'reason', 'proposed_by', 'review_reasons'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ApprovalStatus::class,
            'review_reasons' => 'array',
            'sent_at' => 'datetime',
            'decided_at' => 'datetime',
            'status_before' => TicketStatus::class,
        ];
    }

    /**
     * @param  Collection<int, ApprovalRequestItem>  $items
     * @param  User  $user  The logged-in account, which can be the shared tablet.
     * @param  User  $proposer  The person who puts the proposal together.
     */
    public static function propose(Ticket $ticket, User $user, User $proposer, string $reason, Collection $items): self
    {
        return DB::transaction(function () use ($ticket, $user, $proposer, $reason, $items): self {
            $ticket->refresh();
            if ($ticket->status === TicketStatus::Abgeholt) {
                self::fail('Das Fahrrad ist schon abgeholt.');
            }
            if ($ticket->status === TicketStatus::Angenommen && ! $ticket->hasAgreedWork()) {
                self::fail('Bitte zuerst die vereinbarten Arbeiten festlegen.');
            }
            if ($ticket->approvalRequests()->open()->exists()) {
                self::fail('Für dieses Ticket ist noch eine Zusatzarbeit offen.');
            }

            // Only the owner's own login skips the check; picking his name on the tablet does not.
            $reviewReasons = $user->role->canReviewExtraWork()
                ? []
                : ApprovalSettings::current()->reasonsForReview($items, $proposer, $ticket->approvedExtraWorkCents());

            $approvalRequest = $ticket->approvalRequests()->create([
                'status' => ApprovalStatus::InReview,
                'reason' => $reason,
                'proposed_by' => $proposer->id,
                'review_reasons' => $reviewReasons,
            ]);
            $approvalRequest->items()->saveMany($items);
            $approvalRequest->log(ApprovalEvent::Proposed, $proposer->name, $user);

            if ($reviewReasons === []) {
                $approvalRequest->send($proposer->name, $user);
            }

            return $approvalRequest;
        });
    }

    public function approveByOwner(User $owner): void
    {
        DB::transaction(function () use ($owner): void {
            $this->expectStatus(ApprovalStatus::InReview);
            if ($this->ticket->status === TicketStatus::Abgeholt) {
                self::fail('Das Fahrrad ist schon abgeholt.');
            }
            $this->reviewed_by = $owner->id;
            $this->log(ApprovalEvent::OwnerApproved, $owner->name, $owner);
            $this->send($owner->name, $owner);
        });
    }

    public function rejectByOwner(User $owner, ?string $note): void
    {
        DB::transaction(function () use ($owner, $note): void {
            $this->expectStatus(ApprovalStatus::InReview);
            $this->reviewed_by = $owner->id;
            $this->review_note = $note;
            $this->status = ApprovalStatus::Rejected;
            $this->save();
            $this->log(ApprovalEvent::OwnerRejected, $owner->name, $owner);
        });
    }

    public function withdraw(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $this->expectStatus(...ApprovalStatus::open());
            $wasSent = $this->status === ApprovalStatus::Sent;
            $this->status = ApprovalStatus::Withdrawn;
            $this->save();
            $this->log(ApprovalEvent::Withdrawn, $user->name, $user);
            if ($wasSent) {
                $this->returnTicket();
            }
        });
    }

    /**
     * The customer's answer through the personal link. It is final.
     */
    public function decideByCustomer(bool $approved): void
    {
        DB::transaction(function () use ($approved): void {
            $this->expectStatus(ApprovalStatus::Sent);
            if (! $this->isAwaitingCustomer()) {
                self::fail('Das Fahrrad ist schon abgeholt.');
            }
            $this->status = $approved ? ApprovalStatus::Approved : ApprovalStatus::Declined;
            $this->decided_at = now();
            $this->save();
            if ($approved) {
                $this->ticket->items()->saveMany($this->items->map(TicketItem::fromProposal(...)));
                // More work: the promised date no longer holds until staff set a new one.
                $this->ticket->update(['due_at' => null]);
            }

            $customer = $this->ticket->customer;
            $this->log(
                $approved ? ApprovalEvent::CustomerApproved : ApprovalEvent::CustomerDeclined,
                "{$customer->first_name} {$customer->last_name}",
                safetyWarning: ! $approved && $this->isSafetyCritical() ? self::SAFETY_WARNING : null,
            );
            $this->returnTicket();
        });
    }

    private function send(string $actorName, User $user): void
    {
        $ticket = $this->ticket;
        $this->status = ApprovalStatus::Sent;
        $this->sent_at = now();
        $this->status_before = $ticket->status;
        $this->custom_status_before_id = $ticket->custom_status_id;
        $this->save();

        $ticket->status = TicketStatus::Freigabe;
        $ticket->custom_status_id = null;
        $ticket->status_changed_by = $this->proposed_by;
        $ticket->save();

        $this->log(ApprovalEvent::Sent, $actorName, $user);
        $ticket->customer->notify(new ExtraWorkRequested($this));
    }

    /**
     * Takes the ticket out of "freigabe", back to where it was. Does nothing when staff moved it already.
     */
    private function returnTicket(): void
    {
        $ticket = $this->ticket;
        if ($ticket->status !== TicketStatus::Freigabe) {
            return;
        }

        $isWorkLeft = $this->status === ApprovalStatus::Approved && $this->status_before === TicketStatus::Fertig;
        if ($isWorkLeft || in_array($this->status_before, [null, TicketStatus::Freigabe], true)) {
            $ticket->status = TicketStatus::InArbeit;
        } else {
            $ticket->status = $this->status_before;
            $ticket->custom_status_id = $this->custom_status_before_id;
        }
        $ticket->status_changed_by = null;
        $ticket->save();
    }

    private function log(ApprovalEvent $event, string $actorName, ?User $user = null, ?string $safetyWarning = null): void
    {
        $this->logs()->create([
            'event' => $event,
            'actor_name' => $actorName,
            'user_id' => $user?->id,
            'proposal' => [
                'reason' => $this->reason,
                'items' => $this->items()->get()->map->only(['type', 'name', 'quantity', 'is_hourly', 'price_cents', 'safety_critical'])->all(),
                'total_cents' => $this->totalCents(),
                'review_note' => $this->review_note,
            ],
            'safety_warning' => $safetyWarning,
        ]);
    }

    /**
     * Guards against acting on a page that is out of date.
     */
    private function expectStatus(ApprovalStatus ...$expected): void
    {
        $this->refresh();
        if (! in_array($this->status, $expected, true)) {
            self::fail('Über diese Zusatzarbeit wurde inzwischen schon entschieden.');
        }
    }

    private static function fail(string $message): never
    {
        throw ValidationException::withMessages(['approval_request' => $message]);
    }

    public function totalCents(): int
    {
        return (int) $this->items->sum('price_cents');
    }

    public function isSafetyCritical(): bool
    {
        return $this->items->contains('safety_critical', true);
    }

    public function isAwaitingCustomer(): bool
    {
        return $this->status === ApprovalStatus::Sent && $this->ticket->status !== TicketStatus::Abgeholt;
    }

    /**
     * @return list<string>
     */
    public function reviewReasonLabels(): array
    {
        return array_map(fn (string $reason): string => ReviewReason::from($reason)->label(), $this->review_reasons);
    }

    /**
     * @param  Builder<ApprovalRequest>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', ApprovalStatus::open());
    }

    /**
     * @return BelongsTo<Ticket, $this>
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function proposer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }

    /**
     * Credits are listed last, right above the total.
     *
     * @return HasMany<ApprovalRequestItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ApprovalRequestItem::class)
            ->orderByRaw('CASE WHEN type = ? THEN 1 ELSE 0 END', [ApprovalItemType::Credit->value])
            ->orderBy('id');
    }

    /**
     * @return HasMany<ApprovalLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(ApprovalLog::class)->orderBy('id');
    }
}
