<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('customer_code', 32)->nullable()->unique();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone', 25)->nullable();
            $table->enum('role', ['customer', 'admin', 'owner'])->default('customer');
            $table->enum('segment', ['wisatawan', 'instansi', 'mahasiswa'])->default('wisatawan');
            $table->string('institution_name')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('address')->nullable();
            $table->unsignedInteger('loyalty_points')->default(0);
            $table->unsignedInteger('annual_points')->default(0);
            $table->enum('member_level', ['bronze', 'silver', 'gold'])->default('bronze');
            $table->timestamp('points_expire_at')->nullable();
            $table->timestamp('last_rental_at')->nullable();
            $table->string('referral_code', 32)->nullable()->unique();
            $table->foreignId('referred_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('referral_rewarded')->default(false);
            $table->string('ktp_path')->nullable();
            $table->string('sim_path')->nullable();
            $table->enum('identity_status', ['unverified', 'pending', 'verified', 'rejected'])->default('unverified');
            $table->text('identity_notes')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
