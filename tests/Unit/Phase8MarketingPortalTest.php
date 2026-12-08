<?php

namespace Tests\Unit;

use App\Models\Branch;
use App\Models\Campaign;
use App\Models\CampaignTemplate;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Staff;
use App\Models\Store;
use App\Services\MarketingNotificationService;
use App\Services\OnlineBookingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Phase8MarketingPortalTest extends TestCase
{
    use RefreshDatabase;

    private function seedMarketingContext(): array
    {
        $company = Company::create(['name' => 'GlamFlow Digital', 'code' => 'GFDIG', 'is_active' => true]);
        $store = Store::create(['company_id' => $company->id, 'store_name' => 'Digital Store', 'status' => 1]);
        $branch = Branch::create(['company_id' => $company->id, 'store_id' => $store->id, 'name' => 'South Ex', 'status' => 1]);

        $birthdayCustomer = Customer::create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'name' => 'Diya Sen',
            'mobile' => '9811100011',
            'dob' => now()->subYears(25)->toDateString(),
        ]);

        $otherCustomer = Customer::create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'name' => 'Kabir Bedi',
            'mobile' => '9811100012',
            'dob' => now()->subDays(10)->toDateString(),
        ]);

        $staff = Staff::create([
            'company_id' => $company->id,
            'store_id' => $store->id,
            'branch_id' => $branch->id,
            'first_name' => 'Zoya',
            'last_name' => 'Khan',
            'status' => true,
        ]);

        $cat = ServiceCategory::create(['name' => 'Facial', 'status' => true]);
        $service = Service::create([
            'company_id' => $company->id,
            'category_id' => $cat->id,
            'service_name' => 'Hydra Facial',
            'duration' => 60,
            'price' => 3000,
            'status' => true,
        ]);

        return compact('company', 'branch', 'birthdayCustomer', 'otherCustomer', 'staff', 'service');
    }

    public function test_birthday_campaign_segments_and_renders_messages(): void
    {
        $ctx = $this->seedMarketingContext();

        $template = CampaignTemplate::create([
            'company_id' => $ctx['company']->id,
            'name' => 'Birthday Wish',
            'channel' => 'whatsapp',
            'body' => 'Happy Birthday {{customer_name}}! Enjoy 20% off today.',
        ]);

        $campaign = Campaign::create([
            'company_id' => $ctx['company']->id,
            'branch_id' => $ctx['branch']->id,
            'campaign_template_id' => $template->id,
            'name' => 'Daily Birthday Blast',
            'campaign_type' => 'birthday',
            'channel' => 'whatsapp',
        ]);

        $sent = app(MarketingNotificationService::class)->dispatchCampaign($campaign);

        $this->assertSame('sent', $sent->status);
        $this->assertSame(1, $sent->sent_count);
        $this->assertSame('Happy Birthday Diya Sen! Enjoy 20% off today.', $sent->logs->first()->rendered_message);
    }

    public function test_online_booking_portal_creates_appointment_and_blocks_double_booking(): void
    {
        $ctx = $this->seedMarketingContext();
        $portal = app(OnlineBookingService::class);

        $slot = Carbon::tomorrow()->setHour(15)->setMinute(0);

        $booking = $portal->bookOnline([
            'company_id' => $ctx['company']->id,
            'branch_id' => $ctx['branch']->id,
            'service_id' => $ctx['service']->id,
            'staff_id' => $ctx['staff']->id,
            'customer_name' => 'Nisha Roy',
            'customer_mobile' => '9899988877',
            'requested_slot' => $slot->toDateTimeString(),
            'advance_amount' => 500,
            'payment_gateway' => 'razorpay',
            'gateway_reference' => 'pay_123456',
        ]);

        $this->assertSame('confirmed', $booking->status);
        $this->assertSame('online', $booking->appointment->booking_source);
        $this->assertSame('paid', $booking->payment_status);

        // Same staff & slot online booking must be rejected
        $this->expectException(ValidationException::class);
        $portal->bookOnline([
            'company_id' => $ctx['company']->id,
            'branch_id' => $ctx['branch']->id,
            'service_id' => $ctx['service']->id,
            'staff_id' => $ctx['staff']->id,
            'customer_name' => 'Another Client',
            'customer_mobile' => '9899988800',
            'requested_slot' => $slot->toDateTimeString(),
        ]);
    }
}
