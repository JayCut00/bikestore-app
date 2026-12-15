<?php

namespace App\Models;

use App\ApprovalItemType;
use App\ReviewReason;
use App\Role;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * The owner's settings: when he checks extra work before the customer sees it, and the parts delay SMS.
 */
class ApprovalSettings extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = ['part_limit_cents', 'total_limit_cents', 'review_apprentice', 'review_motor_or_battery', 'sms_parts_delay'];

    /**
     * Rules agreed on 15 Dec 2026, used until the owner saves his own.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'part_limit_cents' => 5000,
        'total_limit_cents' => 15000,
        'review_apprentice' => true,
        'review_motor_or_battery' => true,
        'sms_parts_delay' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'part_limit_cents' => 'integer',
            'total_limit_cents' => 'integer',
            'review_apprentice' => 'boolean',
            'review_motor_or_battery' => 'boolean',
            'sms_parts_delay' => 'boolean',
        ];
    }

    public static function current(): self
    {
        return self::query()->first() ?? new self;
    }

    /**
     * @param  Collection<int, ApprovalRequestItem>  $items
     * @param  int  $approvedEarlierCents  Extra work the customer already approved on this ticket.
     * @return list<string> Values of ReviewReason.
     */
    public function reasonsForReview(Collection $items, User $proposer, int $approvedEarlierCents): array
    {
        // A credited diagnosis does not make room for more work without a check.
        $work = $items->reject(fn (ApprovalRequestItem $item): bool => $item->type === ApprovalItemType::Credit);

        return array_keys(array_filter([
            ReviewReason::PartOverLimit->value => $work->contains(
                fn (ApprovalRequestItem $item): bool => $item->type === ApprovalItemType::Part
                    && $item->price_cents > $this->part_limit_cents * $item->quantity,
            ),
            ReviewReason::TotalOverLimit->value => $approvedEarlierCents + $work->sum('price_cents') > $this->total_limit_cents,
            ReviewReason::Apprentice->value => $this->review_apprentice && $proposer->role === Role::Apprentice,
            ReviewReason::MotorOrBattery->value => $this->review_motor_or_battery && $work->contains('concerns_motor_or_battery', true),
            ReviewReason::CustomLabour->value => $work->contains('type', ApprovalItemType::CustomLabour),
        ]));
    }
}
