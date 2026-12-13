<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SubscriptionPlanController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:Admin')->except(['requestRenewal']);
    }

    public function requestRenewal(Request $request)
    {
        $user = $request->user();
        if (!$user || !$user->company_id) {
            return back()->with('error', 'No company linked to your account.');
        }

        $validated = $request->validate([
            'subscription_plan_id' => 'required|exists:subscription_plans,id',
            'notes' => 'nullable|string|max:500',
        ]);

        $plan = SubscriptionPlan::findOrFail($validated['subscription_plan_id']);
        $company = Company::findOrFail($user->company_id);

        \Illuminate\Support\Facades\DB::table('subscription_payments')->insert([
            'company_id' => $company->id,
            'subscription_plan_id' => $plan->id,
            'action_type' => 'renew',
            'amount' => (float) $plan->price,
            'payment_mode' => null,
            'payment_status' => 'pending',
            'reference_no' => null,
            'period_start' => now()->toDateString(),
            'period_end' => now()->addDays((int) $plan->duration_days)->toDateString(),
            'notes' => $validated['notes'] ?? "Renewal requested by {$user->full_name}",
            'recorded_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $company->update(['subscription_payment_status' => 'pending']);

        \App\Models\ActivityLog::create([
            'user_id' => $user->id,
            'company_id' => $company->id,
            'action' => 'renewal_requested',
            'module' => 'Subscription',
            'description' => "{$company->name} requested renewal for {$plan->name} (₹" . number_format((float) $plan->price, 0) . ")",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('admin.dashboard')
            ->with('success', "Renewal request for {$plan->name} has been sent to the Admin. Payment status is marked as Pending.");
    }

    public function index()
    {
        $plans = SubscriptionPlan::withCount('companies')->orderBy('price')->get();
        $availableModules = Company::availableModules();
        return view('admin.subscriptions.index', compact('plans', 'availableModules'));
    }

    public function store(Request $request)
    {
        $data = $this->validatePlan($request);
        $data['slug'] = Str::slug($data['name']);
        $baseSlug = $data['slug'];
        $i = 1;
        while (SubscriptionPlan::where('slug', $data['slug'])->exists()) {
            $data['slug'] = $baseSlug . '-' . $i++;
        }

        SubscriptionPlan::create($data);

        return redirect()->route('admin.subscriptions.index')
            ->with('success', 'Subscription plan created successfully.');
    }

    public function update(Request $request, SubscriptionPlan $subscription)
    {
        $data = $this->validatePlan($request);
        $subscription->update($data);

        return redirect()->route('admin.subscriptions.index')
            ->with('success', 'Subscription plan updated successfully.');
    }

    public function destroy(SubscriptionPlan $subscription)
    {
        $subscription->delete();
        return redirect()->route('admin.subscriptions.index')
            ->with('success', 'Subscription plan deleted successfully.');
    }

    private function validatePlan(Request $request): array
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:500',
            'price' => 'required|numeric|min:0',
            'billing_cycle' => 'required|in:monthly,quarterly,yearly',
            'duration_days' => 'required|integer|min:1',
            'max_branches' => 'nullable|integer|min:1',
            'max_staff' => 'nullable|integer|min:1',
            'modules' => 'nullable|array',
            'modules.*' => 'string',
            'is_active' => 'nullable|boolean',
        ]);

        $validKeys = array_keys(Company::availableModules());
        $validated['modules'] = array_values(array_intersect($request->input('modules', []), $validKeys));
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['max_branches'] = $request->filled('max_branches') ? (int) $request->max_branches : null;
        $validated['max_staff'] = $request->filled('max_staff') ? (int) $request->max_staff : null;

        return $validated;
    }
}
