<?php

namespace App\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Notifications\Notifiable;

class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'phone',
        'sms_opt_in',
        'street',
        'postal_code',
        'city',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sms_opt_in' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sms_opt_in' => 'boolean',
        ];
    }

    public function mobileNumber(): ?string
    {
        return self::toMobileNumber($this->phone);
    }

    /**
     * A phone number as written down at the counter, in the international form SMS needs
     * ("0170 1234567" becomes "+491701234567"). Null when it cannot receive SMS, like a German landline.
     */
    public static function toMobileNumber(?string $phone): ?string
    {
        $number = preg_replace('/[^\d+]/', '', str_replace('(0)', '', $phone ?? ''));
        $number = preg_replace(['/^00/', '/^0/'], ['+', '+49'], $number);
        $pattern = str_starts_with($number, '+49') ? '/^\+491[567]\d{8,9}$/' : '/^\+[1-9]\d{7,14}$/';

        return preg_match($pattern, $number) ? $number : null;
    }

    /**
     * Search by name, email, phone or a bike's frame number. Every word must match somewhere,
     * so "anna müller" finds Anna Müller.
     *
     * @param  Builder<Customer>  $query
     */
    public function scopeSearch(Builder $query, string $term): void
    {
        foreach (preg_split('/\s+/', trim($term), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $like = "%{$word}%";

            $query->where(function (Builder $query) use ($like): void {
                $query->whereLike('first_name', $like)
                    ->orWhereLike('last_name', $like)
                    ->orWhereLike('email', $like)
                    ->orWhereLike('phone', $like)
                    ->orWhereHas('bikes', fn (Builder $bikes) => $bikes->whereLike('frame_number', $like));
            });
        }
    }

    /**
     * The customer's own bike, looked up via bikes.customer_id.
     *
     * @return HasOne<Bike, $this>
     */
    public function bike(): HasOne
    {
        return $this->hasOne(Bike::class)->oldestOfMany();
    }

    /**
     * Bikes purchased by this customer.
     *
     * @return HasMany<Bike, $this>
     */
    public function bikes(): HasMany
    {
        return $this->hasMany(Bike::class);
    }

    /**
     * Service tickets opened by this customer.
     *
     * @return HasMany<Ticket, $this>
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }
}
