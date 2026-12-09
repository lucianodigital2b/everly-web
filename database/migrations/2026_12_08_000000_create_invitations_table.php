<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('token', 16)->unique();
            $table->string('partner_a', 60);
            $table->string('partner_b', 60);
            $table->date('wedding_date')->nullable();
            $table->boolean('date_estimated')->default(false);
            $table->string('color_hex', 7)->nullable();
            $table->string('footer', 60)->nullable();
            $table->string('theme', 16)->nullable();
            $table->json('details')->nullable();
            $table->string('locale', 5)->default('en');
            $table->unsignedInteger('views')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitations');
    }
};
