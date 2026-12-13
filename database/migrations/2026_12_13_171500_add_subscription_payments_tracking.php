<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            if (!Schema::hasColumn('companies', 'subscription_payment_status')) {
                $table->string('subscription_payment_status', 20)->default('trial')->after('subscription_status');
            }
            if (!Schema::hasColumn('companies', 'last_payment_amount')) {
                $table->decimal('last_payment_amount', 10, 2)->nullable()->after('subscription_payment_status');
            }
            if (!Schema::hasColumn('companies', 'last_payment_date')) {
                $table->date('last_payment_date')->nullable()->after('last_payment_amount');
            }
        });

        if (!Schema::hasTable('subscription_payments')) {
            Schema::create('subscription_payments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->unsignedBigInteger('subscription_plan_id')->nullable();
                $table->string('action_type', 20)->default('renew'); // trial, start, renew
                $table->decimal('amount', 10, 2)->default(0);
                $table->string('payment_mode', 30)->nullable();
                $table->string('payment_status', 20)->default('pending'); // paid, pending, unpaid, trial
                $table->string('reference_no', 100)->nullable();
                $table->date('period_start')->nullable();
                $table->date('period_end')->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('recorded_by')->nullable();
                $table->timestamps();

                $table->foreign('company_id')->references('id')->on('companies')->cascadeOnDelete();
                $table->foreign('subscription_plan_id')->references('id')->on('subscription_plans')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_payments');
        Schema::table('companies', function (Blueprint $table) {
            foreach (['subscription_payment_status', 'last_payment_amount', 'last_payment_date'] as $col) {
                if (Schema::hasColumn('companies', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
