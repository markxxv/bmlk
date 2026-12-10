<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_bookings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('phone', 60)->nullable();
            $table->string('kind', 10);                       // deposit | full
            $table->unsignedInteger('amount_cents');          // charged now
            $table->unsignedInteger('total_cents');           // full price of the date
            $table->string('currency', 3)->default('eur');
            $table->string('status', 20)->default('pending'); // pending | paid | failed | expired | refunded
            $table->string('locale', 5)->default('fr');
            $table->string('access_token', 64);
            $table->string('stripe_session_id')->nullable()->unique();
            $table->string('stripe_payment_intent_id')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('confirmation_sent_at')->nullable();
            $table->timestamp('telegram_sent_at')->nullable();
            $table->timestamps();

            $table->index(['event_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_bookings');
    }
};
