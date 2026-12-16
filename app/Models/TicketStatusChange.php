<?php

namespace App\Models;

use App\TicketStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One step a ticket reached, with the time and the staff member when they are known.
 */
class TicketStatusChange extends Model
{
    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = ['status', 'changed_at', 'changed_by', 'undone_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'changed_at' => 'datetime',
            'undone_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
