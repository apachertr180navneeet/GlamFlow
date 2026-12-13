<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Staff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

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
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $remember = $request->boolean('remember');

        if (!Auth::attempt($credentials, $remember)) {
            $this->logAttempt($request, null, null, null, 'failed');
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'Invalid email or password.']);
        }

        $user = Auth::user();

        if (isset($user->status) && in_array($user->status, ['inactive', 'suspended'])) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $this->logAttempt($request, $user->id, $user->company_id, $user->branch_id, 'failed');
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Your account is inactive or suspended. Please contact admin.']);
        }

        $staff = Staff::where('user_id', $user->id)->where('status', 1)->first();
        if (!$staff) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $this->logAttempt($request, $user->id, $user->company_id, $user->branch_id, 'failed');
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'This account is not linked to an active staff profile.']);
        }

        $request->session()->regenerate();
        $this->logAttempt($request, $user->id, $staff->company_id ?? $user->company_id, $staff->branch_id ?? $user->branch_id, 'success');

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

    private function logAttempt(Request $request, $userId, $companyId, $branchId, string $status): void
    {
        try {
            DB::table('login_histories')->insert([
                'user_id' => $userId,
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'email' => $request->input('email'),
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
