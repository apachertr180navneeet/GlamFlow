<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            return redirect()->route('admin.login');
        }

        $user = auth()->user();

        // Check if account status is inactive or suspended
        if (isset($user->status) && in_array($user->status, ['inactive', 'suspended'])) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('admin.login')->with('error', 'Your account is inactive.');
        }

        // Strict portal isolation: only Admin, Company Admin, and Branch Manager may access /admin/*
        if (!$user->hasAnyRole(['Admin', 'Company Admin', 'Branch Manager'])) {
            $redirectRoute = $user->hasRole('Customer')
                ? 'customer.login'
                : ($user->hasRole('Staff') ? 'staff.login' : 'admin.login');

            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route($redirectRoute)->with('error', 'You do not have permission to access the Admin portal.');
        }

        // Enforce active company subscription for non-global Admin users:
        // If expired, allow them to log in and view Dashboard (read-only alert),
        // while blocking all other routes and write actions until renewed by Admin.
        if (!$user->hasRole('Admin') && $user->company_id) {
            $company = \App\Models\Company::find($user->company_id);
            if ($company && !$company->isSubscriptionActive()) {
                $allowedRoutes = [
                    'admin.dashboard',
                    'admin.logout',
                    'admin.profile',
                    'admin.change.password',
                    'admin.subscription.request-renewal',
                ];
                $currentRoute = $request->route()?->getName();
                $isWrite = !$request->isMethod('GET') && !$request->isMethod('HEAD');

                if (($isWrite && $currentRoute !== 'admin.subscription.request-renewal') || !in_array($currentRoute, $allowedRoutes, true)) {
                    if ($request->expectsJson() || $request->ajax()) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Your company subscription has expired. Please contact Admin to renew.',
                        ], 403);
                    }
                    return redirect()->route('admin.dashboard')
                        ->with('error', 'Your company subscription has expired. You can view your dashboard only — please contact Admin to renew.');
                }
            }
        }

        return $next($request);
    }
}
