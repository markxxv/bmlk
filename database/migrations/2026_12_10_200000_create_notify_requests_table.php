<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notify_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('email');
            $table->string('kind', 10);                          // course | dates
            $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $table->string('locale', 5)->default('fr');
            $table->timestamps();

            $table->index(['kind', 'course_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notify_requests');
    }
};
