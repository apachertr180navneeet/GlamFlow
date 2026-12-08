<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branch_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('branch_id')->unique()->constrained('branches')->cascadeOnDelete();
            $table->string('branch_code', 32)->nullable();
            $table->string('gstin', 32)->nullable();
            $table->string('state_code', 10)->nullable();
            $table->boolean('tax_inclusive')->default(false);
            $table->decimal('default_tax_rate', 5, 2)->default(18.00);
            $table->boolean('allow_walk_in')->default(true);
            $table->boolean('allow_online_booking')->default(true);
            $table->string('invoice_prefix', 20)->default('INV');
            $table->time('opening_time')->default('09:00:00');
            $table->time('closing_time')->default('21:00:00');
            $table->boolean('is_franchise')->default(false);
            $table->string('franchise_owner_name')->nullable();
            $table->string('franchise_owner_phone', 32)->nullable();
            $table->decimal('royalty_percentage', 5, 2)->default(0.00);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_configs');
    }
};
