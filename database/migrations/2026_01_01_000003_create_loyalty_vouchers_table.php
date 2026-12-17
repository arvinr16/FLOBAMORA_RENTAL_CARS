<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loyalty_vouchers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('code', 40)->unique();
            $table->enum('type', ['discount_10k', 'free_driver_1d', 'birthday_75k', 'winback_reward']);
            $table->string('title');
            $table->unsignedInteger('points_spent')->default(0);
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->enum('status', ['pending_admin', 'active', 'used', 'expired', 'rejected'])->default('active');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->unsignedBigInteger('used_in_booking_id')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loyalty_vouchers');
    }
};
