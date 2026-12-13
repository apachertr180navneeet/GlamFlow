<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CompanyAuthController extends Controller
{
    public function showLoginForm(string $companySlug)
    {
        $company = Company::findByLoginSlug($companySlug);
        abort_unless($company, 404, 'Company login portal not found.');

        if (Auth::check()) {
            $user = Auth::user();
            if ($user->hasRole('Admin') || (int) $user->company_id === (int) $company->id) {
                return redirect($this->redirectForUser($user));
            }
        }

        return view('company.auth.login', compact('company'));
    }

    public function login(Request $request, string $companySlug)
    {
        $company = Company::findByLoginSlug($companySlug);
        abort_unless($company, 404, 'Company login portal not found.');

        $credentials = $request->validate([
            'login' => 'required|string|max:255',
            'password' => 'required|string',
        ], [
            'login.required' => 'Please enter your email or mobile number.',
        ]);

        $raw = trim($credentials['login']);
        $digits = preg_replace('/\D+/', '', $raw);
        $last10 = strlen($digits) >= 10 ? substr($digits, -10) : $digits;

        $user = User::where(function ($q) use ($raw, $digits, $last10) {
            $q->where('email', $raw)
                ->orWhere('phone', $raw);
            if ($digits !== '') {
                $q->orWhere('phone', $digits);
            }
            if (strlen($last10) === 10) {
                $q->orWhere('phone', 'like', '%' . $last10);
            }
        })->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            $this->logAttempt($request, $company, $user?->id, 'failed', $user?->email ?? $raw);
            return back()
                ->withInput($request->only('login', 'remember'))
                ->withErrors(['login' => 'Invalid email/mobile or password.']);
        }

        if (isset($user->status) && in_array($user->status, ['inactive', 'suspended'])) {
            $this->logAttempt($request, $company, $user->id, 'failed', $user->email);
            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Your account is inactive or suspended.']);
        }

        // Only users belonging to THIS company (or global Admin) can sign in here
        if (!$user->hasRole('Admin') && (int) $user->company_id !== (int) $company->id) {
            $this->logAttempt($request, $company, $user->id, 'failed', $user->email);
            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => "This account does not belong to {$company->name}."]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        session(['active_company_id' => $company->id]);

        $this->logAttempt($request, $company, $user->id, 'success', $user->email);

        return redirect()->to($this->redirectForUser($user))
            ->with('success', "Welcome to {$company->name}, {$user->full_name}!");
    }

    private function redirectForUser(User $user): string
    {
        if ($user->hasAnyRole(['Admin', 'Company Admin', 'Branch Manager'])) {
            return route('admin.dashboard');
        }
        if ($user->hasRole('Staff')) {
            return route('staff.dashboard');
        }
        if ($user->hasRole('Customer')) {
            return route('customer.dashboard');
        }
        return route('admin.dashboard');
    }

    private function logAttempt(Request $request, Company $company, $userId, string $status, string $identifier): void
    {
        try {
            DB::table('login_histories')->insert([
                'user_id' => $userId,
                'company_id' => $company->id,
                'branch_id' => null,
                'email' => $identifier,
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
