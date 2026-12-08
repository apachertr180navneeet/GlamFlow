<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_subcategories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('category_id')->constrained('service_categories')->cascadeOnDelete();
            $table->string('name');
            $table->boolean('status')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('services', function (Blueprint $table) {
            if (!Schema::hasColumn('services', 'subcategory_id')) {
                $table->foreignId('subcategory_id')->nullable()->after('category_id')->constrained('service_subcategories')->nullOnDelete();
            }
            if (!Schema::hasColumn('services', 'gender_type')) {
                $table->string('gender_type', 16)->default('unisex')->after('service_name'); // unisex, male, female
            }
            if (!Schema::hasColumn('services', 'tax_rate')) {
                $table->decimal('tax_rate', 5, 2)->default(18.00)->after('price');
            }
            if (!Schema::hasColumn('services', 'is_combo')) {
                $table->boolean('is_combo')->default(false)->after('status');
            }
            if (!Schema::hasColumn('services', 'is_addon')) {
                $table->boolean('is_addon')->default(false)->after('is_combo');
            }
        });

        Schema::create('branch_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->decimal('price', 10, 2);
            $table->integer('duration')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['branch_id', 'service_id']);
        });

        Schema::create('staff_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('staffs')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['staff_id', 'service_id']);
        });

        Schema::create('service_combos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('combo_service_id')->constrained('services')->cascadeOnDelete();
            $table->foreignId('child_service_id')->constrained('services')->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->timestamps();

            $table->unique(['combo_service_id', 'child_service_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_combos');
        Schema::dropIfExists('staff_services');
        Schema::dropIfExists('branch_services');

        Schema::table('services', function (Blueprint $table) {
            foreach (['is_addon', 'is_combo', 'tax_rate', 'gender_type'] as $col) {
                if (Schema::hasColumn('services', $col)) {
                    $table->dropColumn($col);
                }
            }
            if (Schema::hasColumn('services', 'subcategory_id')) {
                $table->dropConstrainedForeignId('subcategory_id');
            }
        });

        Schema::dropIfExists('service_subcategories');
    }
};
