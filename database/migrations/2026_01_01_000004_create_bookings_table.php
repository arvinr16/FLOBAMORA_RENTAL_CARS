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
            $table->string('booking_code', 32)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->enum('service_type', ['harian', 'mingguan', 'bulanan', 'tahunan', 'tour'])->default('harian');
            $table->boolean('with_driver')->default(false);
            $table->boolean('with_tour_package')->default(false);
            $table->string('tour_route')->nullable();
            $table->string('pickup_location');
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedSmallInteger('duration_days');
            $table->unsignedBigInteger('base_price');
            $table->unsignedBigInteger('driver_fee')->default(0);
            $table->unsignedBigInteger('tour_fee')->default(0);
            $table->unsignedBigInteger('delivery_fee')->default(0);
            $table->unsignedTinyInteger('member_discount_percent')->default(0);
            $table->unsignedBigInteger('member_discount_amount')->default(0);
            $table->foreignId('promo_id')->nullable()->constrained('promos')->nullOnDelete();
            $table->string('promo_code', 40)->nullable();
            $table->unsignedBigInteger('promo_discount_amount')->default(0);
            $table->foreignId('voucher_id')->nullable()->constrained('loyalty_vouchers')->nullOnDelete();
            $table->unsignedBigInteger('voucher_discount_amount')->default(0);
            $table->unsignedBigInteger('total_price');
            $table->unsignedBigInteger('cross_sell_revenue')->default(0);
            $table->enum('payment_method', ['qris', 'transfer_bank', 'virtual_account', 'invoice_instansi'])->default('qris');
            $table->enum('payment_status', ['unpaid', 'pending_verification', 'paid', 'invoiced', 'refunded'])->default('pending_verification');
            $table->string('payment_proof_path')->nullable();
            $table->string('ktp_path')->nullable();
            $table->string('sim_path')->nullable();
            $table->enum('document_status', ['pending', 'verified', 'rejected'])->default('pending');
            $table->enum('status', ['pending', 'confirmed', 'ongoing', 'completed', 'cancelled'])->default('pending');
            $table->unsignedInteger('points_earned')->default(0);
            $table->boolean('points_awarded')->default(false);
            $table->string('invoice_number', 50)->nullable()->unique();
            $table->text('notes')->nullable();
            $table->text('admin_notes')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
