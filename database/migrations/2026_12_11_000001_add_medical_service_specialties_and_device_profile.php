<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medical_services', function (Blueprint $table): void {
            $table->string('device_profile', 60)->nullable()->after('status');
        });

        Schema::create('medical_service_specialties', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('medical_service_id')->constrained()->cascadeOnDelete();
            $table->foreignId('specialty_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->unique(['medical_service_id', 'specialty_id'], 'medical_service_specialties_unique');
            $table->index(['specialty_id', 'medical_service_id'], 'medical_service_specialties_specialty_service_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_service_specialties');

        Schema::table('medical_services', function (Blueprint $table): void {
            $table->dropColumn('device_profile');
        });
    }
};
