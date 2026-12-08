<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gst_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->cascadeOnDelete();
            $table->string('gstin', 32);
            $table->string('legal_name')->nullable();
            $table->string('state_code', 10);
            $table->boolean('is_composition')->default(false);
            $table->boolean('tax_inclusive')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'branch_id']);
        });

        Schema::create('hsn_sac_masters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->string('code', 20);
            $table->string('type', 10)->default('SAC'); // HSN, SAC
            $table->string('description');
            $table->decimal('gst_rate', 5, 2)->default(18.00);
            $table->decimal('cgst_rate', 5, 2)->default(9.00);
            $table->decimal('sgst_rate', 5, 2)->default(9.00);
            $table->decimal('igst_rate', 5, 2)->default(18.00);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hsn_sac_masters');
        Schema::dropIfExists('gst_configs');
    }
};
