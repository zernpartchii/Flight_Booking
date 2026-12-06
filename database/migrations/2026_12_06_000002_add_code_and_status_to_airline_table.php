<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('airline', function (Blueprint $table) {
            $table->string('code', 3)->nullable()->unique()->after('airline_id');
            $table->boolean('is_active')->default(true)->after('seats');
        });
    }

    public function down(): void
    {
        Schema::table('airline', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn(['code', 'is_active']);
        });
    }
};
