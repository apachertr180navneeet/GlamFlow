<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('legal_name')->nullable();
            $table->string('code', 32)->unique();
            $table->string('business_type')->default('salon_spa'); // hair_salon, beauty_salon, barber_shop, nail_studio, spa_wellness, salon_spa
            $table->string('email')->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('website')->nullable();
            $table->text('address')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('country')->default('India');
            $table->string('pincode', 20)->nullable();
            $table->string('gstin', 32)->nullable();
            $table->string('pan', 20)->nullable();
            $table->string('currency', 10)->default('INR');
            $table->string('currency_symbol', 8)->default('₹');
            $table->string('timezone', 64)->default('Asia/Kolkata');
            $table->string('date_format', 32)->default('d-m-Y');
            $table->string('theme_mode', 16)->default('light');
            $table->string('logo')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
