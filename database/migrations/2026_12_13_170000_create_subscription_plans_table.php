<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('subscription_plans')) {
            Schema::create('subscription_plans', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->text('description')->nullable();
                $table->decimal('price', 10, 2)->default(0);
                $table->string('billing_cycle', 20)->default('monthly');
                $table->unsignedInteger('duration_days')->default(30);
                $table->unsignedInteger('max_branches')->nullable();
                $table->unsignedInteger('max_staff')->nullable();
                $table->json('modules')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        Schema::table('companies', function (Blueprint $table) {
            if (!Schema::hasColumn('companies', 'subscription_plan_id')) {
                $table->unsignedBigInteger('subscription_plan_id')->nullable()->after('enabled_modules');
                $table->foreign('subscription_plan_id')->references('id')->on('subscription_plans')->nullOnDelete();
            }
            if (!Schema::hasColumn('companies', 'subscription_starts_at')) {
                $table->date('subscription_starts_at')->nullable()->after('subscription_plan_id');
            }
            if (!Schema::hasColumn('companies', 'subscription_ends_at')) {
                $table->date('subscription_ends_at')->nullable()->after('subscription_starts_at');
            }
            if (!Schema::hasColumn('companies', 'subscription_status')) {
                $table->string('subscription_status', 24)->default('active')->after('subscription_ends_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            if (Schema::hasColumn('companies', 'subscription_plan_id')) {
                $table->dropForeign(['subscription_plan_id']);
                $table->dropColumn('subscription_plan_id');
            }
            foreach (['subscription_starts_at', 'subscription_ends_at', 'subscription_status'] as $col) {
                if (Schema::hasColumn('companies', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
        Schema::dropIfExists('subscription_plans');
    }
};
