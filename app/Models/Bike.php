<?php

namespace App\Models;

use App\BikeColor;
use App\BikeType;
use Database\Factories\BikeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bike extends Model
{
    /** @use HasFactory<BikeFactory> */
    use HasFactory;

    /**
     * Wheel sizes the workshop can pick from.
     *
     * @var list<string>
     */
    public const WHEEL_SIZES = ['20"', '24"', '26"', '27,5"', '28"', '29"'];

    /**
     * Common e-bike motor systems, offered as suggestions (free text is allowed).
     *
     * @var list<string>
     */
    public const MOTOR_SYSTEM_SUGGESTIONS = [
        'Bosch Performance Line CX',
        'Bosch Performance Line',
        'Bosch Active Line Plus',
        'Shimano EP801',
        'Shimano Steps E6100',
        'Yamaha PW-ST',
        'Brose Drive S Mag',
        'Bafang M400',
        'Fazua Ride 60',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'customer_id',
        'brand',
        'model',
        'type',
        'color',
        'frame_size',
        'wheel_size',
        'frame_number',
        'motor_system',
        'battery_type',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => BikeType::class,
            'color' => BikeColor::class,
            'frame_size' => 'integer',
        ];
    }

    /**
     * The customer who owns this bike.
     *
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Service tickets for this bike (its repair history).
     *
     * @return HasMany<Ticket, $this>
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }
}
