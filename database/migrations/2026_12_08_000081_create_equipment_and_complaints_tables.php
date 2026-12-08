<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('equipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('equipment_category_id')->nullable()->constrained('equipment_categories')->nullOnDelete();
            $table->string('name');
            $table->string('asset_code', 64)->unique();
            $table->string('serial_number', 64)->nullable();
            $table->date('purchase_date');
            $table->decimal('purchase_cost', 12, 2);
            $table->decimal('depreciation_rate', 5, 2)->default(15.00); // annual %
            $table->date('warranty_expiry')->nullable();
            $table->foreignId('assigned_staff_id')->nullable()->constrained('staffs')->nullOnDelete();
            $table->string('status', 20)->default('active'); // active, maintenance, disposed
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('equipment_maintenances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipments')->cascadeOnDelete();
            $table->date('maintenance_date');
            $table->decimal('cost', 12, 2)->default(0);
            $table->string('vendor_name')->nullable();
            $table->text('description')->nullable();
            $table->date('next_due_date')->nullable();
            $table->string('status', 20)->default('completed');
            $table->timestamps();
        });

        Schema::create('customer_complaints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
            $table->foreignId('staff_id')->nullable()->constrained('staffs')->nullOnDelete();
            $table->string('complaint_number', 64)->unique();
            $table->string('subject');
            $table->text('description');
            $table->string('severity', 20)->default('medium'); // low, medium, high
            $table->string('status', 20)->default('open'); // open, in_progress, resolved, closed
            $table->text('resolution_notes')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_complaints');
        Schema::dropIfExists('equipment_maintenances');
        Schema::dropIfExists('equipments');
        Schema::dropIfExists('equipment_categories');
    }
};
