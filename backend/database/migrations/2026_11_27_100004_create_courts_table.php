<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->onDelete('cascade');
            $table->string('name', 200);
            $table->string('sport', 30)->index();
            $table->string('type', 100);
            $table->string('surface', 100);
            $table->text('description')->nullable();
            $table->string('address', 255);
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->json('images')->nullable();
            $table->json('amenities')->nullable();
            $table->json('attrs')->nullable();
            $table->unsignedTinyInteger('deposit_percent')->default(30);
            $table->unsignedSmallInteger('free_cancellation_hours')->default(4);
            $table->time('open_time')->default('06:00:00');
            $table->time('close_time')->default('23:00:00');
            $table->unsignedSmallInteger('slot_duration_minutes')->default(60);
            $table->decimal('rating', 3, 2)->default(0);
            $table->unsignedInteger('review_count')->default(0);
            $table->string('status', 20)->default('pending')->index();
            $table->text('reject_reason')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courts');
    }
};

