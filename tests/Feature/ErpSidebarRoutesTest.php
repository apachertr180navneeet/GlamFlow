<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ErpSidebarRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_new_sidebar_erp_module_routes_render_successfully(): void
    {
        $admin = User::create([
            'first_name' => 'Super',
            'last_name' => 'Admin',
            'full_name' => 'Super Admin',
            'slug' => 'super-admin-sidebar',
            'email' => 'sidebar-admin@glamflow.test',
            'phone' => '9998887776',
            'password' => Hash::make('password'),
            'status' => 'active',
            'role' => 'admin',
        ]);

        $paths = [
            '/admin/erp/companies',
            '/admin/erp/pos',
            '/admin/erp/inventory',
            '/admin/erp/purchase',
            '/admin/erp/commissions',
            '/admin/erp/memberships',
            '/admin/erp/coupons',
            '/admin/erp/loyalty-wallet',
            '/admin/erp/gift-cards',
            '/admin/erp/accounts',
            '/admin/erp/gst',
            '/admin/erp/marketing',
            '/admin/erp/online-bookings',
            '/admin/erp/spa',
            '/admin/erp/equipments',
            '/admin/erp/complaints',
        ];

        foreach ($paths as $path) {
            $response = $this->actingAs($admin)->get($path);
            $response->assertStatus(200);
            $response->assertSee('CORE &amp; FRONT DESK', false);
            $response->assertSee('ACCOUNTS &amp; FINANCE', false);
        }
    }
}
