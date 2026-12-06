<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flights', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('airline_id');
            $table->foreign('airline_id')->references('airline_id')->on('airline')->restrictOnDelete();
            $table->string('flight_number', 10)->unique();
            $table->foreignId('origin_airport_id')->constrained('airports')->restrictOnDelete();
            $table->foreignId('destination_airport_id')->constrained('airports')->restrictOnDelete();
            $table->time('departure_time');
            $table->unsignedSmallInteger('duration_minutes');
            $table->unsignedTinyInteger('stops')->default(0);
            $table->string('baggage_allowance')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('flight_fares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flight_id')->constrained()->cascadeOnDelete();
            $table->string('travel_class', 20);
            $table->decimal('price', 10, 2);
            $table->unsignedSmallInteger('seats');
            $table->timestamps();
            $table->unique(['flight_id', 'travel_class']);
        });

        Schema::create('flight_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flight_id')->constrained()->cascadeOnDelete();
            $table->dateTime('departs_at')->index();
            $table->dateTime('arrives_at');
            $table->string('status', 20)->default('scheduled')->index();
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->unique(['flight_id', 'departs_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flight_schedules');
        Schema::dropIfExists('flight_fares');
        Schema::dropIfExists('flights');
    }
};
