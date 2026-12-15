<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->string('id', 191)->primary();
            $table->string('property_id', 191);
            $table->string('guest_name', 255);
            $table->string('booking_code', 100)->nullable();
            $table->string('guest_email', 255)->nullable();
            $table->string('guest_phone', 255)->nullable();
            $table->dateTime('check_in');
            $table->dateTime('check_out');
            $table->decimal('price', 15, 2);
            $table->enum('status', ['PENDING', 'COMPLETED', 'CANCELLED'])->default('PENDING');
            $table->timestamps();

            $table->index(['property_id', 'status', 'check_in', 'check_out'], 'bookings_overlap_idx');
            $table->index(['status', 'check_in'], 'bookings_status_checkin_idx');
            $table->index('booking_code', 'bookings_code_idx');

            $table->foreign('property_id')
                ->references('id')
                ->on('properties')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
