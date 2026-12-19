<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The "why did you cancel?" email, one row per cancellation. The row is
     * written when RevenueCat reports the cancellation and is the queue the
     * scheduled sender reads, so a mail failure never loses who to write to.
     */
    public function up(): void
    {
        Schema::create('cancellation_emails', function (Blueprint $table) {
            $table->id();
            $table->string('rc_event_id')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('email');
            $table->string('name')->nullable();
            $table->string('language', 5);
            $table->string('period_type', 20)->nullable();
            $table->string('product_id')->nullable();
            $table->string('status', 20)->default('pending')->index(); // pending|sent|skipped|failed
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->text('error')->nullable();
            $table->timestamp('send_after');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cancellation_emails');
    }
};
