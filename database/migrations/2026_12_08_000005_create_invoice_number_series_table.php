<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_number_series', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->cascadeOnDelete();
            $table->string('document_type', 40)->default('invoice'); // invoice, credit_note, debit_note, purchase_order, receipt
            $table->string('prefix', 24)->default('INV');
            $table->string('financial_year', 16)->default('2026-27');
            $table->unsignedBigInteger('next_number')->default(1);
            $table->unsignedTinyInteger('padding')->default(5);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'branch_id', 'document_type', 'financial_year'], 'inv_series_unique_scope');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_number_series');
    }
};
