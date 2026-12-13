<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Company;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:view companies')->only(['index', 'show']);
        $this->middleware('permission:create companies')->only(['store']);
        $this->middleware('permission:edit companies')->only(['update', 'toggleStatus']);
        $this->middleware('permission:delete companies')->only(['destroy']);
        $this->middleware('role:Admin')->only(['manageSubscription']);
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status', '');

        $scopedCompanyId = $this->scopedCompanyId();

        $companies = Company::with('subscriptionPlan')
            ->when($scopedCompanyId !== null, fn ($q) => $q->where('id', $scopedCompanyId))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('gstin', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', fn ($q) => $q->where('is_active', (bool) $status))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $countBase = Company::query()->when($scopedCompanyId !== null, fn ($q) => $q->where('id', $scopedCompanyId));
        $totalCount = (clone $countBase)->count();
        $activeCount = (clone $countBase)->where('is_active', true)->count();
        $inactiveCount = (clone $countBase)->where('is_active', false)->count();

        $availableModules = Company::availableModules();
        $subscriptionPlans = \App\Models\SubscriptionPlan::where('is_active', true)->orderBy('price')->get();
        $companyRequests = \Illuminate\Support\Facades\DB::table('subscription_payments')
            ->leftJoin('subscription_plans', 'subscription_plans.id', '=', 'subscription_payments.subscription_plan_id')
            ->leftJoin('users', 'users.id', '=', 'subscription_payments.recorded_by')
            ->select(
                'subscription_payments.*',
                'subscription_plans.name as plan_name',
                'users.full_name as requested_by_name'
            )
            ->orderByDesc('subscription_payments.id')
            ->get()
            ->groupBy('company_id');

        return view('admin.companies.index', compact(
            'companies',
            'search',
            'status',
            'totalCount',
            'activeCount',
            'inactiveCount',
            'availableModules',
            'subscriptionPlans',
            'companyRequests'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'legal_name' => 'nullable|string|max:255',
            'code' => 'required|string|max:32|unique:companies,code',
            'business_type' => 'required|in:hair_salon,beauty_salon,barber_shop,nail_studio,spa_wellness,salon_spa',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:32',
            'address' => 'nullable|string|max:1000',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'pincode' => 'nullable|string|max:20',
            'gstin' => 'nullable|string|max:32',
            'pan' => 'nullable|string|max:20',
            'currency' => 'nullable|string|max:10',
            'currency_symbol' => 'nullable|string|max:8',
            'is_active' => 'nullable|boolean',
            'subscription_plan_id' => 'nullable|exists:subscription_plans,id',
            'subscription_starts_at' => 'nullable|date',
            'subscription_ends_at' => 'nullable|date',
            'subscription_status' => 'nullable|in:trial,active,expired,suspended',
            'enabled_modules' => 'nullable|array',
            'enabled_modules.*' => 'string',
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['currency'] = strtoupper($validated['currency'] ?? 'INR');
        $validated['currency_symbol'] = $validated['currency_symbol'] ?? '₹';
        $validated['country'] = $validated['country'] ?? 'India';
        $validated['is_active'] = $request->boolean('is_active', true);
        if (empty($validated['subscription_plan_id']) && empty($validated['subscription_ends_at'])) {
            $validated['subscription_status'] = 'trial';
            $validated['subscription_payment_status'] = 'trial';
            $validated['subscription_starts_at'] = $validated['subscription_starts_at'] ?? now()->toDateString();
            $validated['subscription_ends_at'] = now()->addDays(5)->toDateString();
        } else {
            $validated['subscription_status'] = $validated['subscription_status'] ?? 'active';
        }
        $validKeys = array_keys(Company::availableModules());
        $validated['enabled_modules'] = array_values(array_intersect($request->input('enabled_modules', []), $validKeys));
        $validated['created_by'] = $request->user()?->id;

        $company = Company::create($validated);

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'company_id' => $company->id,
            'action' => 'created',
            'module' => 'Company',
            'description' => "Created company {$company->name} ({$company->code})",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('admin.erp.companies.index')->with('success', 'Company created successfully.');
    }

    public function show(Company $company)
    {
        return response()->json($company);
    }

    public function update(Request $request, Company $company)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'legal_name' => 'nullable|string|max:255',
            'code' => 'required|string|max:32|unique:companies,code,' . $company->id,
            'business_type' => 'required|in:hair_salon,beauty_salon,barber_shop,nail_studio,spa_wellness,salon_spa',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:32',
            'address' => 'nullable|string|max:1000',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'pincode' => 'nullable|string|max:20',
            'gstin' => 'nullable|string|max:32',
            'pan' => 'nullable|string|max:20',
            'currency' => 'nullable|string|max:10',
            'currency_symbol' => 'nullable|string|max:8',
            'is_active' => 'nullable|boolean',
            'subscription_plan_id' => 'nullable|exists:subscription_plans,id',
            'subscription_starts_at' => 'nullable|date',
            'subscription_ends_at' => 'nullable|date',
            'subscription_status' => 'nullable|in:trial,active,expired,suspended',
            'enabled_modules' => 'nullable|array',
            'enabled_modules.*' => 'string',
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['subscription_status'] = $validated['subscription_status'] ?? ($company->subscription_status ?: 'active');
        $validKeys = array_keys(Company::availableModules());
        $validated['enabled_modules'] = array_values(array_intersect($request->input('enabled_modules', []), $validKeys));
        $validated['updated_by'] = $request->user()?->id;

        $company->update($validated);

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'company_id' => $company->id,
            'action' => 'updated',
            'module' => 'Company',
            'description' => "Updated company {$company->name} ({$company->code})",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('admin.erp.companies.index')->with('success', 'Company updated successfully.');
    }

    /**
     * Global Admin only: Start, Trial, or Renew a company subscription and record payment status.
     */
    public function manageSubscription(Request $request, Company $company)
    {
        $validated = $request->validate([
            'action_type' => 'required|in:trial,start,renew',
            'trial_days' => 'nullable|integer|min:1|max:365',
            'subscription_plan_id' => 'required|exists:subscription_plans,id',
            'subscription_starts_at' => 'required|date',
            'subscription_ends_at' => 'required|date|after_or_equal:subscription_starts_at',
            'subscription_payment_status' => 'required|in:paid,pending,unpaid,trial',
            'amount' => 'nullable|numeric|min:0',
            'payment_mode' => 'nullable|string|max:30',
            'reference_no' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
            'sync_modules' => 'nullable|boolean',
        ]);

        $plan = \App\Models\SubscriptionPlan::findOrFail($validated['subscription_plan_id']);
        $isTrial = $validated['action_type'] === 'trial';
        $amount = $isTrial ? 0 : (float) ($validated['amount'] ?? $plan->price);
        $payStatus = $isTrial ? 'trial' : $validated['subscription_payment_status'];

        $updateData = [
            'subscription_plan_id' => $plan->id,
            'subscription_starts_at' => $validated['subscription_starts_at'],
            'subscription_ends_at' => $validated['subscription_ends_at'],
            'subscription_status' => $isTrial ? 'trial' : 'active',
            'subscription_payment_status' => $payStatus,
            'last_payment_amount' => $amount,
            'last_payment_date' => $payStatus === 'paid' ? now()->toDateString() : $company->last_payment_date,
            'updated_by' => $request->user()?->id,
        ];

        if ($request->boolean('sync_modules', true) && is_array($plan->modules)) {
            $updateData['enabled_modules'] = $plan->modules;
        }

        $company->update($updateData);

        \Illuminate\Support\Facades\DB::table('subscription_payments')->insert([
            'company_id' => $company->id,
            'subscription_plan_id' => $plan->id,
            'action_type' => $validated['action_type'],
            'amount' => $amount,
            'payment_mode' => $isTrial ? null : ($validated['payment_mode'] ?? null),
            'payment_status' => $payStatus,
            'reference_no' => $validated['reference_no'] ?? null,
            'period_start' => $validated['subscription_starts_at'],
            'period_end' => $validated['subscription_ends_at'],
            'notes' => $validated['notes'] ?? null,
            'recorded_by' => $request->user()?->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('admin.erp.companies.index')
            ->with('success', "Subscription ({$plan->name} — " . strtoupper($validated['action_type']) . ") saved for {$company->name}.");
    }

    public function toggleStatus(Company $company)
    {
        $company->update(['is_active' => !$company->is_active]);

        return response()->json([
            'success' => true,
            'is_active' => $company->is_active,
            'message' => 'Company status updated.',
        ]);
    }

    public function destroy(Request $request, Company $company)
    {
        $name = $company->name;
        $company->delete();

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'company_id' => $company->id,
            'action' => 'deleted',
            'module' => 'Company',
            'description' => "Deleted company {$name}",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('admin.erp.companies.index')->with('success', 'Company deleted successfully.');
    }
}
