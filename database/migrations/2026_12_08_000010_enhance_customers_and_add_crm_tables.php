<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            if (!Schema::hasColumn('customers', 'branch_id')) {
                $table->foreignId('branch_id')->nullable()->after('company_id')->constrained('branches')->nullOnDelete();
            }
            if (!Schema::hasColumn('customers', 'anniversary_date')) {
                $table->date('anniversary_date')->nullable()->after('dob');
            }
            if (!Schema::hasColumn('customers', 'is_vip')) {
                $table->boolean('is_vip')->default(false)->after('loyalty_points');
            }
            if (!Schema::hasColumn('customers', 'vip_tier')) {
                $table->string('vip_tier', 40)->nullable()->after('is_vip');
            }
            if (!Schema::hasColumn('customers', 'allergies')) {
                $table->text('allergies')->nullable()->after('notes');
            }
            if (!Schema::hasColumn('customers', 'preferences')) {
                $table->text('preferences')->nullable()->after('allergies');
            }
        });

        Schema::create('customer_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
            $table->string('photo_type', 20)->default('before'); // before, after, profile
            $table->string('file_path');
            $table->string('caption')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('customer_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('note_type', 30)->default('general'); // general, allergy, preference, complaint
            $table->text('note');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('customer_followups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('followup_at');
            $table->string('channel', 20)->default('call'); // call, whatsapp, sms, email
            $table->string('status', 20)->default('pending'); // pending, completed, cancelled
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_followups');
        Schema::dropIfExists('customer_notes');
        Schema::dropIfExists('customer_photos');

        Schema::table('customers', function (Blueprint $table) {
            foreach (['preferences', 'allergies', 'vip_tier', 'is_vip', 'anniversary_date'] as $col) {
                if (Schema::hasColumn('customers', $col)) {
                    $table->dropColumn($col);
                }
            }
            if (Schema::hasColumn('customers', 'branch_id')) {
                $table->dropConstrainedForeignId('branch_id');
            }
        });
    }
};
