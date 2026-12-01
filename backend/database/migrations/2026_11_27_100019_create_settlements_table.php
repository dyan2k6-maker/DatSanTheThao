<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->onDelete('restrict');
            $table->foreignId('court_id')->nullable()->constrained('courts')->onDelete('set null');
            $table->date('period_start');
            $table->date('period_end');
            $table->unsignedBigInteger('gross_amount')->default(0);
            $table->unsignedBigInteger('platform_fee')->default(0);
            $table->unsignedBigInteger('net_payout')->default(0);
            $table->string('ref_code', 50)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('settled_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settlements');
    }
};

