<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tournaments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->onDelete('cascade');
            $table->string('name', 200);
            $table->string('sport', 30)->index();
            $table->string('cover', 500)->nullable();
            $table->string('prize', 200);
            $table->unsignedBigInteger('fee')->default(0);
            $table->unsignedSmallInteger('max_teams')->default(16);
            $table->date('register_from');
            $table->date('register_to');
            $table->text('rules')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('approved_at')->nullable();
            $table->text('reject_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tournaments');
    }
};

