<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('duration_days')->default(365);
            $table->decimal('price', 12, 2);
            $table->decimal('discount_percentage', 5, 2)->default(10.00);
            $table->boolean('is_family_plan')->default(false);
            $table->unsignedSmallInteger('max_family_members')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('membership_plan_id')->constrained('membership_plans')->cascadeOnDelete();
            $table->string('membership_number', 64)->unique();
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('discount_percentage', 5, 2)->default(10.00);
            $table->decimal('amount_paid', 12, 2)->default(0);
            $table->string('status', 20)->default('active'); // active, expired, cancelled
            $table->timestamps();
        });

        Schema::create('family_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('membership_id')->constrained('memberships')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('relation', 40)->nullable();
            $table->timestamps();

            $table->unique(['membership_id', 'customer_id']);
        });

        Schema::create('membership_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('membership_id')->constrained('memberships')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->decimal('discount_applied', 12, 2)->default(0);
            $table->timestamp('used_at');
            $table->timestamps();
        });

        Schema::create('customer_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('package_id')->nullable()->constrained('packages')->nullOnDelete();
            $table->string('package_code', 64)->unique();
            $table->string('package_name');
            $table->string('package_type', 24)->default('service'); // service, combo, prepaid, bridal, hair, skin, spa
            $table->unsignedInteger('total_sessions')->default(0);
            $table->unsignedInteger('used_sessions')->default(0);
            $table->decimal('total_balance', 12, 2)->default(0);
            $table->decimal('remaining_balance', 12, 2)->default(0);
            $table->date('start_date');
            $table->date('expiry_date')->nullable();
            $table->string('status', 20)->default('active'); // active, exhausted, expired, cancelled
            $table->timestamps();
        });

        Schema::create('package_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_package_id')->constrained('customer_packages')->cascadeOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->unsignedInteger('sessions_used')->default(0);
            $table->decimal('amount_used', 12, 2)->default(0);
            $table->timestamp('redeemed_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('package_redemptions');
        Schema::dropIfExists('customer_packages');
        Schema::dropIfExists('membership_usages');
        Schema::dropIfExists('family_memberships');
        Schema::dropIfExists('memberships');
        Schema::dropIfExists('membership_plans');
    }
};
