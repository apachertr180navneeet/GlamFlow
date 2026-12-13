<?php

namespace App\Http\Middleware;

use App\Models\Customer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CustomerMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            return redirect()->route('customer.login');
        }

        $user = auth()->user();

        if (isset($user->status) && in_array($user->status, ['inactive', 'suspended'])) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('customer.login')->with('error', 'Your account is inactive.');
        }

        // Strict portal isolation: only Customer role allowed in /customer/*
        if (!$user->hasRole('Customer')) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('customer.login')->with('error', 'Access denied. Please sign in with a Customer account.');
        }

        $customer = Customer::where('user_id', $user->id)->first();
        if (!$customer) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('customer.login')->with('error', 'No customer profile is linked to this account.');
        }

        $request->attributes->set('customer', $customer);

        return $next($request);
    }
}
