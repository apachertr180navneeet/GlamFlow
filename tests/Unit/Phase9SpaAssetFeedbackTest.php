<?php

namespace Tests\Unit;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomerComplaint;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\SpaRoom;
use App\Models\Staff;
use App\Models\Store;
use App\Services\SpaAssetService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Phase9SpaAssetFeedbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_spa_session_booking_room_cleaning_equipment_depreciation_and_complaints(): void
    {
        $company = Company::create(['name' => 'GlamFlow Spa', 'code' => 'GFSPA', 'is_active' => true]);
        $store = Store::create(['company_id' => $company->id, 'store_name' => 'Spa Store', 'status' => 1]);
        $branch = Branch::create(['company_id' => $company->id, 'store_id' => $store->id, 'name' => 'Wellness Wing', 'status' => 1]);

        $customer = Customer::create(['company_id' => $company->id, 'branch_id' => $branch->id, 'name' => 'Tara Dutt', 'mobile' => '9811199900']);
        $therapist = Staff::create(['company_id' => $company->id, 'store_id' => $store->id, 'branch_id' => $branch->id, 'first_name' => 'Maya', 'status' => true]);
        $room = SpaRoom::create(['company_id' => $company->id, 'branch_id' => $branch->id, 'name' => 'Ayurveda Suite', 'room_type' => 'couple', 'capacity' => 2]);

        $spaService = app(SpaAssetService::class);
        $start = Carbon::today()->setHour(16);
        $end = (clone $start)->addMinutes(60);

        $session = $spaService->bookSpaSession([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'spa_room_id' => $room->id,
            'therapist_id' => $therapist->id,
            'session_type' => 'couple_spa',
            'start_time' => $start,
            'end_time' => $end,
        ]);

        // Double booking same spa room must fail
        try {
            $spaService->bookSpaSession([
                'company_id' => $company->id,
                'branch_id' => $branch->id,
                'customer_id' => $customer->id,
                'spa_room_id' => $room->id,
                'therapist_id' => $therapist->id,
                'start_time' => $start,
                'end_time' => $end,
            ]);
            $this->fail('Expected ValidationException for spa room double booking.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('spa_room_id', $e->errors());
        }

        // Completing session marks room cleaning_required
        $spaService->completeSpaSession($session);
        $this->assertSame('cleaning_required', $room->fresh()->cleaning_status);

        // Equipment depreciation
        $eqCat = EquipmentCategory::create(['company_id' => $company->id, 'name' => 'Spa Machines']);
        $eq = Equipment::create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'equipment_category_id' => $eqCat->id,
            'name' => 'HydraFacial Pro',
            'asset_code' => 'AST-001',
            'purchase_date' => now()->subDays(365)->toDateString(),
            'purchase_cost' => 100000,
            'depreciation_rate' => 20,
        ]);
        $bookValue = $spaService->calculateStraightLineBookValue($eq, now());
        $this->assertSame(80000.0, $bookValue);

        // Complaint resolution
        $complaint = CustomerComplaint::create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'complaint_number' => 'CMP-001',
            'subject' => 'Room temperature too cold',
            'description' => 'AC was too high during massage.',
            'severity' => 'low',
        ]);
        $resolved = $spaService->resolveComplaint($complaint, 'Adjusted thermostat & offered 15% voucher.');
        $this->assertSame('resolved', $resolved->status);
    }
}
