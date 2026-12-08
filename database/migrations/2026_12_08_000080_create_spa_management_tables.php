<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spa_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('name');
            $table->string('room_type', 24)->default('single'); // single, couple, steam_sauna, ayurveda
            $table->unsignedSmallInteger('capacity')->default(1);
            $table->string('cleaning_status', 24)->default('clean'); // clean, occupied, cleaning_required
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('spa_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('partner_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('spa_room_id')->constrained('spa_rooms')->cascadeOnDelete();
            $table->foreignId('therapist_id')->constrained('staffs')->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
            $table->string('session_type', 24)->default('massage'); // massage, body_treatment, steam_sauna, couple_spa
            $table->dateTime('start_time');
            $table->dateTime('end_time');
            $table->string('status', 20)->default('scheduled'); // scheduled, in_progress, completed, cancelled
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('customer_consultations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('therapist_id')->nullable()->constrained('staffs')->nullOnDelete();
            $table->foreignId('spa_session_id')->nullable()->constrained('spa_sessions')->nullOnDelete();
            $table->text('health_conditions')->nullable();
            $table->string('skin_type', 40)->nullable();
            $table->string('pressure_preference', 24)->nullable(); // light, medium, firm
            $table->string('oil_preference', 60)->nullable();
            $table->text('therapist_notes')->nullable();
            $table->timestamp('consulted_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_consultations');
        Schema::dropIfExists('spa_sessions');
        Schema::dropIfExists('spa_rooms');
    }
};
