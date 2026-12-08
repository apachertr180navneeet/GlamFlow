<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salon_resources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('name');
            $table->string('code', 32)->nullable();
            $table->string('resource_type', 20)->default('chair'); // chair, room
            $table->unsignedSmallInteger('capacity')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('appointments', function (Blueprint $table) {
            if (!Schema::hasColumn('appointments', 'room_id')) {
                $table->foreignId('room_id')->nullable()->after('staff_id')->constrained('salon_resources')->nullOnDelete();
            }
            if (!Schema::hasColumn('appointments', 'chair_id')) {
                $table->foreignId('chair_id')->nullable()->after('room_id')->constrained('salon_resources')->nullOnDelete();
            }
            if (!Schema::hasColumn('appointments', 'booking_source')) {
                $table->string('booking_source', 20)->default('admin')->after('status'); // admin, walk_in, online
            }
            if (!Schema::hasColumn('appointments', 'no_show_reason')) {
                $table->string('no_show_reason')->nullable()->after('notes');
            }
        });

        Schema::create('waiting_lists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->foreignId('preferred_staff_id')->nullable()->constrained('staffs')->nullOnDelete();
            $table->date('preferred_date');
            $table->time('preferred_time')->nullable();
            $table->string('status', 20)->default('waiting'); // waiting, converted, cancelled
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('recurring_appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('staff_id')->nullable()->constrained('staffs')->nullOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->string('frequency', 20)->default('weekly'); // daily, weekly, biweekly, monthly
            $table->unsignedInteger('occurrences')->default(4);
            $table->date('starts_on');
            $table->time('preferred_time');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('appointment_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained('appointments')->cascadeOnDelete();
            $table->string('channel', 20)->default('whatsapp'); // whatsapp, sms, email
            $table->dateTime('scheduled_at');
            $table->dateTime('sent_at')->nullable();
            $table->string('status', 20)->default('pending'); // pending, sent, failed
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_reminders');
        Schema::dropIfExists('recurring_appointments');
        Schema::dropIfExists('waiting_lists');

        Schema::table('appointments', function (Blueprint $table) {
            foreach (['no_show_reason', 'booking_source'] as $col) {
                if (Schema::hasColumn('appointments', $col)) {
                    $table->dropColumn($col);
                }
            }
            if (Schema::hasColumn('appointments', 'chair_id')) {
                $table->dropConstrainedForeignId('chair_id');
            }
            if (Schema::hasColumn('appointments', 'room_id')) {
                $table->dropConstrainedForeignId('room_id');
            }
        });

        Schema::dropIfExists('salon_resources');
    }
};
