<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CustomerAuthController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check() && Auth::user()->hasRole('Customer') && Customer::where('user_id', Auth::id())->exists()) {
            return redirect()->route('customer.dashboard');
        }

        return view('customer.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'phone' => 'required|string|max:20',
            'password' => 'required|string',
        ], [
            'phone.required' => 'Please enter your registered mobile number.',
        ]);

        $rawPhone = trim($credentials['phone']);
        $digitsOnly = preg_replace('/\D+/', '', $rawPhone);
        $last10 = strlen($digitsOnly) >= 10 ? substr($digitsOnly, -10) : $digitsOnly;

        $customer = Customer::whereNotNull('user_id')
            ->where(function ($q) use ($rawPhone, $digitsOnly, $last10) {
                $q->where('mobile', $rawPhone)
                    ->orWhere('mobile', $digitsOnly);
                if (strlen($last10) === 10) {
                    $q->orWhere('mobile', 'like', '%' . $last10);
                }
            })
            ->first();

        $user = $customer ? User::find($customer->user_id) : User::where(function ($q) use ($rawPhone, $digitsOnly, $last10) {
            $q->where('phone', $rawPhone)
                ->orWhere('phone', $digitsOnly);
            if (strlen($last10) === 10) {
                $q->orWhere('phone', 'like', '%' . $last10);
            }
        })->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            $this->logAttempt($request, $user?->id, $user?->company_id, $user?->branch_id, 'failed', $user?->email ?? $rawPhone);
            return back()
                ->withInput($request->only('phone', 'remember'))
                ->withErrors(['phone' => 'Invalid mobile number or password.']);
        }

        if (isset($user->status) && in_array($user->status, ['inactive', 'suspended'])) {
            $this->logAttempt($request, $user->id, $user->company_id, $user->branch_id, 'failed', $user->email);
            return back()
                ->withInput($request->only('phone'))
                ->withErrors(['phone' => 'Your account is inactive or suspended. Please contact the salon.']);
        }

        if (!$user->hasRole('Customer')) {
            $this->logAttempt($request, $user->id, $user->company_id, $user->branch_id, 'failed', $user->email);
            return back()
                ->withInput($request->only('phone'))
                ->withErrors(['phone' => 'Access denied. Only Customer accounts can sign in here.']);
        }

        $customer = $customer ?: Customer::where('user_id', $user->id)->first();
        if (!$customer) {
            $this->logAttempt($request, $user->id, $user->company_id, $user->branch_id, 'failed', $user->email);
            return back()
                ->withInput($request->only('phone'))
                ->withErrors(['phone' => 'No customer profile is linked to this mobile number.']);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $this->logAttempt($request, $user->id, $customer->company_id ?? $user->company_id, $customer->branch_id ?? $user->branch_id, 'success', $user->email);

        return redirect()->intended(route('customer.dashboard'))
            ->with('success', 'Welcome back, ' . $customer->name . '!');
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            DB::table('login_histories')
                ->where('user_id', Auth::id())
                ->whereNull('logged_out_at')
                ->latest('id')
                ->limit(1)
                ->update(['logged_out_at' => now()]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('customer.login')->with('success', 'You have been signed out.');
    }

    private function logAttempt(Request $request, $userId, $companyId, $branchId, string $status, ?string $identifier = null): void
    {
        try {
            DB::table('login_histories')->insert([
                'user_id' => $userId,
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'email' => $identifier ?? $request->input('phone'),
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 1000),
                'device_type' => str_contains(strtolower((string) $request->userAgent()), 'mobile') ? 'mobile' : 'desktop',
                'status' => $status,
                'logged_in_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Do not block login
        }
    }
}
