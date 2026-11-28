<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personal_health_records', function (Blueprint $table) {
            $table->boolean('patient_entered')->default(false);
            $table->text('patient_notes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('personal_health_records', fn (Blueprint $table) => $table->dropColumn(['patient_entered', 'patient_notes']));
    }
};
