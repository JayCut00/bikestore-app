<?php

namespace App\Models;

use App\TicketStatus;
use Database\Factories\CustomStatusFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A sub-status the owner adds inside one of the fixed board columns.
 */
class CustomStatus extends Model
{
    /** @use HasFactory<CustomStatusFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = ['label', 'status', 'sort', 'active'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'sort' => 'integer',
            'active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<CustomStatus>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort')->orderBy('id');
    }

    /**
     * @return HasMany<Ticket, $this>
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }
}
