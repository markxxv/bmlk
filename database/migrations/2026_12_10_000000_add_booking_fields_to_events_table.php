<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('language', 60)->nullable()->after('address');
            $table->unsignedSmallInteger('seats')->nullable()->after('price');
            $table->boolean('deposit_enabled')->default(false)->after('seats');
            $table->text('telegram_url')->nullable()->after('ticket_url');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['language', 'seats', 'deposit_enabled', 'telegram_url']);
        });
    }
};
