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
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status', '');

        $scopedCompanyId = $this->scopedCompanyId();

        $companies = Company::query()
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

        return view('admin.companies.index', compact(
            'companies',
            'search',
            'status',
            'totalCount',
            'activeCount',
            'inactiveCount',
            'availableModules'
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
            'enabled_modules' => 'nullable|array',
            'enabled_modules.*' => 'string',
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['currency'] = strtoupper($validated['currency'] ?? 'INR');
        $validated['currency_symbol'] = $validated['currency_symbol'] ?? '₹';
        $validated['country'] = $validated['country'] ?? 'India';
        $validated['is_active'] = $request->boolean('is_active', true);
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
            'enabled_modules' => 'nullable|array',
            'enabled_modules.*' => 'string',
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['is_active'] = $request->boolean('is_active', true);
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
