<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class Event extends Model
{
    use HasFactory, HasTranslations;

    protected $guarded = ['id'];

    public array $translatable = [
        'name',
        'url',
        'description',
    ];

    public function getTranslatableSlugSourceAttribute(): string
    {
        return 'name';
    }

    public function getTranslatableSlugTargetAttribute(): string
    {
        return 'url';
    }

    protected function formattedPrice(): Attribute
    {
        return Attribute::get(
            fn (): ?string => $this->price !== null
                ? Product::formatPriceValue($this->price)
                : null
        );
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(EventBooking::class);
    }

    /** Sold directly by BLACK MILK (no external ticket link) and priced. */
    public function isBookable(): bool
    {
        return $this->active && $this->price !== null && (float) $this->price > 0 && blank($this->ticket_url);
    }

    public function priceCents(): int
    {
        return (int) round((float) $this->price * 100);
    }

    public function depositCents(): int
    {
        return (int) round($this->priceCents() * 0.3);
    }

    /** null = unlimited. */
    public function seatsLeft(): ?int
    {
        if ($this->seats === null) {
            return null;
        }

        return max(0, $this->seats - $this->bookings()->where('status', 'paid')->count());
    }

    public function isFull(): bool
    {
        return $this->seatsLeft() === 0;
    }

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'sort' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'price' => 'decimal:2',
            'seats' => 'integer',
            'deposit_enabled' => 'boolean',
        ];
    }
}
