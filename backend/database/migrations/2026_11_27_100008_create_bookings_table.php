<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('user_id')->constrained('users')->onDelete('restrict');
            $table->foreignId('court_id')->constrained('courts')->onDelete('restrict');
            $table->foreignId('sub_court_id')->constrained('sub_courts')->onDelete('restrict');
            $table->foreignId('owner_id')->constrained('users')->onDelete('restrict');
            $table->date('booking_date')->index();
            $table->time('start_time');
            $table->time('end_time');
            $table->json('selected_slots')->nullable();
            $table->unsignedBigInteger('total_price');
            $table->unsignedBigInteger('deposit')->default(0);
            $table->foreignId('voucher_id')->nullable()->constrained('vouchers')->onDelete('set null');
            $table->string('voucher_code', 50)->nullable();
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->unsignedBigInteger('final_amount');
            $table->unsignedBigInteger('amount_paid')->default(0);
            $table->unsignedBigInteger('remaining')->default(0);
            $table->string('payment_method', 20)->default('cash');
            $table->string('payment_status', 20)->default('unpaid')->index();
            $table->string('status', 20)->default('pending')->index();
            $table->text('note')->nullable();
            $table->text('reject_reason')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->string('cancelled_by', 20)->nullable();
            $table->text('qr_payload')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('checked_out_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamp('no_show_at')->nullable();
            $table->timestamps();

            $table->index(['owner_id', 'booking_date', 'status']);
            $table->index(['sub_court_id', 'booking_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};

