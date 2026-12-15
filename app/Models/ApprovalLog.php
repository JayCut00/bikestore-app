<?php

namespace App\Models;

use App\ApprovalEvent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * One step in an approval: who, when, what, and the safety warning shown. Can only be added to.
 */
class ApprovalLog extends Model
{
    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = ['event', 'actor_name', 'user_id', 'proposal', 'safety_warning'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event' => ApprovalEvent::class,
            'proposal' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        $refuse = fn () => throw new LogicException('The approval log is append-only.');

        static::updating($refuse);
        static::deleting($refuse);
    }

    /**
     * @return BelongsTo<ApprovalRequest, $this>
     */
    public function approvalRequest(): BelongsTo
    {
        return $this->belongsTo(ApprovalRequest::class);
    }
}
