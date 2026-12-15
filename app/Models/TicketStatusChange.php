<?php

namespace App\Models;

use App\TicketStatus;
use Illuminate\Database\Eloquent\Model;

/**
 * One step a ticket reached, with the time when it is known.
 */
class TicketStatusChange extends Model
{
    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = ['status', 'changed_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'changed_at' => 'datetime',
        ];
    }
}
