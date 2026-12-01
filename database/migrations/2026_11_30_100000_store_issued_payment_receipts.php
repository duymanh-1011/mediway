<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('qr_payments', function (Blueprint $table) {
            $table->string('payment_content')->nullable();
            $table->text('notes')->nullable();
        });

        Schema::create('payment_receipts', function (Blueprint $table) {
            $table->string('source_type', 20);
            $table->unsignedBigInteger('source_id');
            $table->primary(['source_type', 'source_id']);
            $table->foreignId('medical_visit_id')->constrained();
            $table->foreignId('patient_id')->constrained();
            $table->longText('document');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_receipts');
        Schema::table('qr_payments', function (Blueprint $table) {
            $table->dropColumn(['payment_content', 'notes']);
        });
    }
};
