<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('customers', 'store_id')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->unsignedBigInteger('store_id')->nullable()->after('company_id');
                $table->index('store_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('customers', 'store_id')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->dropIndex(['store_id']);
                $table->dropColumn('store_id');
            });
        }
    }
};
