<?php

namespace App\Models;

use App\ApprovalItemType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalRequestItem extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'service_id',
        'type',
        'name',
        'quantity',
        'is_hourly',
        'price_cents',
        'safety_critical',
        'concerns_motor_or_battery',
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
            'price_cents' => 'integer',
            'safety_critical' => 'boolean',
            'concerns_motor_or_battery' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<ApprovalRequest, $this>
     */
    public function approvalRequest(): BelongsTo
    {
        return $this->belongsTo(ApprovalRequest::class);
    }

    public static function euro(int $cents): string
    {
        return number_format($cents / 100, 2, ',', '.').' €';
    }

    /**
     * "2 × 59,00 € · Ersatzteil" or "45 Min. · Arbeit". Labour for several pieces shows only the
     * number, because the first piece can cost more than the next ones (spokes).
     */
    public function detail(): string
    {
        if ($this->type === ApprovalItemType::Credit) {
            return $this->type->label();
        }
        $amount = match (true) {
            $this->is_hourly => ($this->quantity * 15).' Min.',
            $this->type === ApprovalItemType::Part || $this->quantity === 1 => "{$this->quantity} × ".self::euro(intdiv($this->price_cents, $this->quantity)),
            default => "{$this->quantity} Stück",
        };

        return "{$amount} · {$this->type->label()}";
    }
}
