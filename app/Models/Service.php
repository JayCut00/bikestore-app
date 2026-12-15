<?php

namespace App\Models;

use App\PriceType;
use App\SafetyRelevance;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A line on the price list: labour in cents, including 19 % VAT.
 */
class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'category',
        'name',
        'description',
        'price_cents',
        'price_type',
        'additional_unit_price_cents',
        'hint_above_quantity',
        'quantity_hint',
        'parts_included',
        'safety_relevance',
        'credited_on_repair',
        'concerns_motor_or_battery',
        'remark',
        'sort',
        'active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'price_type' => PriceType::class,
            'additional_unit_price_cents' => 'integer',
            'hint_above_quantity' => 'integer',
            'parts_included' => 'boolean',
            'safety_relevance' => SafetyRelevance::class,
            'credited_on_repair' => 'boolean',
            'concerns_motor_or_battery' => 'boolean',
            'sort' => 'integer',
            'active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<Service>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort')->orderBy('id');
    }

    /**
     * List price in cents for a number of units. For hourly services a unit is a started
     * quarter of an hour; for "ab" services this is the minimum.
     */
    public function priceForQuantity(int $quantity): int
    {
        if ($quantity < 1) {
            return 0;
        }

        if ($this->price_type === PriceType::Hourly) {
            return (int) round($this->price_cents * $quantity / 4);
        }

        return $this->price_cents + ($quantity - 1) * ($this->additional_unit_price_cents ?? $this->price_cents);
    }
}
