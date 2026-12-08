<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            if (!Schema::hasColumn('expenses', 'approval_status')) {
                $table->string('approval_status', 20)->default('approved')->after('remarks');
            }
            if (!Schema::hasColumn('expenses', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->after('approval_status')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('expenses', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('approved_by');
            }
            if (!Schema::hasColumn('expenses', 'voucher_id')) {
                $table->foreignId('voucher_id')->nullable()->after('approved_at')->constrained('vouchers')->nullOnDelete();
            }
        });

        Schema::create('recurring_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('category_id')->constrained('expense_categories')->cascadeOnDelete();
            $table->string('title');
            $table->decimal('amount', 12, 2);
            $table->string('frequency', 20)->default('monthly'); // daily, weekly, monthly, yearly
            $table->date('next_due_date');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recurring_expenses');

        Schema::table('expenses', function (Blueprint $table) {
            if (Schema::hasColumn('expenses', 'voucher_id')) {
                $table->dropConstrainedForeignId('voucher_id');
            }
            if (Schema::hasColumn('expenses', 'approved_by')) {
                $table->dropConstrainedForeignId('approved_by');
            }
            foreach (['approved_at', 'approval_status'] as $col) {
                if (Schema::hasColumn('expenses', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
