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
            $table->string('reference', 12)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('trip_type', 20);
            $table->foreignId('outbound_schedule_id')->constrained('flight_schedules')->restrictOnDelete();
            $table->foreignId('return_schedule_id')->nullable()->constrained('flight_schedules')->restrictOnDelete();
            $table->string('travel_class', 20);
            $table->unsignedTinyInteger('adults');
            $table->unsignedTinyInteger('children')->default(0);
            $table->unsignedTinyInteger('infants')->default(0);
            $table->decimal('outbound_fare', 10, 2);
            $table->decimal('return_fare', 10, 2)->nullable();
            $table->decimal('base_amount', 12, 2);
            $table->decimal('taxes_amount', 12, 2);
            $table->decimal('fees_amount', 12, 2);
            $table->decimal('total_amount', 12, 2);
            $table->string('contact_email');
            $table->string('contact_phone', 30);
            $table->string('status', 20)->default('pending')->index();
            $table->string('payment_status', 20)->default('unpaid')->index();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('passengers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10);
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->date('date_of_birth');
            $table->string('gender', 10)->nullable();
            $table->string('nationality', 60)->nullable();
            $table->timestamps();
        });

        Schema::create('booking_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('field', 20);
            $table->string('from_value', 20)->nullable();
            $table->string('to_value', 20);
            $table->string('note')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('method', 20);
            $table->string('reference', 100);
            $table->decimal('amount', 12, 2);
            $table->string('status', 20)->default('submitted')->index();
            $table->string('notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('booking_status_histories');
        Schema::dropIfExists('passengers');
        Schema::dropIfExists('bookings');
    }
};
