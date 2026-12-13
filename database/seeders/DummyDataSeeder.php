<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DummyDataSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();
        $today = Carbon::today();

        // Check if already seeded with dummy data to prevent duplicates on re-run
        if (DB::table('customers')->count() >= 10 && DB::table('invoices')->count() >= 10) {
            $this->command?->info('DummyDataSeeder: database already contains dummy data. Skipping.');
            return;
        }

        // Disable query log to keep memory low
        DB::connection()->disableQueryLog();

        // ---------------------------------------------------------------------
        // 1. COMPANY, STORES, BRANCHES, CONFIGS, NUMBER SERIES, GST, FY
        // ---------------------------------------------------------------------
        $company = DB::table('companies')->whereNull('deleted_at')->first();
        if (!$company) {
            $companyId = DB::table('companies')->insertGetId([
                'name' => 'Glamora Luxury Salon & Spa',
                'legal_name' => 'Glamora Hospitality Pvt. Ltd.',
                'code' => 'GLAMORA',
                'business_type' => 'salon_spa',
                'email' => 'info@glamorasalon.in',
                'phone' => '9829012345',
                'website' => 'https://glamorasalon.in',
                'address' => 'Plot No. 16, Hanuman Nagar, Ratanada',
                'city' => 'Jodhpur',
                'state' => 'Rajasthan',
                'country' => 'India',
                'pincode' => '342001',
                'gstin' => '08AABCG1234F1Z5',
                'pan' => 'AABCG1234F',
                'currency' => 'INR',
                'currency_symbol' => '₹',
                'timezone' => 'Asia/Kolkata',
                'date_format' => 'd-m-Y',
                'theme_mode' => 'light',
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            $companyId = $company->id;
            DB::table('companies')->where('id', $companyId)->update([
                'gstin' => $company->gstin ?: '08AABCG1234F1Z5',
                'pan' => $company->pan ?: 'AABCG1234F',
                'website' => $company->website ?: 'https://glamorasalon.in',
                'updated_at' => $now,
            ]);
        }

        // Reuse existing store id=1 if present, link to company
        $existingStore = DB::table('stores')->whereNull('deleted_at')->first();
        if ($existingStore) {
            $storeIds = [$existingStore->id];
            DB::table('stores')->where('id', $existingStore->id)->update(['company_id' => $companyId]);
        } else {
            $storeIds = [DB::table('stores')->insertGetId([
                'company_id' => $companyId,
                'store_name' => 'Glamora Main',
                'phone' => '9829011111',
                'email' => 'main@glamorasalon.in',
                'address' => 'Ratanada Road, Jodhpur',
                'status' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ])];
        }
        $storeIds[] = DB::table('stores')->insertGetId([
            'company_id' => $companyId,
            'store_name' => 'Glamora Luxe',
            'phone' => '9829022222',
            'email' => 'luxe@glamorasalon.in',
            'address' => 'Sardarpura B Road, Jodhpur',
            'status' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Reuse existing branch id=1 if present, add 2 more branches
        $existingBranch = DB::table('branches')->whereNull('deleted_at')->first();
        if ($existingBranch) {
            $branchIds = [$existingBranch->id];
            DB::table('branches')->where('id', $existingBranch->id)->update(['company_id' => $companyId]);
        } else {
            $branchIds = [DB::table('branches')->insertGetId([
                'company_id' => $companyId,
                'store_id' => $storeIds[0],
                'name' => 'Mandore Branch',
                'phone' => '9829033331',
                'email' => 'mandore@glamorasalon.in',
                'address' => 'Main Mandore Road, Jodhpur',
                'status' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ])];
        }
        $branchIds[] = DB::table('branches')->insertGetId([
            'company_id' => $companyId,
            'store_id' => $storeIds[0],
            'name' => 'Ratanada Flagship',
            'phone' => '9829033332',
            'email' => 'ratanada@glamorasalon.in',
            'address' => 'Plot 42, High Court Colony, Ratanada, Jodhpur',
            'status' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $branchIds[] = DB::table('branches')->insertGetId([
            'company_id' => $companyId,
            'store_id' => $storeIds[1],
            'name' => 'Sardarpura Studio',
            'phone' => '9829033333',
            'email' => 'sardarpura@glamorasalon.in',
            'address' => '11th C Road, Sardarpura, Jodhpur',
            'status' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Admin user
        $adminUser = DB::table('users')->whereNull('deleted_at')->first();
        $adminUserId = $adminUser ? $adminUser->id : 1;
        if ($adminUser && !$adminUser->company_id) {
            DB::table('users')->where('id', $adminUserId)->update([
                'company_id' => $companyId,
                'store_id' => $storeIds[0],
                'branch_id' => $branchIds[0],
            ]);
        }

        // Branch Configs, GST Configs, Invoice Number Series
        $branchCodes = ['MND', 'RTN', 'SDP'];
        foreach ($branchIds as $i => $bid) {
            DB::table('branch_configs')->insert([
                'company_id' => $companyId,
                'branch_id' => $bid,
                'branch_code' => $branchCodes[$i] ?? ('BR' . $bid),
                'gstin' => '08AABCG1234F1Z' . ($i + 5),
                'state_code' => '08',
                'tax_inclusive' => 0,
                'default_tax_rate' => 18.00,
                'allow_walk_in' => 1,
                'allow_online_booking' => 1,
                'invoice_prefix' => 'GF-' . ($branchCodes[$i] ?? 'BR'),
                'opening_time' => '09:30:00',
                'closing_time' => '21:00:00',
                'is_franchise' => $i === 2 ? 1 : 0,
                'franchise_owner_name' => $i === 2 ? 'Vikram Singh Rathore' : null,
                'franchise_owner_phone' => $i === 2 ? '9829098765' : null,
                'royalty_percentage' => $i === 2 ? 8.00 : 0.00,
                'created_by' => $adminUserId,
                'updated_by' => $adminUserId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('gst_configs')->insert([
                'company_id' => $companyId,
                'branch_id' => $bid,
                'gstin' => '08AABCG1234F1Z' . ($i + 5),
                'legal_name' => 'Glamora Hospitality Pvt. Ltd.',
                'state_code' => '08',
                'is_composition' => 0,
                'tax_inclusive' => 0,
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach (['invoice' => 'INV', 'credit_note' => 'CN', 'purchase_order' => 'PO', 'grn' => 'GRN', 'voucher' => 'VCH'] as $docType => $prefix) {
                DB::table('invoice_number_series')->insert([
                    'company_id' => $companyId,
                    'branch_id' => $bid,
                    'document_type' => $docType,
                    'prefix' => $prefix . '-' . ($branchCodes[$i] ?? 'BR') . '-',
                    'financial_year' => '2026-27',
                    'next_number' => 1,
                    'padding' => 4,
                    'is_active' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // HSN / SAC Masters
        $hsnRows = [
            ['code' => '999721', 'type' => 'SAC', 'description' => 'Hairdressing and other beauty treatment services', 'gst' => 18],
            ['code' => '999722', 'type' => 'SAC', 'description' => 'Cosmetic treatment, manicuring and pedicuring services', 'gst' => 18],
            ['code' => '999723', 'type' => 'SAC', 'description' => 'Physical well-being services including spa & massage', 'gst' => 18],
            ['code' => '3305', 'type' => 'HSN', 'description' => 'Preparations for use on the hair (shampoo, serum, mask)', 'gst' => 18],
            ['code' => '3304', 'type' => 'HSN', 'description' => 'Beauty or make-up preparations and skin-care', 'gst' => 18],
            ['code' => '3307', 'type' => 'HSN', 'description' => 'Personal deodorants, bath preparations & room scents', 'gst' => 12],
        ];
        foreach ($hsnRows as $h) {
            DB::table('hsn_sac_masters')->insert([
                'company_id' => $companyId,
                'code' => $h['code'],
                'type' => $h['type'],
                'description' => $h['description'],
                'gst_rate' => $h['gst'],
                'cgst_rate' => $h['gst'] / 2,
                'sgst_rate' => $h['gst'] / 2,
                'igst_rate' => $h['gst'],
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Financial Year
        $fyId = DB::table('financial_years')->insertGetId([
            'company_id' => $companyId,
            'name' => '2026-27',
            'start_date' => '2026-04-01',
            'end_date' => '2027-03-31',
            'is_closed' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // ---------------------------------------------------------------------
        // 2. HR MASTERS: DEPARTMENTS, DESIGNATIONS, SHIFTS, HOLIDAYS
        // ---------------------------------------------------------------------
        $deptNames = ['Hair Studio', 'Skin & Aesthetics', 'Spa & Wellness', 'Nail Bar', 'Front Desk & Operations', 'Management'];
        $deptIds = [];
        foreach ($deptNames as $dn) {
            $deptIds[$dn] = DB::table('departments')->insertGetId([
                'company_id' => $companyId,
                'name' => $dn,
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $desigData = [
            ['Hair Studio', 'Senior Hair Stylist'],
            ['Hair Studio', 'Junior Stylist'],
            ['Hair Studio', 'Color Specialist'],
            ['Skin & Aesthetics', 'Aesthetician'],
            ['Skin & Aesthetics', 'Makeup Artist'],
            ['Spa & Wellness', 'Spa Therapist'],
            ['Nail Bar', 'Nail Technician'],
            ['Front Desk & Operations', 'Receptionist'],
            ['Management', 'Branch Manager'],
        ];
        $desigIds = [];
        foreach ($desigData as [$dept, $title]) {
            $desigIds[$title] = DB::table('designations')->insertGetId([
                'company_id' => $companyId,
                'department_id' => $deptIds[$dept],
                'name' => $title,
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $shiftIds = [];
        foreach ($branchIds as $bid) {
            $shiftIds[$bid] = [
                DB::table('shifts')->insertGetId([
                    'company_id' => $companyId,
                    'branch_id' => $bid,
                    'name' => 'Morning Shift',
                    'start_time' => '09:30:00',
                    'end_time' => '18:00:00',
                    'is_active' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]),
                DB::table('shifts')->insertGetId([
                    'company_id' => $companyId,
                    'branch_id' => $bid,
                    'name' => 'Evening Shift',
                    'start_time' => '12:30:00',
                    'end_time' => '21:00:00',
                    'is_active' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]),
            ];
        }

        $holidays = [
            ['Republic Day', '2026-01-26'],
            ['Holi', '2026-03-04'],
            ['Independence Day', '2026-08-15'],
            ['Gandhi Jayanti', '2026-10-02'],
            ['Diwali', '2026-11-08'],
            ['Christmas', '2026-12-25'],
        ];
        foreach ($holidays as [$hName, $hDate]) {
            DB::table('holidays')->insert([
                'name' => $hName,
                'date' => $hDate,
                'status' => 1,
                'store_id' => $storeIds[0],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // ---------------------------------------------------------------------
        // 3. USERS, USER_BRANCHES, LOGIN HISTORIES, STAFFS
        // ---------------------------------------------------------------------
        $staffProfiles = [
            ['Rohan', 'Sharma', 'Hair Studio', 'Senior Hair Stylist', 35000, 0, 'male'],
            ['Priya', 'Verma', 'Skin & Aesthetics', 'Makeup Artist', 32000, 0, 'female'],
            ['Ananya', 'Joshi', 'Spa & Wellness', 'Spa Therapist', 28000, 0, 'female'],
            ['Kavita', 'Rathore', 'Management', 'Branch Manager', 45000, 0, 'female'],
            ['Arjun', 'Mehta', 'Hair Studio', 'Color Specialist', 34000, 1, 'male'],
            ['Neha', 'Kulkarni', 'Nail Bar', 'Nail Technician', 24000, 1, 'female'],
            ['Simran', 'Kaur', 'Skin & Aesthetics', 'Aesthetician', 29000, 1, 'female'],
            ['Dev', 'Chauhan', 'Management', 'Branch Manager', 46000, 1, 'male'],
            ['Ritika', 'Agarwal', 'Hair Studio', 'Senior Hair Stylist', 36000, 2, 'female'],
            ['Karan', 'Solanki', 'Spa & Wellness', 'Spa Therapist', 27000, 2, 'male'],
            ['Meera', 'Nair', 'Front Desk & Operations', 'Receptionist', 20000, 2, 'female'],
            ['Aakash', 'Parihar', 'Hair Studio', 'Junior Stylist', 21000, 2, 'male'],
        ];

        $userIds = [$adminUserId];
        $staffIds = [];
        $staffBranchMap = [];
        $managerRole = DB::table('roles')->where('name', 'Manager')->value('id');
        $staffRole = DB::table('roles')->where('name', 'Staff')->value('id');
        if (!$staffRole) {
            $staffRole = DB::table('roles')->insertGetId([
                'name' => 'Staff',
                'guard_name' => 'web',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach ($branchIds as $bid) {
            DB::table('user_branches')->insert([
                'user_id' => $adminUserId,
                'branch_id' => $bid,
                'is_default' => $bid === $branchIds[0] ? 1 : 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach ($staffProfiles as $idx => [$fn, $ln, $dept, $desig, $salary, $bIdx, $gender]) {
            $bid = $branchIds[$bIdx];
            $sid = $bIdx === 2 ? $storeIds[1] : $storeIds[0];
            $email = strtolower($fn . '.' . $ln . '@glamorasalon.in');
            $phone = '98291' . str_pad((string) (10001 + $idx), 5, '0', STR_PAD_LEFT);
            $uid = DB::table('users')->insertGetId([
                'company_id' => $companyId,
                'store_id' => $sid,
                'branch_id' => $bid,
                'first_name' => $fn,
                'last_name' => $ln,
                'full_name' => "$fn $ln",
                'slug' => Str::slug("$fn $ln $idx"),
                'email' => $email,
                'phone' => $phone,
                'password' => Hash::make('password'),
                'role' => $desig === 'Branch Manager' ? 'admin' : 'user',
                'address' => 'Shastri Nagar, Jodhpur',
                'city' => 'Jodhpur',
                'state' => 'Rajasthan',
                'country' => 'India',
                'country_code' => 91,
                'zipcode' => '342003',
                'timezone' => 'Asia/Kolkata',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $userIds[] = $uid;

            if ($desig === 'Branch Manager' && $managerRole) {
                DB::table('model_has_roles')->insertOrIgnore([
                    'role_id' => $managerRole,
                    'model_type' => 'App\\Models\\User',
                    'model_id' => $uid,
                ]);
            } elseif ($staffRole) {
                DB::table('model_has_roles')->insertOrIgnore([
                    'role_id' => $staffRole,
                    'model_type' => 'App\\Models\\User',
                    'model_id' => $uid,
                ]);
            }

            DB::table('user_branches')->insert([
                'user_id' => $uid,
                'branch_id' => $bid,
                'is_default' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $shiftId = $shiftIds[$bid][$idx % 2];
            $staffId = DB::table('staffs')->insertGetId([
                'company_id' => $companyId,
                'store_id' => $sid,
                'branch_id' => $bid,
                'department_id' => $deptIds[$dept],
                'designation_id' => $desigIds[$desig],
                'shift_id' => $shiftId,
                'user_id' => $uid,
                'first_name' => $fn,
                'last_name' => $ln,
                'email' => $email,
                'phone' => $phone,
                'address' => 'Jodhpur, Rajasthan',
                'position' => $desig,
                'salary' => $salary,
                'joining_date' => $today->copy()->subMonths(rand(4, 30))->toDateString(),
                'status' => 1,
                'shift_time' => $idx % 2 === 0 ? '09:30 AM - 06:00 PM' : '12:30 PM - 09:00 PM',
                'working_hours' => '8.5',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $staffIds[] = $staffId;
            $staffBranchMap[$staffId] = $bid;

            DB::table('login_histories')->insert([
                'user_id' => $uid,
                'company_id' => $companyId,
                'branch_id' => $bid,
                'email' => $email,
                'ip_address' => '192.168.1.' . (10 + $idx),
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0',
                'device_type' => $idx % 3 === 0 ? 'mobile' : 'desktop',
                'status' => 'success',
                'logged_in_at' => $now->copy()->subHours(rand(1, 72)),
                'logged_out_at' => $now->copy()->subHours(rand(0, 1)),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // ---------------------------------------------------------------------
        // 4. HR OPERATIONS: ROSTERS, ATTENDANCE, LEAVES, ADVANCES, PAYROLL, TARGETS, EVALS
        // ---------------------------------------------------------------------
        $currentMonth = $today->format('Y-m');
        foreach ($staffIds as $sIdx => $sid) {
            $bid = $staffBranchMap[$sid];
            $shiftId = $shiftIds[$bid][$sIdx % 2];
            $weeklyOffDay = $sIdx % 7;

            // Roster & Attendance for last 14 days
            for ($d = 13; $d >= 0; $d--) {
                $date = $today->copy()->subDays($d);
                $isOff = $date->dayOfWeek === $weeklyOffDay;

                DB::table('staff_rosters')->insert([
                    'company_id' => $companyId,
                    'branch_id' => $bid,
                    'staff_id' => $sid,
                    'shift_id' => $shiftId,
                    'roster_date' => $date->toDateString(),
                    'is_weekly_off' => $isOff ? 1 : 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                if (!$isOff) {
                    $roll = rand(1, 100);
                    $status = $roll <= 82 ? 'present' : ($roll <= 90 ? 'late' : ($roll <= 95 ? 'half_day' : 'absent'));
                    DB::table('attendances')->insert([
                        'staff_id' => $sid,
                        'date' => $date->toDateString(),
                        'check_in' => $status === 'absent' ? null : ($status === 'late' ? '10:15:00' : '09:28:00'),
                        'check_out' => $status === 'absent' ? null : ($status === 'half_day' ? '14:00:00' : '18:05:00'),
                        'status' => $status,
                        'remarks' => $status === 'late' ? 'Traffic delay' : ($status === 'absent' ? 'Unplanned leave' : null),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            // Targets
            DB::table('staff_targets')->insert([
                'company_id' => $companyId,
                'branch_id' => $bid,
                'staff_id' => $sid,
                'target_month' => $currentMonth,
                'service_target' => rand(60, 150) * 1000,
                'product_target' => rand(10, 35) * 1000,
                'incentive_percentage' => rand(5, 10),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            // Payroll (last month paid, current month pending)
            $basic = $staffProfiles[$sIdx][4];
            $adv = $sIdx % 4 === 0 ? 5000 : 0;
            $ded = $sIdx % 3 === 0 ? 1200 : 0;
            $lastMonth = $today->copy()->subMonth();
            DB::table('payrolls')->insert([
                'staff_id' => $sid,
                'month' => $lastMonth->format('F'),
                'year' => $lastMonth->format('Y'),
                'basic_salary' => $basic,
                'deductions' => $ded,
                'advance_amount' => $adv,
                'net_amount' => $basic - $ded - $adv,
                'payment_date' => $lastMonth->copy()->endOfMonth()->toDateString(),
                'status' => 'paid',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('payrolls')->insert([
                'staff_id' => $sid,
                'month' => $today->format('F'),
                'year' => $today->format('Y'),
                'basic_salary' => $basic,
                'deductions' => 0,
                'advance_amount' => 0,
                'net_amount' => $basic,
                'payment_date' => null,
                'status' => 'pending',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($sIdx < 6) {
                DB::table('staff_evaluations')->insert([
                    'company_id' => $companyId,
                    'staff_id' => $sid,
                    'evaluation_date' => $today->copy()->subDays(rand(5, 30))->toDateString(),
                    'rating' => rand(4, 5),
                    'remarks' => 'Consistent client satisfaction, punctual and great teamwork.',
                    'evaluated_by' => $adminUserId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Leave Requests & Employee Advances
        foreach ([0, 2, 5, 8] as $i => $sIdx) {
            DB::table('leave_requests')->insert([
                'staff_id' => $staffIds[$sIdx],
                'start_date' => $today->copy()->addDays(2 + $i * 3)->toDateString(),
                'end_date' => $today->copy()->addDays(3 + $i * 3)->toDateString(),
                'reason' => ['Family wedding', 'Medical checkup', 'Personal work', 'Out of town'][$i],
                'status' => ['pending', 'approved', 'approved', 'rejected'][$i],
                'admin_remarks' => $i === 3 ? 'High booking volume on requested dates' : 'Noted',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('employee_advances')->insert([
                'store_id' => $storeIds[0],
                'staff_id' => $staffIds[$sIdx],
                'amount' => ($i + 1) * 2500,
                'advance_date' => $today->copy()->subDays(10 + $i * 4)->toDateString(),
                'deduction_month' => (int) $today->format('m'),
                'deduction_year' => (int) $today->format('Y'),
                'reason' => 'Personal emergency',
                'status' => $i < 2 ? 'pending' : 'deducted',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // ---------------------------------------------------------------------
        // 5. DURATIONS, SERVICE CATEGORIES, SUBCATEGORIES, SERVICES, COMBOS, RESOURCES
        // ---------------------------------------------------------------------
        $durationIds = [];
        foreach ([['1 Month', 30], ['3 Months', 90], ['6 Months', 180], ['12 Months', 365]] as [$dName, $days]) {
            $durationIds[] = DB::table('durations')->insertGetId([
                'name' => $dName,
                'days' => $days,
                'status' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $serviceTree = [
            'Hair Care & Styling' => [
                'Haircuts' => [
                    ['Classic Haircut (Men)', 'male', 30, 450],
                    ['Advanced Layer Cut (Women)', 'female', 45, 950],
                    ['Kids Haircut', 'unisex', 25, 350],
                ],
                'Hair Color' => [
                    ['Global Hair Color', 'unisex', 90, 3200],
                    ['Balayage Highlights', 'female', 150, 5500],
                    ['Root Touch Up', 'unisex', 60, 1400],
                ],
                'Treatments' => [
                    ['Keratin Smoothening', 'unisex', 180, 6500],
                    ['Loreal Hair Spa', 'unisex', 60, 1600],
                ],
            ],
            'Skin & Facials' => [
                'Facials' => [
                    ['Hydra Glow Facial', 'unisex', 75, 2800],
                    ['O3+ Bridal Facial', 'female', 90, 3800],
                    ['De-Tan Cleanup', 'unisex', 45, 900],
                ],
                'Waxing & Threading' => [
                    ['Full Arms & Legs Wax (Rica)', 'female', 60, 1500],
                    ['Eyebrow & Upper Lip Threading', 'female', 15, 180],
                ],
            ],
            'Spa & Massage' => [
                'Body Massage' => [
                    ['Swedish Aroma Massage', 'unisex', 60, 2600],
                    ['Deep Tissue Therapy', 'unisex', 90, 3600],
                    ['Hot Stone Couple Massage', 'unisex', 90, 6800],
                ],
                'Body Rituals' => [
                    ['Moroccan Hammam Ritual', 'unisex', 90, 4200],
                ],
            ],
            'Nail Care' => [
                'Manicure & Pedicure' => [
                    ['Classic Spa Manicure', 'unisex', 40, 750],
                    ['Luxury Gel Pedicure', 'unisex', 60, 1300],
                    ['Nail Extensions (Acrylic)', 'female', 90, 2500],
                ],
            ],
            'Bridal & Makeup' => [
                'Makeup' => [
                    ['HD Party Makeup', 'female', 90, 4500],
                    ['Royal Airbrush Bridal Makeup', 'female', 180, 18000],
                ],
            ],
        ];

        $serviceCatIds = [];
        $serviceIds = [];
        $servicePriceMap = [];
        $serviceDurMap = [];
        foreach ($serviceTree as $catName => $subs) {
            $catId = DB::table('service_categories')->insertGetId([
                'name' => $catName,
                'description' => "$catName services at Glamora",
                'status' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $serviceCatIds[$catName] = $catId;

            foreach ($subs as $subName => $items) {
                $subId = DB::table('service_subcategories')->insertGetId([
                    'company_id' => $companyId,
                    'category_id' => $catId,
                    'name' => $subName,
                    'status' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                foreach ($items as [$sName, $gType, $dur, $price]) {
                    $srvId = DB::table('services')->insertGetId([
                        'company_id' => $companyId,
                        'category_id' => $catId,
                        'subcategory_id' => $subId,
                        'service_name' => $sName,
                        'gender_type' => $gType,
                        'description' => "Professional $sName session using premium products.",
                        'duration' => $dur,
                        'price' => $price,
                        'tax_rate' => 18.00,
                        'status' => 1,
                        'is_combo' => 0,
                        'is_addon' => str_contains($sName, 'Threading') ? 1 : 0,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                    $serviceIds[] = $srvId;
                    $servicePriceMap[$srvId] = $price;
                    $serviceDurMap[$srvId] = $dur;
                }
            }
        }

        // Combo service
        $comboId = DB::table('services')->insertGetId([
            'company_id' => $companyId,
            'category_id' => $serviceCatIds['Hair Care & Styling'],
            'service_name' => 'Grooming Combo (Haircut + Spa + Cleanup)',
            'gender_type' => 'unisex',
            'description' => 'Best-selling complete grooming package.',
            'duration' => 135,
            'price' => 2499,
            'tax_rate' => 18.00,
            'status' => 1,
            'is_combo' => 1,
            'is_addon' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        foreach ([$serviceIds[0], $serviceIds[7], $serviceIds[10]] as $childSrvId) {
            DB::table('service_combos')->insert([
                'combo_service_id' => $comboId,
                'child_service_id' => $childSrvId,
                'quantity' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
        $serviceIds[] = $comboId;
        $servicePriceMap[$comboId] = 2499;
        $serviceDurMap[$comboId] = 135;

        // Branch services & staff services
        foreach ($branchIds as $bi => $bid) {
            foreach ($serviceIds as $srvId) {
                DB::table('branch_services')->insert([
                    'company_id' => $companyId,
                    'branch_id' => $bid,
                    'service_id' => $srvId,
                    'price' => $servicePriceMap[$srvId] + ($bi === 2 ? 100 : 0),
                    'duration' => $serviceDurMap[$srvId],
                    'is_active' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
        foreach ($staffIds as $sid) {
            $pick = collect($serviceIds)->random(min(6, count($serviceIds)));
            foreach ($pick as $srvId) {
                DB::table('staff_services')->insertOrIgnore([
                    'staff_id' => $sid,
                    'service_id' => $srvId,
                ]);
            }
        }

        // Salon Resources & Spa Rooms
        $resourceIds = [];
        $spaRoomIds = [];
        foreach ($branchIds as $bi => $bid) {
            foreach (['Chair 1', 'Chair 2', 'Chair 3', 'Wash Station 1', 'Bridal Room'] as $ri => $rName) {
                $resourceIds[$bid][] = DB::table('salon_resources')->insertGetId([
                    'company_id' => $companyId,
                    'branch_id' => $bid,
                    'name' => $rName,
                    'code' => $branchCodes[$bi] . '-R' . ($ri + 1),
                    'resource_type' => str_contains($rName, 'Room') ? 'room' : 'chair',
                    'capacity' => 1,
                    'is_active' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            foreach ([['Serenity Suite', 'single', 1], ['Royal Couple Suite', 'couple', 2], ['Steam & Hammam Room', 'steam', 2]] as [$rmName, $rmType, $cap]) {
                $spaRoomIds[$bid][] = DB::table('spa_rooms')->insertGetId([
                    'company_id' => $companyId,
                    'branch_id' => $bid,
                    'name' => $rmName,
                    'room_type' => $rmType,
                    'capacity' => $cap,
                    'cleaning_status' => 'clean',
                    'is_active' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // ---------------------------------------------------------------------
        // 6. INVENTORY MASTERS, PRODUCTS, STOCK, SUPPLIERS, PURCHASES, TRANSFERS
        // ---------------------------------------------------------------------
        $brandIds = [];
        foreach (['L\'Oreal Professionnel', 'Schwarzkopf', 'O3+', 'Kérastase', 'Forest Essentials', 'OPI Nails'] as $bn) {
            $brandIds[$bn] = DB::table('brands')->insertGetId([
                'company_id' => $companyId,
                'name' => $bn,
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $unitIds = [];
        foreach ([['Millilitre', 'ml'], ['Gram', 'g'], ['Bottle', 'btl'], ['Piece', 'pcs'], ['Box', 'box']] as [$uName, $uShort]) {
            $unitIds[$uShort] = DB::table('units')->insertGetId([
                'company_id' => $companyId,
                'name' => $uName,
                'short_name' => $uShort,
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $pCatHair = DB::table('product_categories')->insertGetId(['company_id' => $companyId, 'name' => 'Hair Care', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        $pCatSkin = DB::table('product_categories')->insertGetId(['company_id' => $companyId, 'name' => 'Skin Care', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        $pCatSpa = DB::table('product_categories')->insertGetId(['company_id' => $companyId, 'name' => 'Spa Oils & Essentials', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        $pCatNail = DB::table('product_categories')->insertGetId(['company_id' => $companyId, 'name' => 'Nail Products', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);

        $pSubShampoo = DB::table('product_subcategories')->insertGetId(['company_id' => $companyId, 'category_id' => $pCatHair, 'name' => 'Shampoos & Masks', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        $pSubSerum = DB::table('product_subcategories')->insertGetId(['company_id' => $companyId, 'category_id' => $pCatHair, 'name' => 'Serums & Colors', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        $pSubFacial = DB::table('product_subcategories')->insertGetId(['company_id' => $companyId, 'category_id' => $pCatSkin, 'name' => 'Facial Kits', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        $pSubOil = DB::table('product_subcategories')->insertGetId(['company_id' => $companyId, 'category_id' => $pCatSpa, 'name' => 'Massage Oils', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);

        $productDefs = [
            ['Absolut Repair Shampoo 300ml', $pCatHair, $pSubShampoo, "L'Oreal Professionnel", 'btl', '3305', 'retail', 620, 990, 18],
            ['Mythic Oil Hair Serum 100ml', $pCatHair, $pSubSerum, "L'Oreal Professionnel", 'btl', '3305', 'retail', 780, 1250, 18],
            ['Igora Royal Color Tube 60g', $pCatHair, $pSubSerum, 'Schwarzkopf', 'pcs', '3305', 'consumable', 290, 520, 18],
            ['Kerastase Discipline Mask 200ml', $pCatHair, $pSubShampoo, 'Kérastase', 'btl', '3305', 'retail', 1800, 2950, 18],
            ['O3+ Bridal Facial Kit', $pCatSkin, $pSubFacial, 'O3+', 'box', '3304', 'consumable', 1100, 2100, 18],
            ['O3+ D-Tan Pack 300g', $pCatSkin, $pSubFacial, 'O3+', 'pcs', '3304', 'both', 700, 1250, 18],
            ['Sandalwood & Vetiver Massage Oil 500ml', $pCatSpa, $pSubOil, 'Forest Essentials', 'btl', '3307', 'consumable', 950, 1650, 12],
            ['OPI Gel Nail Lacquer', $pCatNail, null, 'OPI Nails', 'btl', '3304', 'both', 450, 850, 18],
        ];

        $productIds = [];
        $productMeta = [];
        $variantIds = [];
        foreach ($productDefs as $pi => [$pName, $cId, $scId, $bName, $uShort, $hsn, $pType, $cost, $sell, $tax]) {
            $pid = DB::table('products')->insertGetId([
                'company_id' => $companyId,
                'category_id' => $cId,
                'subcategory_id' => $scId,
                'brand_id' => $brandIds[$bName],
                'unit_id' => $unitIds[$uShort],
                'name' => $pName,
                'sku' => 'SKU-' . str_pad((string) ($pi + 101), 4, '0', STR_PAD_LEFT),
                'barcode' => '890123456' . str_pad((string) ($pi + 1001), 4, '0', STR_PAD_LEFT),
                'hsn_code' => $hsn,
                'product_type' => $pType,
                'cost_price' => $cost,
                'selling_price' => $sell,
                'tax_rate' => $tax,
                'reorder_level' => 5,
                'track_expiry' => 1,
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $productIds[] = $pid;
            $productMeta[$pid] = ['name' => $pName, 'cost' => $cost, 'sell' => $sell, 'tax' => $tax, 'hsn' => $hsn];

            if ($pi < 4) {
                $variantIds[$pid] = DB::table('product_variants')->insertGetId([
                    'product_id' => $pid,
                    'variant_name' => 'Salon Backbar Size',
                    'sku' => 'SKU-BB-' . ($pi + 101),
                    'barcode' => '890123499' . str_pad((string) ($pi + 1001), 4, '0', STR_PAD_LEFT),
                    'cost_price' => $cost * 2.2,
                    'selling_price' => $sell * 2.2,
                    'is_active' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Service consumables
        DB::table('service_consumables')->insert([
            ['company_id' => $companyId, 'service_id' => $serviceIds[3], 'product_id' => $productIds[2], 'variant_id' => $variantIds[$productIds[2]] ?? null, 'default_qty' => 1.000, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['company_id' => $companyId, 'service_id' => $serviceIds[9], 'product_id' => $productIds[4], 'variant_id' => null, 'default_qty' => 1.000, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['company_id' => $companyId, 'service_id' => $serviceIds[13], 'product_id' => $productIds[6], 'variant_id' => null, 'default_qty' => 0.150, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
        ]);

        // Suppliers
        $supplierIds = [];
        $suppliersData = [
            ['Rajputana Beauty Distributors', 'Mahesh Agarwal', '9829044401', 'sales@rajputanabeauty.in', '08AAACR1111F1Z2'],
            ['LuxePro Cosmetics India', 'Sonia Kapoor', '9829044402', 'orders@luxepro.in', '27AAACL2222G1Z8'],
            ['AyurVeda Spa Essentials', 'Harsh Vardhan', '9829044403', 'supply@ayurvedaspa.in', '08AAACA3333H1Z1'],
        ];
        foreach ($suppliersData as [$sName, $cp, $ph, $em, $gst]) {
            $supplierIds[] = DB::table('suppliers')->insertGetId([
                'company_id' => $companyId,
                'name' => $sName,
                'contact_person' => $cp,
                'phone' => $ph,
                'email' => $em,
                'gstin' => $gst,
                'address' => 'MI Road, Jaipur, Rajasthan',
                'opening_balance' => 0,
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Branch Stocks, Batches, Ledgers
        foreach ($branchIds as $bi => $bid) {
            foreach ($productIds as $pid) {
                $qty = rand(18, 55);
                $vId = null;
                $batchId = DB::table('stock_batches')->insertGetId([
                    'company_id' => $companyId,
                    'branch_id' => $bid,
                    'product_id' => $pid,
                    'variant_id' => $vId,
                    'batch_number' => 'BTH-' . ($branchCodes[$bi] ?? 'BR') . '-' . $pid . '-26',
                    'expiry_date' => $today->copy()->addMonths(rand(8, 24))->toDateString(),
                    'unit_cost' => $productMeta[$pid]['cost'],
                    'initial_qty' => $qty,
                    'remaining_qty' => $qty,
                    'received_at' => $now->copy()->subDays(rand(10, 45)),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                DB::table('branch_stocks')->insert([
                    'company_id' => $companyId,
                    'branch_id' => $bid,
                    'product_id' => $pid,
                    'variant_id' => $vId,
                    'quantity_on_hand' => $qty,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                DB::table('stock_ledgers')->insert([
                    'company_id' => $companyId,
                    'branch_id' => $bid,
                    'product_id' => $pid,
                    'variant_id' => $vId,
                    'batch_id' => $batchId,
                    'transaction_type' => 'purchase_in',
                    'qty_change' => $qty,
                    'balance_after' => $qty,
                    'unit_cost' => $productMeta[$pid]['cost'],
                    'reference_type' => 'opening_stock',
                    'reference_id' => $batchId,
                    'notes' => 'Initial stock received',
                    'created_by' => $adminUserId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Purchase Orders -> GRN -> Purchase Invoice -> Purchase Payment -> Supplier Ledger
        foreach ($supplierIds as $si => $supId) {
            $bid = $branchIds[$si % count($branchIds)];
            $poSubtotal = 0;
            $poItems = [];
            foreach (array_slice($productIds, $si * 2, 2) as $pid) {
                $qty = 10;
                $cost = $productMeta[$pid]['cost'];
                $lineTotal = $qty * $cost;
                $poSubtotal += $lineTotal;
                $poItems[] = [$pid, $qty, $cost, $productMeta[$pid]['tax'], $lineTotal];
            }
            $poTax = round($poSubtotal * 0.18, 2);
            $poTotal = $poSubtotal + $poTax;
            $poId = DB::table('purchase_orders')->insertGetId([
                'company_id' => $companyId,
                'branch_id' => $bid,
                'supplier_id' => $supId,
                'po_number' => 'PO-2026-' . str_pad((string) ($si + 1), 4, '0', STR_PAD_LEFT),
                'po_date' => $today->copy()->subDays(25 - $si * 5)->toDateString(),
                'expected_date' => $today->copy()->subDays(20 - $si * 5)->toDateString(),
                'subtotal' => $poSubtotal,
                'tax_amount' => $poTax,
                'total_amount' => $poTotal,
                'status' => 'received',
                'notes' => 'Monthly salon stock replenishment',
                'created_by' => $adminUserId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            foreach ($poItems as [$pid, $qty, $cost, $tax, $lineTotal]) {
                DB::table('purchase_order_items')->insert([
                    'purchase_order_id' => $poId,
                    'product_id' => $pid,
                    'quantity' => $qty,
                    'received_qty' => $qty,
                    'unit_cost' => $cost,
                    'tax_rate' => $tax,
                    'line_total' => $lineTotal,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            $grnId = DB::table('goods_receipt_notes')->insertGetId([
                'company_id' => $companyId,
                'branch_id' => $bid,
                'supplier_id' => $supId,
                'purchase_order_id' => $poId,
                'grn_number' => 'GRN-2026-' . str_pad((string) ($si + 1), 4, '0', STR_PAD_LEFT),
                'received_date' => $today->copy()->subDays(19 - $si * 5)->toDateString(),
                'total_amount' => $poTotal,
                'notes' => 'All items received in good condition',
                'received_by' => $adminUserId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $pInvId = DB::table('purchase_invoices')->insertGetId([
                'company_id' => $companyId,
                'branch_id' => $bid,
                'supplier_id' => $supId,
                'goods_receipt_note_id' => $grnId,
                'invoice_number' => 'SUP-INV-2026-' . ($si + 101),
                'invoice_date' => $today->copy()->subDays(18 - $si * 5)->toDateString(),
                'total_amount' => $poTotal,
                'paid_amount' => $si === 2 ? round($poTotal / 2, 2) : $poTotal,
                'payment_status' => $si === 2 ? 'partial' : 'paid',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $paidAmt = $si === 2 ? round($poTotal / 2, 2) : $poTotal;
            DB::table('purchase_payments')->insert([
                'company_id' => $companyId,
                'branch_id' => $bid,
                'supplier_id' => $supId,
                'purchase_invoice_id' => $pInvId,
                'payment_mode' => 'bank_transfer',
                'amount' => $paidAmt,
                'reference_no' => 'NEFT' . rand(100000, 999999),
                'payment_date' => $today->copy()->subDays(15 - $si * 4)->toDateString(),
                'created_by' => $adminUserId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('supplier_ledgers')->insert([
                [
                    'company_id' => $companyId, 'supplier_id' => $supId, 'entry_type' => 'purchase_invoice',
                    'debit_amount' => 0, 'credit_amount' => $poTotal, 'reference_type' => 'purchase_invoice',
                    'reference_id' => $pInvId, 'entry_date' => $today->copy()->subDays(18 - $si * 5)->toDateString(),
                    'notes' => 'Purchase bill booked', 'created_at' => $now, 'updated_at' => $now,
                ],
                [
                    'company_id' => $companyId, 'supplier_id' => $supId, 'entry_type' => 'payment',
                    'debit_amount' => $paidAmt, 'credit_amount' => 0, 'reference_type' => 'purchase_payment',
                    'reference_id' => $pInvId, 'entry_date' => $today->copy()->subDays(15 - $si * 4)->toDateString(),
                    'notes' => 'Supplier payment via NEFT', 'created_at' => $now, 'updated_at' => $now,
                ],
            ]);
        }

        // Stock Transfer between branches
        $stId = DB::table('stock_transfers')->insertGetId([
            'company_id' => $companyId,
            'from_branch_id' => $branchIds[0],
            'to_branch_id' => $branchIds[1],
            'transfer_number' => 'ST-2026-0001',
            'status' => 'received',
            'dispatched_at' => $now->copy()->subDays(6),
            'received_at' => $now->copy()->subDays(5),
            'notes' => 'Transferred retail shampoos for weekend rush',
            'created_by' => $adminUserId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('stock_transfer_items')->insert([
            'stock_transfer_id' => $stId,
            'product_id' => $productIds[0],
            'dispatched_qty' => 5,
            'received_qty' => 5,
            'unit_cost' => $productMeta[$productIds[0]]['cost'],
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // ---------------------------------------------------------------------
        // 7. CUSTOMERS, NOTES, FOLLOWUPS, PHOTOS, WALLETS
        // ---------------------------------------------------------------------
        $customerNames = [
            ['Aarav Patel', 'male'], ['Ananya Singh', 'female'], ['Diya Sharma', 'female'], ['Ishaan Verma', 'male'],
            ['Kavya Rathore', 'female'], ['Neha Gupta', 'female'], ['Riya Jain', 'female'], ['Siddharth Mehta', 'male'],
            ['Tanvi Gehlot', 'female'], ['Vikram Joshi', 'male'], ['Aditi Choudhary', 'female'], ['Bhavesh Soni', 'male'],
            ['Chhavi Maheshwari', 'female'], ['Deepak Mathur', 'male'], ['Esha Kapoor', 'female'], ['Gaurav Bansal', 'male'],
            ['Harshita Dave', 'female'], ['Jayant Purohit', 'male'], ['Kriti Malhotra', 'female'], ['Manish Tiwari', 'male'],
            ['Nandini Rao', 'female'], ['Om Prakash Vyas', 'male'], ['Pooja Khatri', 'female'], ['Rahul Bhatia', 'male'],
            ['Sneha Agarwal', 'female'],
        ];
        $customerIds = [];
        $walletIds = [];
        foreach ($customerNames as $ci => [$cName, $gender]) {
            $bid = $branchIds[$ci % count($branchIds)];
            $isVip = $ci % 4 === 0;
            $mobile = '98295' . str_pad((string) (10001 + $ci), 5, '0', STR_PAD_LEFT);
            $cid = DB::table('customers')->insertGetId([
                'company_id' => $companyId,
                'branch_id' => $bid,
                'name' => $cName,
                'mobile' => $mobile,
                'email' => Str::slug($cName, '.') . '@example.com',
                'gender' => $gender,
                'dob' => $today->copy()->subYears(rand(22, 48))->subDays(rand(0, 300))->toDateString(),
                'anniversary_date' => $ci % 3 === 0 ? $today->copy()->subYears(rand(1, 12))->toDateString() : null,
                'address' => 'Civil Lines, Jodhpur, Rajasthan',
                'notes' => $isVip ? 'Prefers senior stylist & green tea on arrival.' : 'Regular walk-in & repeat client.',
                'allergies' => $ci % 5 === 0 ? 'Sensitive to ammonia-based hair dye' : null,
                'preferences' => $gender === 'female' ? 'Prefers sulphate-free products' : 'Quick evening appointments',
                'loyalty_points' => rand(50, 1200),
                'is_vip' => $isVip ? 1 : 0,
                'vip_tier' => $isVip ? ($ci === 0 ? 'Platinum' : 'Gold') : null,
                'has_received_link' => 1,
                'created_at' => $now->copy()->subDays(rand(10, 180)),
                'updated_at' => $now,
            ]);
            $customerIds[] = $cid;

            if ($ci < 12) {
                DB::table('customer_notes')->insert([
                    'company_id' => $companyId,
                    'customer_id' => $cid,
                    'note_type' => $ci % 2 === 0 ? 'preference' : 'general',
                    'note' => 'Client loved the warm towel finish and asked to be reminded after 4 weeks.',
                    'created_by' => $adminUserId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                DB::table('customer_followups')->insert([
                    'company_id' => $companyId,
                    'branch_id' => $bid,
                    'customer_id' => $cid,
                    'assigned_to' => $staffIds[$ci % count($staffIds)],
                    'followup_at' => $now->copy()->addDays(rand(1, 14)),
                    'channel' => $ci % 2 === 0 ? 'whatsapp' : 'call',
                    'status' => $ci < 4 ? 'completed' : 'pending',
                    'remarks' => 'Follow up for next hair spa or facial session.',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            if ($ci < 5) {
                DB::table('customer_photos')->insert([
                    'company_id' => $companyId,
                    'branch_id' => $bid,
                    'customer_id' => $cid,
                    'photo_type' => $ci % 2 === 0 ? 'before' : 'after',
                    'file_path' => 'uploads/customer_photos/sample_' . ($ci + 1) . '.jpg',
                    'caption' => 'Hair transformation consultation',
                    'uploaded_by' => $adminUserId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // Wallet
            $wBal = ($ci < 10) ? rand(500, 4000) : 0;
            $wid = DB::table('customer_wallets')->insertGetId([
                'company_id' => $companyId,
                'customer_id' => $cid,
                'balance' => $wBal,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $walletIds[$cid] = $wid;
            if ($wBal > 0) {
                DB::table('wallet_transactions')->insert([
                    'customer_wallet_id' => $wid,
                    'transaction_type' => 'credit',
                    'amount' => $wBal,
                    'balance_after' => $wBal,
                    'reference_type' => 'topup',
                    'reference_id' => $cid,
                    'notes' => 'Prepaid wallet recharge',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // ---------------------------------------------------------------------
        // 8. APPOINTMENTS, SERVICES, REMINDERS, RECURRING, WAITING LIST, ONLINE BOOKING
        // ---------------------------------------------------------------------
        $appointmentIds = [];
        $completedAppts = [];
        for ($i = 0; $i < 54; $i++) {
            $bIdx = $i % count($branchIds);
            $bid = $branchIds[$bIdx];
            $sid = $bIdx === 2 ? $storeIds[1] : $storeIds[0];
            $branchStaff = array_values(array_filter($staffIds, fn($id) => $staffBranchMap[$id] === $bid));
            $staffId = $branchStaff[array_rand($branchStaff)];
            $custId = $customerIds[$i % count($customerIds)];
            $srvId = $serviceIds[$i % count($serviceIds)];
            $price = $servicePriceMap[$srvId];
            $dur = $serviceDurMap[$srvId];

            $isPast = $i < 38;
            $isToday = $i >= 38 && $i < 44;
            if ($isPast) {
                $apptDt = $today->copy()->subDays(rand(1, 35))->setTime(rand(10, 19), [0, 15, 30, 45][rand(0, 3)]);
                $status = $i % 13 === 0 ? 'cancelled' : 'completed';
            } elseif ($isToday) {
                $apptDt = $today->copy()->setTime(10 + ($i - 38) * 2, 0);
                $status = ['confirmed', 'checked_in', 'in_progress', 'completed', 'confirmed', 'pending'][$i - 38];
            } else {
                $apptDt = $today->copy()->addDays(rand(1, 18))->setTime(rand(10, 19), [0, 30][rand(0, 1)]);
                $status = $i % 2 === 0 ? 'confirmed' : 'pending';
            }
            $endDt = $apptDt->copy()->addMinutes($dur);
            $discount = ($i % 5 === 0) ? round($price * 0.1, 2) : 0;
            $final = $price - $discount;
            $payMode = ['cash', 'upi', 'card'][$i % 3];

            $apptId = DB::table('appointments')->insertGetId([
                'company_id' => $companyId,
                'appointment_number' => 'APT-' . $today->format('Ym') . '-' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'store_id' => $sid,
                'branch_id' => $bid,
                'customer_id' => $custId,
                'staff_id' => $staffId,
                'chair_id' => $resourceIds[$bid][0] ?? null,
                'service_id' => $srvId,
                'appointment_date' => $apptDt,
                'end_time' => $endDt,
                'check_in_time' => in_array($status, ['checked_in', 'in_progress', 'completed']) ? $apptDt->copy()->subMinutes(5) : null,
                'completed_time' => $status === 'completed' ? $endDt : null,
                'status' => $status,
                'booking_source' => ['walk_in', 'phone', 'online', 'app'][$i % 4],
                'notes' => 'Booking for ' . $customerNames[$i % count($customerNames)][0],
                'total_amount' => $price,
                'discount' => $discount,
                'final_amount' => $final,
                'paid_amount' => $status === 'completed' ? $final : 0,
                'cash_amount' => ($status === 'completed' && $payMode === 'cash') ? $final : 0,
                'upi_amount' => ($status === 'completed' && $payMode === 'upi') ? $final : 0,
                'card_amount' => ($status === 'completed' && $payMode === 'card') ? $final : 0,
                'payment_status' => $status === 'completed' ? 'paid' : 'unpaid',
                'payment_type' => $status === 'completed' ? $payMode : null,
                'upi_reference' => ($status === 'completed' && $payMode === 'upi') ? 'UPI' . rand(10000000, 99999999) : null,
                'created_at' => $apptDt->copy()->subHours(12),
                'updated_at' => $now,
            ]);
            $appointmentIds[] = $apptId;

            DB::table('appointment_services')->insert([
                'appointment_id' => $apptId,
                'service_id' => $srvId,
                'staff_id' => $staffId,
                'staff_ids' => json_encode([(string) $staffId]),
                'price' => $price,
                'duration' => $dur,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($i < 20) {
                DB::table('appointment_reminders')->insert([
                    'appointment_id' => $apptId,
                    'channel' => $i % 2 === 0 ? 'whatsapp' : 'sms',
                    'scheduled_at' => $apptDt->copy()->subHours(2),
                    'sent_at' => $isPast ? $apptDt->copy()->subHours(2) : null,
                    'status' => $isPast ? 'sent' : 'pending',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            if ($status === 'completed') {
                $completedAppts[] = [
                    'id' => $apptId, 'branch_id' => $bid, 'customer_id' => $custId,
                    'staff_id' => $staffId, 'service_id' => $srvId, 'price' => $price,
                    'discount' => $discount, 'final' => $final, 'pay_mode' => $payMode,
                    'date' => $apptDt->toDateString(),
                ];
            }
        }

        // Recurring Appointments, Waiting Lists, Online Booking Requests, Feedbacks
        for ($i = 0; $i < 5; $i++) {
            DB::table('recurring_appointments')->insert([
                'company_id' => $companyId,
                'branch_id' => $branchIds[$i % count($branchIds)],
                'customer_id' => $customerIds[$i],
                'staff_id' => $staffIds[$i],
                'service_id' => $serviceIds[0],
                'frequency' => $i % 2 === 0 ? 'monthly' : 'biweekly',
                'occurrences' => 6,
                'starts_on' => $today->copy()->addDays(5)->toDateString(),
                'preferred_time' => '17:00:00',
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('waiting_lists')->insert([
                'company_id' => $companyId,
                'branch_id' => $branchIds[$i % count($branchIds)],
                'customer_id' => $customerIds[10 + $i],
                'service_id' => $serviceIds[1 + $i],
                'preferred_staff_id' => $staffIds[$i],
                'preferred_date' => $today->copy()->addDays($i)->toDateString(),
                'preferred_time' => '15:30:00',
                'status' => $i < 2 ? 'waiting' : 'converted',
                'notes' => 'Call if earlier slot opens up.',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('online_booking_requests')->insert([
                'company_id' => $companyId,
                'branch_id' => $branchIds[$i % count($branchIds)],
                'customer_id' => $customerIds[5 + $i],
                'appointment_id' => $appointmentIds[44 + $i] ?? null,
                'service_id' => $serviceIds[$i],
                'staff_id' => $staffIds[$i],
                'booking_reference' => 'WEB-BK-' . (202601 + $i),
                'requested_slot' => $today->copy()->addDays(2 + $i)->setTime(14, 0),
                'advance_amount' => 300,
                'payment_gateway' => 'razorpay',
                'gateway_reference' => 'pay_' . Str::random(12),
                'payment_status' => 'paid',
                'status' => $i < 3 ? 'confirmed' : 'pending',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach (array_slice($completedAppts, 0, 15) as $fi => $ca) {
            DB::table('feedbacks')->insert([
                'customer_id' => $ca['customer_id'],
                'appointment_id' => $ca['id'],
                'staff_id' => $ca['staff_id'],
                'service_id' => $ca['service_id'],
                'rating' => $fi % 5 === 0 ? 4 : 5,
                'comments' => ['Amazing experience!', 'Very hygienic and polite staff.', 'Loved the hair styling!', 'Best spa in Jodhpur.', 'Definitely coming back!'][$fi % 5],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // ---------------------------------------------------------------------
        // 9. COUPONS, MEMBERSHIPS, PACKAGES, LOYALTY, GIFT CARDS
        // ---------------------------------------------------------------------
        $couponIds = [];
        foreach ([
            ['WELCOME15', 'First Visit Offer', 'percentage', 15, 500, 500],
            ['FESTIVE500', 'Festive Flat Discount', 'flat', 500, 2500, 500],
            ['SPALOVE20', 'Weekday Spa Special', 'percentage', 20, 2000, 1000],
        ] as [$code, $name, $dtype, $dval, $minAmt, $maxAmt]) {
            $couponIds[] = DB::table('coupons')->insertGetId([
                'company_id' => $companyId,
                'branch_id' => null,
                'code' => $code,
                'name' => $name,
                'discount_type' => $dtype,
                'discount_value' => $dval,
                'min_order_amount' => $minAmt,
                'max_discount_amount' => $maxAmt,
                'usage_limit' => 200,
                'used_count' => rand(5, 40),
                'valid_from' => $today->copy()->subDays(30)->toDateString(),
                'valid_until' => $today->copy()->addDays(90)->toDateString(),
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('loyalty_configs')->insert([
            'company_id' => $companyId,
            'points_per_100' => 5.00,
            'currency_per_point' => 1.00,
            'min_redeem_points' => 100,
            'expiry_days' => 365,
            'referral_bonus_points' => 200,
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $planIds = [];
        foreach ([
            ['Silver Glow Card', 180, 4999, 10, 0, 1],
            ['Gold Luxe Membership', 365, 9999, 15, 0, 1],
            ['Platinum Family Club', 365, 19999, 20, 1, 4],
        ] as [$pName, $days, $price, $disc, $isFam, $maxFam]) {
            $planIds[] = DB::table('membership_plans')->insertGetId([
                'company_id' => $companyId,
                'name' => $pName,
                'duration_days' => $days,
                'price' => $price,
                'discount_percentage' => $disc,
                'is_family_plan' => $isFam,
                'max_family_members' => $maxFam,
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $membershipIds = [];
        for ($i = 0; $i < 6; $i++) {
            $planIdx = $i % 3;
            $memId = DB::table('memberships')->insertGetId([
                'company_id' => $companyId,
                'branch_id' => $branchIds[$i % count($branchIds)],
                'customer_id' => $customerIds[$i],
                'membership_plan_id' => $planIds[$planIdx],
                'membership_number' => 'MEM-2026-' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'start_date' => $today->copy()->subDays(30 + $i * 5)->toDateString(),
                'end_date' => $today->copy()->addDays(150 + $i * 30)->toDateString(),
                'discount_percentage' => [10, 15, 20][$planIdx],
                'amount_paid' => [4999, 9999, 19999][$planIdx],
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $membershipIds[] = $memId;

            if ($planIdx === 2) {
                DB::table('family_memberships')->insert([
                    'membership_id' => $memId,
                    'customer_id' => $customerIds[$i + 6],
                    'relation' => 'Spouse',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Legacy packages + Customer packages
        $legacyPkgIds = [];
        $custPkgIds = [];
        for ($i = 0; $i < 5; $i++) {
            $legacyPkgIds[] = DB::table('packages')->insertGetId([
                'company_id' => $companyId,
                'customer_id' => $customerIds[$i],
                'services' => json_encode([$serviceIds[0], $serviceIds[7]]),
                'duration_id' => $durationIds[1],
                'qty' => 6,
                'amount' => 10000,
                'advance' => 6000,
                'remaining' => 4000,
                'start_date' => $today->copy()->subDays(20)->toDateString(),
                'end_date' => $today->copy()->addDays(70)->toDateString(),
                'payment_history' => json_encode([['date' => $today->copy()->subDays(20)->toDateString(), 'amount' => 6000, 'mode' => 'upi']]),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $custPkgIds[] = DB::table('customer_packages')->insertGetId([
                'company_id' => $companyId,
                'branch_id' => $branchIds[$i % count($branchIds)],
                'customer_id' => $customerIds[$i],
                'package_id' => $legacyPkgIds[$i],
                'package_code' => 'PKG-2026-' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'package_name' => ['Bridal Glow 5-Session Pack', 'Hair Spa Value Pack', 'Luxury Spa Retreat Pack', 'Grooming Annual Pack', 'Facial Radiance Pack'][$i],
                'package_type' => $i % 2 === 0 ? 'session' : 'value',
                'total_sessions' => 6,
                'used_sessions' => 2,
                'total_balance' => 10000,
                'remaining_balance' => 6500,
                'start_date' => $today->copy()->subDays(20)->toDateString(),
                'expiry_date' => $today->copy()->addDays(160)->toDateString(),
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // ---------------------------------------------------------------------
        // 10. POS INVOICES, ITEMS, PAYMENTS, RETURNS, CREDIT/DEBIT NOTES, DAY CLOSINGS
        // ---------------------------------------------------------------------
        $invoiceIds = [];
        $invoiceItemsList = [];
        foreach ($completedAppts as $idx => $ca) {
            $subtotal = $ca['price'];
            $disc = $ca['discount'];
            $taxable = $subtotal - $disc;
            $cgst = round($taxable * 0.09, 2);
            $sgst = round($taxable * 0.09, 2);
            $totalTax = $cgst + $sgst;
            $grandRaw = $taxable + $totalTax;
            $grand = round($grandRaw);
            $roundOff = round($grand - $grandRaw, 2);

            $invId = DB::table('invoices')->insertGetId([
                'company_id' => $companyId,
                'branch_id' => $ca['branch_id'],
                'customer_id' => $ca['customer_id'],
                'appointment_id' => $ca['id'],
                'coupon_id' => $idx % 7 === 0 ? $couponIds[0] : null,
                'invoice_number' => 'INV-2026-' . str_pad((string) ($idx + 1), 4, '0', STR_PAD_LEFT),
                'billing_type' => 'service',
                'invoice_date' => $ca['date'],
                'is_interstate' => 0,
                'tax_inclusive' => 0,
                'subtotal' => $subtotal,
                'discount_amount' => $disc,
                'coupon_discount' => 0,
                'taxable_amount' => $taxable,
                'cgst_amount' => $cgst,
                'sgst_amount' => $sgst,
                'igst_amount' => 0,
                'total_tax' => $totalTax,
                'round_off' => $roundOff,
                'grand_total' => $grand,
                'paid_amount' => $grand,
                'due_amount' => 0,
                'payment_status' => 'paid',
                'status' => 'finalized',
                'notes' => 'Thank you for visiting Glamora!',
                'finalized_at' => Carbon::parse($ca['date'])->setTime(18, 0),
                'created_by' => $adminUserId,
                'updated_by' => $adminUserId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $invoiceIds[] = $invId;

            $iiId = DB::table('invoice_items')->insertGetId([
                'invoice_id' => $invId,
                'item_type' => 'service',
                'item_id' => $ca['service_id'],
                'item_name' => DB::table('services')->where('id', $ca['service_id'])->value('service_name') ?? 'Salon Service',
                'hsn_sac_code' => '999721',
                'staff_id' => $ca['staff_id'],
                'quantity' => 1,
                'unit_price' => $subtotal,
                'discount_amount' => $disc,
                'taxable_amount' => $taxable,
                'tax_rate' => 18.00,
                'cgst_amount' => $cgst,
                'sgst_amount' => $sgst,
                'igst_amount' => 0,
                'line_total' => $grandRaw,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $invoiceItemsList[] = ['id' => $iiId, 'invoice_id' => $invId, 'branch_id' => $ca['branch_id'], 'staff_id' => $ca['staff_id'], 'taxable' => $taxable, 'tax' => $totalTax, 'total' => $grandRaw, 'customer_id' => $ca['customer_id']];

            DB::table('payments')->insert([
                'company_id' => $companyId,
                'branch_id' => $ca['branch_id'],
                'invoice_id' => $invId,
                'customer_id' => $ca['customer_id'],
                'payment_mode' => $ca['pay_mode'],
                'amount' => $grand,
                'reference_no' => $ca['pay_mode'] === 'cash' ? null : strtoupper($ca['pay_mode']) . rand(100000, 999999),
                'is_advance' => 0,
                'status' => 'completed',
                'paid_at' => Carbon::parse($ca['date'])->setTime(18, 5),
                'received_by' => $adminUserId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($idx < 10) {
                $pts = (int) round($grand / 20);
                DB::table('loyalty_transactions')->insert([
                    'company_id' => $companyId,
                    'customer_id' => $ca['customer_id'],
                    'transaction_type' => 'earn',
                    'points' => $pts,
                    'balance_after' => 250 + $pts,
                    'reference_type' => 'invoice',
                    'reference_id' => $invId,
                    'expires_at' => $today->copy()->addYear()->toDateString(),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Membership Usages & Package Redemptions
        for ($i = 0; $i < 4; $i++) {
            DB::table('membership_usages')->insert([
                'membership_id' => $membershipIds[$i],
                'customer_id' => $customerIds[$i],
                'invoice_id' => $invoiceIds[$i],
                'discount_applied' => 250,
                'used_at' => $now->copy()->subDays($i * 3),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('package_redemptions')->insert([
                'customer_package_id' => $custPkgIds[$i],
                'appointment_id' => $completedAppts[$i]['id'],
                'invoice_id' => $invoiceIds[$i],
                'sessions_used' => 1,
                'amount_used' => 1750,
                'redeemed_at' => $now->copy()->subDays($i * 4),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Gift Cards & Transactions
        for ($i = 0; $i < 4; $i++) {
            $initBal = ($i + 1) * 1500;
            $gcId = DB::table('gift_cards')->insertGetId([
                'company_id' => $companyId,
                'branch_id' => $branchIds[$i % count($branchIds)],
                'customer_id' => $customerIds[$i],
                'card_number' => 'GLAM-GC-2026-' . (1001 + $i),
                'initial_balance' => $initBal,
                'current_balance' => $initBal - 500,
                'expiry_date' => $today->copy()->addMonths(12)->toDateString(),
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('gift_card_transactions')->insert([
                ['gift_card_id' => $gcId, 'invoice_id' => null, 'transaction_type' => 'issue', 'amount' => $initBal, 'balance_after' => $initBal, 'created_at' => $now, 'updated_at' => $now],
                ['gift_card_id' => $gcId, 'invoice_id' => $invoiceIds[$i] ?? null, 'transaction_type' => 'redeem', 'amount' => 500, 'balance_after' => $initBal - 500, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        // Sales Returns, Credit Notes, Debit Notes, Day Closings
        $retItem = $invoiceItemsList[0];
        $srId = DB::table('sales_returns')->insertGetId([
            'company_id' => $companyId,
            'branch_id' => $retItem['branch_id'],
            'invoice_id' => $retItem['invoice_id'],
            'customer_id' => $retItem['customer_id'],
            'return_number' => 'SR-2026-0001',
            'return_date' => $today->copy()->subDays(4)->toDateString(),
            'subtotal' => $retItem['taxable'],
            'tax_amount' => $retItem['tax'],
            'total_amount' => $retItem['total'],
            'refund_mode' => 'credit_note',
            'reason' => 'Service rescheduled; converted to credit note',
            'created_by' => $adminUserId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('sales_return_items')->insert([
            'sales_return_id' => $srId,
            'invoice_item_id' => $retItem['id'],
            'quantity' => 1,
            'taxable_amount' => $retItem['taxable'],
            'tax_amount' => $retItem['tax'],
            'line_total' => $retItem['total'],
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('credit_notes')->insert([
            'company_id' => $companyId,
            'branch_id' => $retItem['branch_id'],
            'invoice_id' => $retItem['invoice_id'],
            'sales_return_id' => $srId,
            'customer_id' => $retItem['customer_id'],
            'credit_note_number' => 'CN-2026-0001',
            'issue_date' => $today->copy()->subDays(4)->toDateString(),
            'amount' => $retItem['total'],
            'utilized_amount' => 0,
            'status' => 'active',
            'notes' => 'Issued against SR-2026-0001',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('debit_notes')->insert([
            'company_id' => $companyId,
            'branch_id' => $branchIds[0],
            'debit_note_number' => 'DN-2026-0001',
            'issue_date' => $today->copy()->subDays(7)->toDateString(),
            'amount' => 1250,
            'reason' => 'Damaged shampoo bottle returned to distributor',
            'status' => 'approved',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ($branchIds as $bi => $bid) {
            for ($d = 1; $d <= 3; $d++) {
                $cash = rand(4000, 12000);
                $upi = rand(6000, 18000);
                $card = rand(3000, 10000);
                DB::table('day_closings')->insert([
                    'company_id' => $companyId,
                    'branch_id' => $bid,
                    'closing_date' => $today->copy()->subDays($d)->toDateString(),
                    'opening_cash' => 2000,
                    'cash_sales' => $cash,
                    'upi_sales' => $upi,
                    'card_sales' => $card,
                    'bank_sales' => 0,
                    'cash_refunds' => 0,
                    'expected_cash' => 2000 + $cash,
                    'actual_cash' => 2000 + $cash,
                    'variance_amount' => 0,
                    'status' => 'closed',
                    'notes' => 'Tallied and deposited in safe.',
                    'closed_by' => $adminUserId,
                    'closed_at' => $today->copy()->subDays($d)->setTime(21, 15),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // ---------------------------------------------------------------------
        // 11. COMMISSIONS: RULES, SLABS, SETTLEMENTS, STAFF COMMISSIONS
        // ---------------------------------------------------------------------
        $ruleId = DB::table('commission_rules')->insertGetId([
            'company_id' => $companyId,
            'branch_id' => null,
            'name' => 'Standard Service Commission (10%)',
            'rule_scope' => 'service',
            'calculation_type' => 'percentage',
            'value' => 10.00,
            'assistant_share_percentage' => 20.00,
            'apply_on_discounted_amount' => 1,
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('commission_slabs')->insert([
            ['commission_rule_id' => $ruleId, 'min_amount' => 0, 'max_amount' => 50000, 'percentage' => 8.00, 'created_at' => $now, 'updated_at' => $now],
            ['commission_rule_id' => $ruleId, 'min_amount' => 50001, 'max_amount' => 100000, 'percentage' => 12.00, 'created_at' => $now, 'updated_at' => $now],
            ['commission_rule_id' => $ruleId, 'min_amount' => 100001, 'max_amount' => null, 'percentage' => 15.00, 'created_at' => $now, 'updated_at' => $now],
        ]);
        $settlementId = DB::table('commission_settlements')->insertGetId([
            'company_id' => $companyId,
            'branch_id' => $branchIds[0],
            'staff_id' => $staffIds[0],
            'settlement_number' => 'COM-SET-2026-0001',
            'period_start' => $today->copy()->subMonth()->startOfMonth()->toDateString(),
            'period_end' => $today->copy()->subMonth()->endOfMonth()->toDateString(),
            'total_amount' => 4500,
            'status' => 'settled',
            'settled_at' => $now->copy()->subDays(5),
            'settled_by' => $adminUserId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        foreach (array_slice($invoiceItemsList, 0, 15) as $ci => $ii) {
            DB::table('staff_commissions')->insert([
                'company_id' => $companyId,
                'branch_id' => $ii['branch_id'],
                'invoice_id' => $ii['invoice_id'],
                'invoice_item_id' => $ii['id'],
                'staff_id' => $ii['staff_id'],
                'commission_rule_id' => $ruleId,
                'settlement_id' => $ci < 3 ? $settlementId : null,
                'role_type' => 'primary',
                'base_amount' => $ii['taxable'],
                'commission_amount' => round($ii['taxable'] * 0.10, 2),
                'status' => $ci < 3 ? 'settled' : 'pending',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // ---------------------------------------------------------------------
        // 12. ACCOUNTING & EXPENSES: GROUPS, ACCOUNTS, VOUCHERS, BANK RECON, EXPENSES
        // ---------------------------------------------------------------------
        $grpAssets = DB::table('account_groups')->insertGetId(['company_id' => $companyId, 'name' => 'Current Assets', 'nature' => 'asset', 'created_at' => $now, 'updated_at' => $now]);
        $grpLiab = DB::table('account_groups')->insertGetId(['company_id' => $companyId, 'name' => 'Current Liabilities', 'nature' => 'liability', 'created_at' => $now, 'updated_at' => $now]);
        $grpIncome = DB::table('account_groups')->insertGetId(['company_id' => $companyId, 'name' => 'Operating Revenue', 'nature' => 'income', 'created_at' => $now, 'updated_at' => $now]);
        $grpExp = DB::table('account_groups')->insertGetId(['company_id' => $companyId, 'name' => 'Operating Expenses', 'nature' => 'expense', 'created_at' => $now, 'updated_at' => $now]);

        $accCash = DB::table('chart_of_accounts')->insertGetId(['company_id' => $companyId, 'account_group_id' => $grpAssets, 'code' => '1001', 'name' => 'Cash in Hand', 'account_type' => 'cash', 'is_system' => 1, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        $accBank = DB::table('chart_of_accounts')->insertGetId(['company_id' => $companyId, 'account_group_id' => $grpAssets, 'code' => '1002', 'name' => 'HDFC Current Account', 'account_type' => 'bank', 'is_system' => 1, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        $accGst = DB::table('chart_of_accounts')->insertGetId(['company_id' => $companyId, 'account_group_id' => $grpLiab, 'code' => '2001', 'name' => 'Output GST Payable', 'account_type' => 'tax', 'is_system' => 1, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        $accSales = DB::table('chart_of_accounts')->insertGetId(['company_id' => $companyId, 'account_group_id' => $grpIncome, 'code' => '4001', 'name' => 'Service Sales Revenue', 'account_type' => 'income', 'is_system' => 1, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        $accRent = DB::table('chart_of_accounts')->insertGetId(['company_id' => $companyId, 'account_group_id' => $grpExp, 'code' => '5001', 'name' => 'Salon Rent & Utilities', 'account_type' => 'expense', 'is_system' => 0, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);

        // Balanced Voucher 1: Sales receipt into HDFC Bank
        $v1 = DB::table('vouchers')->insertGetId([
            'company_id' => $companyId, 'branch_id' => $branchIds[0], 'financial_year_id' => $fyId,
            'voucher_number' => 'VCH-2026-0001', 'voucher_type' => 'receipt', 'voucher_date' => $today->copy()->subDays(2)->toDateString(),
            'total_debit' => 59000, 'total_credit' => 59000, 'narration' => 'Weekly service sales revenue deposited',
            'status' => 'posted', 'created_by' => $adminUserId, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $veBankId = DB::table('voucher_entries')->insertGetId(['voucher_id' => $v1, 'account_id' => $accBank, 'debit_amount' => 59000, 'credit_amount' => 0, 'narration' => 'Bank deposit', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('voucher_entries')->insert(['voucher_id' => $v1, 'account_id' => $accSales, 'debit_amount' => 0, 'credit_amount' => 50000, 'narration' => 'Service revenue', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('voucher_entries')->insert(['voucher_id' => $v1, 'account_id' => $accGst, 'debit_amount' => 0, 'credit_amount' => 9000, 'narration' => 'GST 18%', 'created_at' => $now, 'updated_at' => $now]);

        // Balanced Voucher 2: Rent payment
        $v2 = DB::table('vouchers')->insertGetId([
            'company_id' => $companyId, 'branch_id' => $branchIds[0], 'financial_year_id' => $fyId,
            'voucher_number' => 'VCH-2026-0002', 'voucher_type' => 'payment', 'voucher_date' => $today->copy()->subDays(10)->toDateString(),
            'total_debit' => 45000, 'total_credit' => 45000, 'narration' => 'Monthly rent payment',
            'status' => 'posted', 'created_by' => $adminUserId, 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('voucher_entries')->insert(['voucher_id' => $v2, 'account_id' => $accRent, 'debit_amount' => 45000, 'credit_amount' => 0, 'narration' => 'Branch rent', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('voucher_entries')->insert(['voucher_id' => $v2, 'account_id' => $accCash, 'debit_amount' => 0, 'credit_amount' => 45000, 'narration' => 'Paid from bank/cash', 'created_at' => $now, 'updated_at' => $now]);

        DB::table('bank_reconciliations')->insert([
            'company_id' => $companyId, 'branch_id' => $branchIds[0], 'account_id' => $accBank,
            'voucher_entry_id' => $veBankId, 'statement_date' => $today->copy()->subDays(2)->toDateString(),
            'bank_reference' => 'HDFC' . rand(1000000, 9999999), 'is_reconciled' => 1,
            'reconciled_at' => $now, 'created_at' => $now, 'updated_at' => $now,
        ]);

        // Expenses & Recurring Expenses
        $expCatIds = [];
        foreach (['Rent', 'Electricity & Water', 'Staff Welfare', 'Marketing & Ads', 'Laundry & Linen', 'Maintenance'] as $ec) {
            $expCatIds[$ec] = DB::table('expense_categories')->insertGetId([
                'name' => $ec, 'description' => "$ec expenses", 'status' => 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        $expIds = [];
        foreach ($branchIds as $bi => $bid) {
            $sid = $bi === 2 ? $storeIds[1] : $storeIds[0];
            foreach ($expCatIds as $ecName => $ecId) {
                $expIds[] = DB::table('expenses')->insertGetId([
                    'company_id' => $companyId, 'store_id' => $sid, 'branch_id' => $bid, 'category_id' => $ecId,
                    'amount' => $ecName === 'Rent' ? 45000 : rand(1500, 12000),
                    'date' => $today->copy()->subDays(rand(2, 28))->toDateString(),
                    'remarks' => "$ecName bill for " . $today->format('F Y'),
                    'approval_status' => 'approved', 'approved_by' => $adminUserId, 'approved_at' => $now,
                    'voucher_id' => $ecName === 'Rent' ? $v2 : null,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
        DB::table('recurring_expenses')->insert([
            ['company_id' => $companyId, 'branch_id' => $branchIds[0], 'category_id' => $expCatIds['Rent'], 'title' => 'Monthly Branch Rent', 'amount' => 45000, 'frequency' => 'monthly', 'next_due_date' => $today->copy()->addMonth()->startOfMonth()->toDateString(), 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['company_id' => $companyId, 'branch_id' => $branchIds[0], 'category_id' => $expCatIds['Electricity & Water'], 'title' => 'Electricity Bill', 'amount' => 14000, 'frequency' => 'monthly', 'next_due_date' => $today->copy()->addDays(15)->toDateString(), 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
        ]);

        // ---------------------------------------------------------------------
        // 13. SPA SESSIONS, CONSULTATIONS, EQUIPMENT, COMPLAINTS, LAUNDRY
        // ---------------------------------------------------------------------
        for ($i = 0; $i < 6; $i++) {
            $bid = $branchIds[$i % count($branchIds)];
            $ssId = DB::table('spa_sessions')->insertGetId([
                'company_id' => $companyId,
                'branch_id' => $bid,
                'customer_id' => $customerIds[$i],
                'partner_customer_id' => $i === 1 ? $customerIds[$i + 1] : null,
                'spa_room_id' => $spaRoomIds[$bid][$i % count($spaRoomIds[$bid])],
                'therapist_id' => $staffIds[2],
                'service_id' => $serviceIds[13],
                'appointment_id' => $appointmentIds[$i],
                'session_type' => $i === 1 ? 'couple' : 'single',
                'start_time' => $today->copy()->subDays($i)->setTime(14, 0),
                'end_time' => $today->copy()->subDays($i)->setTime(15, 30),
                'status' => $i < 4 ? 'completed' : 'scheduled',
                'notes' => 'Warm lavender oil prepared.',
                'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('customer_consultations')->insert([
                'company_id' => $companyId, 'branch_id' => $bid, 'customer_id' => $customerIds[$i],
                'therapist_id' => $staffIds[2], 'spa_session_id' => $ssId,
                'health_conditions' => $i % 3 === 0 ? 'Mild lower back pain' : 'None',
                'skin_type' => ['normal', 'dry', 'combination', 'sensitive'][$i % 4],
                'pressure_preference' => ['light', 'medium', 'firm'][$i % 3],
                'oil_preference' => ['Lavender', 'Sandalwood', 'Eucalyptus', 'Lemongrass'][$i % 4],
                'therapist_notes' => 'Client responded well to medium pressure.',
                'consulted_at' => $now->copy()->subDays($i),
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // Equipment & Maintenance
        $eqCatHair = DB::table('equipment_categories')->insertGetId(['company_id' => $companyId, 'name' => 'Hair & Styling Tools', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        $eqCatSpa = DB::table('equipment_categories')->insertGetId(['company_id' => $companyId, 'name' => 'Spa & Facial Machines', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        $eqDefs = [
            [$eqCatHair, 'Dyson Supersonic Pro Dryer', 'EQ-HDR-001', 36900],
            [$eqCatHair, 'Hydraulic Styling Chair (Italian)', 'EQ-CHR-002', 42000],
            [$eqCatSpa, 'HydraFacial MD Machine', 'EQ-HF-003', 185000],
            [$eqCatSpa, 'Steam & Ozone Facial Vaporizer', 'EQ-STM-004', 18500],
        ];
        foreach ($eqDefs as $ei => [$ecId, $eName, $aCode, $cost]) {
            $eqId = DB::table('equipments')->insertGetId([
                'company_id' => $companyId, 'branch_id' => $branchIds[$ei % count($branchIds)],
                'equipment_category_id' => $ecId, 'name' => $eName, 'asset_code' => $aCode,
                'serial_number' => 'SN' . rand(100000, 999999),
                'purchase_date' => $today->copy()->subMonths(rand(6, 20))->toDateString(),
                'purchase_cost' => $cost, 'depreciation_rate' => 15.00,
                'warranty_expiry' => $today->copy()->addMonths(rand(6, 24))->toDateString(),
                'assigned_staff_id' => $staffIds[$ei], 'status' => 'active',
                'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('equipment_maintenances')->insert([
                'equipment_id' => $eqId,
                'maintenance_date' => $today->copy()->subDays(rand(15, 60))->toDateString(),
                'cost' => rand(800, 3500),
                'vendor_name' => 'ProCare Salon Services',
                'description' => 'Routine calibration & cleaning.',
                'next_due_date' => $today->copy()->addMonths(3)->toDateString(),
                'status' => 'completed',
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // Customer Complaints
        foreach ([
            ['Wait time longer than expected', 'medium', 'resolved'],
            ['AC cooling issue in Spa Room 2', 'low', 'in_progress'],
            ['Color shade slightly darker than requested', 'high', 'open'],
        ] as $ci => [$subj, $sev, $st]) {
            DB::table('customer_complaints')->insert([
                'company_id' => $companyId, 'branch_id' => $branchIds[$ci % count($branchIds)],
                'customer_id' => $customerIds[10 + $ci], 'appointment_id' => $appointmentIds[$ci],
                'staff_id' => $staffIds[$ci], 'complaint_number' => 'CMP-2026-000' . ($ci + 1),
                'subject' => $subj, 'description' => "Customer reported: $subj during recent visit.",
                'severity' => $sev, 'status' => $st,
                'resolution_notes' => $st === 'resolved' ? 'Apologized and offered complimentary hair wash voucher.' : null,
                'resolved_by' => $st === 'resolved' ? $adminUserId : null,
                'resolved_at' => $st === 'resolved' ? $now->copy()->subDays(2) : null,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // Laundry Items & Orders
        $laundryItemIds = [];
        foreach (['Bath Towel (Large)', 'Face Towel (Small)', 'Spa Bed Sheet', 'Client Gown / Cape'] as $lName) {
            $laundryItemIds[] = DB::table('items')->insertGetId([
                'name' => $lName, 'status' => 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        for ($i = 0; $i < 4; $i++) {
            $bid = $branchIds[$i % count($branchIds)];
            $sid = $i === 2 ? $storeIds[1] : $storeIds[0];
            $loId = DB::table('laundry_orders')->insertGetId([
                'order_date' => $today->copy()->subDays($i * 4)->toDateString(),
                'remark' => 'Regular linen wash cycle',
                'total_amount' => 1200,
                'status' => $i < 2 ? 'received' : 'sent',
                'is_paid' => $i < 2 ? 1 : 0,
                'payment_status' => $i < 2 ? 'paid' : 'unpaid',
                'paid_at' => $i < 2 ? $today->copy()->subDays($i * 4)->toDateString() : null,
                'expense_id' => $i < 2 ? $expIds[0] : null,
                'store_id' => $sid, 'branch_id' => $bid,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            foreach (array_slice($laundryItemIds, 0, 2) as $liId) {
                DB::table('laundry_order_items')->insert([
                    'laundry_order_id' => $loId, 'item_id' => $liId,
                    'qty' => 20, 'price' => 30, 'total' => 600,
                    'received_qty' => $i < 2 ? 20 : 0,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        // ---------------------------------------------------------------------
        // 14. MARKETING, NOTIFICATIONS & COMMUNICATION LOGS
        // ---------------------------------------------------------------------
        $tplIds = [];
        foreach ([
            ['Diwali Glam Offer', 'whatsapp', null, 'Hi {{name}}! Get 20% OFF on all Hair & Spa packages this Diwali at Glamora. Use code FESTIVE500.'],
            ['Monthly Newsletter', 'email', 'Your Monthly Glow Guide from Glamora', 'Hello {{name}}, discover our new Hydra Glow Facial and seasonal hair spa offers.'],
            ['Appointment Reminder', 'sms', null, 'Hi {{name}}, reminder for your Glamora appointment tomorrow at {{time}}.'],
        ] as [$tName, $ch, $subj, $body]) {
            $tplIds[] = DB::table('campaign_templates')->insertGetId([
                'company_id' => $companyId, 'name' => $tName, 'channel' => $ch,
                'subject' => $subj, 'body' => $body, 'is_active' => 1,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        $campId = DB::table('campaigns')->insertGetId([
            'company_id' => $companyId, 'branch_id' => $branchIds[0], 'campaign_template_id' => $tplIds[0],
            'name' => 'Festive Season WhatsApp Blast', 'campaign_type' => 'promotional', 'channel' => 'whatsapp',
            'scheduled_at' => $now->copy()->subDays(3), 'sent_at' => $now->copy()->subDays(3),
            'status' => 'sent', 'total_recipients' => 10, 'sent_count' => 10,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        foreach (array_slice($customerIds, 0, 10) as $ci => $cid) {
            $mobile = '98295' . str_pad((string) (10001 + $ci), 5, '0', STR_PAD_LEFT);
            $cName = $customerNames[$ci][0];
            DB::table('campaign_logs')->insert([
                'campaign_id' => $campId, 'customer_id' => $cid, 'channel' => 'whatsapp',
                'recipient' => $mobile, 'rendered_message' => "Hi $cName! Get 20% OFF this Diwali at Glamora.",
                'status' => 'sent', 'sent_at' => $now->copy()->subDays(3),
                'created_at' => $now, 'updated_at' => $now,
            ]);
            if ($ci < 6) {
                DB::table('sms_logs')->insert([
                    'customer_id' => $cid, 'mobile' => $mobile,
                    'message' => "Hi $cName, thank you for visiting Glamora Salon!",
                    'type' => 'appointment_reminder', 'status' => 'sent', 'response' => 'OK',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                DB::table('whatsapp_logs')->insert([
                    'customer_id' => $cid, 'mobile' => $mobile,
                    'message' => "Hi $cName, your invoice is ready. Visit again soon!",
                    'type' => 'invoice', 'status' => 'sent', 'response' => 'delivered',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                DB::table('email_logs')->insert([
                    'customer_id' => $cid, 'email' => Str::slug($cName, '.') . '@example.com',
                    'subject' => 'Thank you for visiting Glamora',
                    'message' => "Dear $cName, we loved hosting you at Glamora Salon & Spa.",
                    'type' => 'invoice', 'status' => 'sent', 'response' => 'queued',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        foreach ([
            ['appointment_confirmed', 'whatsapp', null, 'Your appointment at Glamora on {{date}} is confirmed.'],
            ['invoice_generated', 'email', 'Your Glamora Invoice', 'Please find your invoice {{invoice_number}} attached.'],
            ['birthday_wish', 'whatsapp', null, 'Happy Birthday {{name}}! Enjoy 20% off your next visit.'],
        ] as [$ek, $ch, $subj, $body]) {
            DB::table('notification_templates')->insert([
                'company_id' => $companyId, 'event_key' => $ek, 'channel' => $ch,
                'subject' => $subj, 'body' => $body, 'is_active' => 1,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // Activity Logs
        DB::table('activity_logs')->insert([
            ['company_id' => $companyId, 'user_id' => $adminUserId, 'branch_id' => $branchIds[0], 'action' => 'seed', 'module' => 'System', 'description' => 'Full project dummy data seeded across all modules', 'ip_address' => '127.0.0.1', 'user_agent' => 'Artisan CLI', 'created_at' => $now, 'updated_at' => $now],
            ['company_id' => $companyId, 'user_id' => $adminUserId, 'branch_id' => $branchIds[1], 'action' => 'create', 'module' => 'POS', 'description' => 'Finalized GST invoice batch for Ratanada Flagship', 'ip_address' => '127.0.0.1', 'user_agent' => 'Chrome', 'created_at' => $now, 'updated_at' => $now],
        ]);

        $this->command?->info('DummyDataSeeder completed successfully! Full project dummy data populated.');
    }
}
