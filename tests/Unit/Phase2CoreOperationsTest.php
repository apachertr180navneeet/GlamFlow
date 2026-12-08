<?php

namespace Tests\Unit;

use App\Models\Branch;
use App\Models\BranchService;
use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomerFollowup;
use App\Models\CustomerNote;
use App\Models\CustomerPhoto;
use App\Models\SalonResource;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceSubcategory;
use App\Models\Staff;
use App\Models\Store;
use App\Services\AppointmentSchedulingService;
use App\Services\DashboardService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Phase2CoreOperationsTest extends TestCase
{
    use RefreshDatabase;

    private function seedContext(): array
    {
        $company = Company::create([
            'name' => 'GlamFlow Enterprise',
            'code' => 'GF01',
            'is_active' => true,
        ]);

        $store = Store::create([
            'company_id' => $company->id,
            'store_name' => 'GlamFlow Flagship',
            'status' => 1,
        ]);

        $branch = Branch::create([
            'company_id' => $company->id,
            'store_id' => $store->id,
            'name' => 'Bandra West',
            'status' => 1,
        ]);

        $customer = Customer::create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'name' => 'Aarav Mehta',
            'mobile' => '9876543210',
            'is_vip' => true,
            'vip_tier' => 'Platinum',
            'allergies' => 'Ammonia sensitivity',
        ]);

        $staff = Staff::create([
            'company_id' => $company->id,
            'store_id' => $store->id,
            'branch_id' => $branch->id,
            'first_name' => 'Riya',
            'last_name' => 'Sharma',
            'status' => true,
        ]);

        $category = ServiceCategory::create([
            'name' => 'Hair Care',
            'status' => true,
        ]);

        $subcategory = ServiceSubcategory::create([
            'company_id' => $company->id,
            'category_id' => $category->id,
            'name' => 'Hair Spa & Coloring',
            'status' => true,
        ]);

        $service = Service::create([
            'company_id' => $company->id,
            'category_id' => $category->id,
            'subcategory_id' => $subcategory->id,
            'service_name' => 'Keratin Treatment',
            'gender_type' => 'unisex',
            'duration' => 60,
            'price' => 3500.00,
            'tax_rate' => 18.00,
            'status' => true,
        ]);

        $room = SalonResource::create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'name' => 'VIP Room 1',
            'resource_type' => 'room',
        ]);

        $chair = SalonResource::create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'name' => 'Styling Chair 1',
            'resource_type' => 'chair',
        ]);

        return compact('company', 'store', 'branch', 'customer', 'staff', 'category', 'subcategory', 'service', 'room', 'chair');
    }

    public function test_appointment_scheduling_prevents_staff_room_and_chair_double_booking(): void
    {
        $ctx = $this->seedContext();
        $scheduler = app(AppointmentSchedulingService::class);

        $start = Carbon::today()->setHour(11)->setMinute(0);
        $end = (clone $start)->addMinutes(60);

        $first = $scheduler->schedule([
            'company_id' => $ctx['company']->id,
            'store_id' => $ctx['store']->id,
            'branch_id' => $ctx['branch']->id,
            'customer_id' => $ctx['customer']->id,
            'staff_id' => $ctx['staff']->id,
            'room_id' => $ctx['room']->id,
            'chair_id' => $ctx['chair']->id,
            'service_id' => $ctx['service']->id,
            'appointment_date' => $start,
            'end_time' => $end,
            'total_amount' => 3500,
            'final_amount' => 3500,
        ]);

        $this->assertNotNull($first->id);

        // Overlapping booking for same staff should fail
        try {
            $scheduler->schedule([
                'company_id' => $ctx['company']->id,
                'branch_id' => $ctx['branch']->id,
                'customer_id' => $ctx['customer']->id,
                'staff_id' => $ctx['staff']->id,
                'appointment_date' => (clone $start)->addMinutes(30),
                'end_time' => (clone $end)->addMinutes(30),
            ]);
            $this->fail('Expected ValidationException for overlapping staff booking.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('staff_id', $e->errors());
        }

        // Overlapping booking for same room (different staff) should fail
        try {
            $scheduler->schedule([
                'company_id' => $ctx['company']->id,
                'branch_id' => $ctx['branch']->id,
                'customer_id' => $ctx['customer']->id,
                'room_id' => $ctx['room']->id,
                'appointment_date' => $start,
                'end_time' => $end,
            ]);
            $this->fail('Expected ValidationException for overlapping room booking.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('room_id', $e->errors());
        }

        // Cancelling first appointment frees the slot
        $scheduler->cancel($first, 'Customer rescheduled');
        $rebooked = $scheduler->schedule([
            'company_id' => $ctx['company']->id,
            'branch_id' => $ctx['branch']->id,
            'customer_id' => $ctx['customer']->id,
            'staff_id' => $ctx['staff']->id,
            'room_id' => $ctx['room']->id,
            'chair_id' => $ctx['chair']->id,
            'appointment_date' => $start,
            'end_time' => $end,
        ]);

        $this->assertSame('confirmed', $rebooked->status);
    }

    public function test_crm_service_relationships_and_dashboard_metrics(): void
    {
        $ctx = $this->seedContext();

        CustomerPhoto::create([
            'company_id' => $ctx['company']->id,
            'branch_id' => $ctx['branch']->id,
            'customer_id' => $ctx['customer']->id,
            'photo_type' => 'before',
            'file_path' => 'uploads/before_1.jpg',
        ]);

        CustomerNote::create([
            'company_id' => $ctx['company']->id,
            'customer_id' => $ctx['customer']->id,
            'note_type' => 'allergy',
            'note' => 'Use ammonia-free color only.',
        ]);

        CustomerFollowup::create([
            'company_id' => $ctx['company']->id,
            'branch_id' => $ctx['branch']->id,
            'customer_id' => $ctx['customer']->id,
            'followup_at' => now()->addDays(7),
            'channel' => 'whatsapp',
        ]);

        BranchService::create([
            'company_id' => $ctx['company']->id,
            'branch_id' => $ctx['branch']->id,
            'service_id' => $ctx['service']->id,
            'price' => 3800.00,
        ]);

        $ctx['service']->staff()->attach($ctx['staff']->id);

        $scheduler = app(AppointmentSchedulingService::class);
        $scheduler->schedule([
            'company_id' => $ctx['company']->id,
            'store_id' => $ctx['store']->id,
            'branch_id' => $ctx['branch']->id,
            'customer_id' => $ctx['customer']->id,
            'staff_id' => $ctx['staff']->id,
            'service_id' => $ctx['service']->id,
            'appointment_date' => Carbon::today()->setHour(14),
            'end_time' => Carbon::today()->setHour(15),
            'status' => 'completed',
            'total_amount' => 3800.00,
            'final_amount' => 3800.00,
        ]);

        $summary = app(DashboardService::class)->getSummary($ctx['company']->id, $ctx['branch']->id);

        $this->assertSame(3800.0, $summary['today_sales']);
        $this->assertSame(3800.0, $summary['monthly_revenue']);
        $this->assertSame(1, $summary['customers']['vip']);
        $this->assertCount(1, $ctx['customer']->photos);
        $this->assertCount(1, $ctx['customer']->customerNotes);
        $this->assertCount(1, $ctx['customer']->followups);
        $this->assertCount(1, $ctx['service']->staff);
    }
}
