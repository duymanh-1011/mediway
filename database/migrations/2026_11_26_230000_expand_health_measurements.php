<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personal_health_records', function (Blueprint $table) {
            $table->double('height_cm')->nullable()->change();
            $table->double('bmi')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('personal_health_records', function (Blueprint $table) {
            $table->decimal('height_cm', 5, 2)->nullable()->change();
            $table->decimal('bmi', 5, 2)->nullable()->change();
        });
    }
};
