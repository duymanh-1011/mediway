<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('patient_notification_inbox')) {
            Schema::create('patient_notification_inbox', function (Blueprint $table) {
                $table->id();
                $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
                $table->char('event_key', 60);
                $table->string('category', 60);
                $table->string('title');
                $table->text('description');
                $table->text('target_path');
                $table->dateTime('occurred_at');
                $table->dateTime('read_at')->nullable();
                $table->dateTime('deleted_at')->nullable();
                $table->unique(['patient_id', 'event_key']);
            });
        }
        if (! Schema::hasIndex('patient_notification_inbox', 'inbox_patient_history')) {
            Schema::table('patient_notification_inbox', function (Blueprint $table) {
                $table->index(['patient_id', 'deleted_at', 'occurred_at'], 'inbox_patient_history');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_notification_inbox');
    }
};
