<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class StaffAuthController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check() && Staff::where('user_id', Auth::id())->where('status', 1)->exists()) {
            return redirect()->route('staff.dashboard');
        }

        return view('staff.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'phone' => 'required|string|max:20',
            'password' => 'required|string',
        ], [
            'phone.required' => 'Please enter your mobile number.',
        ]);

        $rawPhone = trim($credentials['phone']);
        $digitsOnly = preg_replace('/\D+/', '', $rawPhone);
        $last10 = strlen($digitsOnly) >= 10 ? substr($digitsOnly, -10) : $digitsOnly;

        // Look up staff by phone (exact or last 10 digits) and fallback to users.phone
        $staff = Staff::where('status', 1)
            ->where(function ($q) use ($rawPhone, $digitsOnly, $last10) {
                $q->where('phone', $rawPhone)
                    ->orWhere('phone', $digitsOnly);
                if (strlen($last10) === 10) {
                    $q->orWhere('phone', 'like', '%' . $last10);
                }
            })
            ->whereNotNull('user_id')
            ->first();

        $user = $staff ? User::find($staff->user_id) : User::where(function ($q) use ($rawPhone, $digitsOnly, $last10) {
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
                ->withErrors(['phone' => 'Your account is inactive or suspended. Please contact admin.']);
        }

        if (!$user->hasRole('Staff')) {
            $this->logAttempt($request, $user->id, $user->company_id, $user->branch_id, 'failed', $user->email);
            return back()
                ->withInput($request->only('phone'))
                ->withErrors(['phone' => 'Access denied. Only Staff accounts can sign in here.']);
        }

        $staff = $staff ?: Staff::where('user_id', $user->id)->where('status', 1)->first();
        if (!$staff) {
            $this->logAttempt($request, $user->id, $user->company_id, $user->branch_id, 'failed', $user->email);
            return back()
                ->withInput($request->only('phone'))
                ->withErrors(['phone' => 'This mobile number is not linked to an active staff profile.']);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $this->logAttempt($request, $user->id, $staff->company_id ?? $user->company_id, $staff->branch_id ?? $user->branch_id, 'success', $user->email);

        return redirect()->intended(route('staff.dashboard'))
            ->with('success', 'Welcome back, ' . $staff->full_name . '!');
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

        return redirect()->route('staff.login')->with('success', 'You have been signed out.');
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
            // Do not block login if login_histories logging fails
        }
    }
}
