<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('brand');
            $table->string('category', 60);
            $table->enum('segment_tag', ['semua', 'wisatawan', 'instansi', 'mahasiswa'])->default('semua');
            $table->string('badge_label', 80)->nullable();
            $table->string('transmission', 60);
            $table->unsignedTinyInteger('seats');
            $table->string('fuel_type', 40)->default('Bensin');
            $table->unsignedSmallInteger('year')->default(2024);
            $table->unsignedSmallInteger('total_units')->default(1);
            $table->unsignedSmallInteger('available_units')->default(1);
            $table->unsignedBigInteger('daily_price');
            $table->unsignedBigInteger('driver_daily_fee')->default(150000);
            $table->unsignedBigInteger('weekly_price');
            $table->unsignedBigInteger('monthly_price');
            $table->unsignedBigInteger('tour_package_price')->default(450000);
            $table->boolean('requires_driver')->default(false);
            $table->string('delivery_note')->nullable();
            $table->text('description');
            $table->json('features')->nullable();
            $table->string('image_path');
            $table->decimal('rating_avg', 3, 2)->default(5.00);
            $table->unsignedInteger('total_bookings')->default(0);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
