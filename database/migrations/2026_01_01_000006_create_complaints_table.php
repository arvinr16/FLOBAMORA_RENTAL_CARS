<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_code', 32)->unique();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('category', 100);
            $table->string('subject');
            $table->text('description');
            $table->enum('status', ['baru', 'diproses', 'menunggu_konfirmasi', 'eskalasi_owner', 'selesai'])->default('baru');
            $table->foreignId('assigned_admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('admin_response')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->unsignedInteger('response_minutes')->nullable();
            $table->unsignedInteger('compensation_points')->default(0);
            $table->boolean('customer_satisfied')->nullable();
            $table->text('escalation_reason')->nullable();
            $table->text('owner_decision')->nullable();
            $table->foreignId('owner_decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaints');
    }
};
