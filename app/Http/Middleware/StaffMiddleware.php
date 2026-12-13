<?php

namespace App\Http\Middleware;

use App\Models\Staff;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StaffMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            return redirect()->route('staff.login');
        }

        $user = auth()->user();

        if (isset($user->status) && in_array($user->status, ['inactive', 'suspended'])) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('staff.login')->with('error', 'Your account is inactive.');
        }

        // Strict portal isolation: only Staff role allowed in /staff/*
        if (!$user->hasRole('Staff')) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('staff.login')->with('error', 'Access denied. Please sign in with a Staff account.');
        }

        $staff = Staff::where('user_id', $user->id)->where('status', 1)->first();
        if (!$staff) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('staff.login')->with('error', 'No active staff profile is linked to this account.');
        }

        $request->attributes->set('staff', $staff);

        return $next($request);
    }
}
