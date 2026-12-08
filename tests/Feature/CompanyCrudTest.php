<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CompanyCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_full_crud_lifecycle(): void
    {
        $admin = User::create([
            'first_name' => 'Super',
            'last_name' => 'Admin',
            'full_name' => 'Super Admin',
            'slug' => 'super-admin-company-crud',
            'email' => 'company-crud@glamflow.test',
            'phone' => '9998887700',
            'password' => Hash::make('password'),
            'status' => 'active',
            'role' => 'admin',
        ]);

        // 1. Create
        $createRes = $this->actingAs($admin)->post('/admin/companies', [
            'name' => 'Glamora Luxury Salon',
            'code' => 'gls01',
            'business_type' => 'salon_spa',
            'email' => 'hello@glamora.test',
            'phone' => '9876543210',
            'gstin' => '27AABCG1234F1Z5',
            'currency' => 'INR',
            'currency_symbol' => '₹',
            'is_active' => 1,
        ]);
        $createRes->assertRedirect('/admin/erp/companies');

        $company = Company::where('code', 'GLS01')->first();
        $this->assertNotNull($company);

        // 2. Index & Search
        $indexRes = $this->actingAs($admin)->get('/admin/erp/companies?search=GLS01');
        $indexRes->assertStatus(200);
        $indexRes->assertSee('Glamora Luxury Salon');

        // 3. Show
        $showRes = $this->actingAs($admin)->get('/admin/companies/' . $company->id);
        $showRes->assertStatus(200)->assertJsonFragment(['code' => 'GLS01']);

        // 4. Update
        $updateRes = $this->actingAs($admin)->put('/admin/companies/' . $company->id, [
            'name' => 'Glamora Luxury Salon & Spa',
            'code' => 'GLS01',
            'business_type' => 'spa_wellness',
            'is_active' => 1,
        ]);
        $updateRes->assertRedirect('/admin/erp/companies');
        $this->assertSame('Glamora Luxury Salon & Spa', $company->fresh()->name);

        // 5. Toggle Status
        $toggleRes = $this->actingAs($admin)->post('/admin/companies/' . $company->id . '/toggle-status');
        $toggleRes->assertStatus(200)->assertJson(['success' => true, 'is_active' => false]);

        // 6. Delete (Soft Delete)
        $deleteRes = $this->actingAs($admin)->delete('/admin/companies/' . $company->id);
        $deleteRes->assertRedirect('/admin/erp/companies');
        $this->assertSoftDeleted('companies', ['id' => $company->id]);
    }
}
