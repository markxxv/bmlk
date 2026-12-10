<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventBooking extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'total_cents' => 'integer',
            'paid_at' => 'datetime',
            'confirmation_sent_at' => 'datetime',
            'telegram_sent_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function balanceCents(): int
    {
        return max(0, $this->total_cents - $this->amount_cents);
    }
}
