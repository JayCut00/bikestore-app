<?php

namespace App\Models;

use App\ApprovalItemType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * A line of work the customer agreed to. The agreed price is kept for good; only the owner
 * can lower the current price or drop the line.
 */
class TicketItem extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'approval_request_id',
        'service_id',
        'type',
        'name',
        'quantity',
        'is_hourly',
        'agreed_price_cents',
        'price_cents',
        'removed_at',
        'adjusted_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ApprovalItemType::class,
            'quantity' => 'integer',
            'is_hourly' => 'boolean',
            'agreed_price_cents' => 'integer',
            'price_cents' => 'integer',
            'removed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (TicketItem $item): void {
            if ($item->isDirty('agreed_price_cents')) {
                throw new LogicException('The price the customer agreed to cannot be changed.');
            }
        });
    }

    public static function fromProposal(ApprovalRequestItem $item): self
    {
        return new self([
            ...$item->only(['approval_request_id', 'service_id', 'type', 'name', 'quantity', 'is_hourly', 'price_cents']),
            'agreed_price_cents' => $item->price_cents,
        ]);
    }

    /**
     * "Speiche wechseln (3 ×)" or "Arbeitszeit (45 Min.)"
     */
    public function label(): string
    {
        return match (true) {
            $this->type === ApprovalItemType::Credit => "{$this->type->label()} {$this->name}",
            $this->is_hourly => "{$this->name} (".($this->quantity * 15).' Min.)',
            $this->quantity > 1 => "{$this->name} ({$this->quantity} ×)",
            default => $this->name,
        };
    }

    /** What the customer pays for this line now. */
    public function currentCents(): int
    {
        return $this->removed_at ? 0 : $this->price_cents;
    }

    public function isReduced(): bool
    {
        return $this->currentCents() !== $this->agreed_price_cents;
    }

    /**
     * @return BelongsTo<Ticket, $this>
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
