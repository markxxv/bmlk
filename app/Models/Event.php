<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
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
