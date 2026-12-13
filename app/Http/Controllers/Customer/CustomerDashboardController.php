<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CustomerDashboardController extends Controller
{
    private function currentCustomer(Request $request): Customer
    {
        return $request->attributes->get('customer')
            ?? Customer::where('user_id', auth()->id())->firstOrFail();
    }

    public function index(Request $request)
    {
        $customer = $this->currentCustomer($request);

        $upcomingAppointments = Appointment::with(['service', 'staff', 'branch'])
            ->where('customer_id', $customer->id)
            ->whereDate('appointment_date', '>=', today())
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->orderBy('appointment_date')
            ->limit(5)
            ->get();

        $totalVisits = Appointment::where('customer_id', $customer->id)->where('status', 'completed')->count();
        $recentInvoices = Invoice::with('branch')
            ->where('customer_id', $customer->id)
            ->latest('id')
            ->limit(5)
            ->get();

        $wallet = DB::table('customer_wallets')->where('customer_id', $customer->id)->first();
        $walletBalance = (float) ($wallet->balance ?? 0);

        $activeMemberships = DB::table('memberships')
            ->leftJoin('membership_plans', 'membership_plans.id', '=', 'memberships.membership_plan_id')
            ->where('memberships.customer_id', $customer->id)
            ->where('memberships.status', 'active')
            ->select('memberships.*', 'membership_plans.name as plan_name')
            ->get();

        $activePackages = DB::table('customer_packages')
            ->where('customer_id', $customer->id)
            ->where('status', 'active')
            ->get();

        return view('customer.dashboard', compact(
            'customer',
            'upcomingAppointments',
            'totalVisits',
            'recentInvoices',
            'walletBalance',
            'activeMemberships',
            'activePackages'
        ));
    }

    public function appointments(Request $request)
    {
        $customer = $this->currentCustomer($request);
        $appointments = Appointment::with(['service', 'staff', 'branch'])
            ->where('customer_id', $customer->id)
            ->orderByDesc('appointment_date')
            ->paginate(15);

        return view('customer.appointments', compact('customer', 'appointments'));
    }

    public function invoices(Request $request)
    {
        $customer = $this->currentCustomer($request);
        $invoices = Invoice::with('branch')
            ->where('customer_id', $customer->id)
            ->latest('id')
            ->paginate(15);

        return view('customer.invoices', compact('customer', 'invoices'));
    }

    public function downloadInvoicePdf(Request $request, Invoice $invoice)
    {
        $customer = $this->currentCustomer($request);
        abort_unless((int) $invoice->customer_id === (int) $customer->id, 403);

        $invoice->load(['items', 'payments', 'customer', 'branch', 'company']);
        $pdf = Pdf::loadView('admin.pos.invoice-pdf', compact('invoice'));
        return $pdf->download($invoice->invoice_number . '.pdf');
    }

    public function memberships(Request $request)
    {
        $customer = $this->currentCustomer($request);

        $memberships = DB::table('memberships')
            ->leftJoin('membership_plans', 'membership_plans.id', '=', 'memberships.membership_plan_id')
            ->where('memberships.customer_id', $customer->id)
            ->select('memberships.*', 'membership_plans.name as plan_name')
            ->orderByDesc('memberships.id')
            ->get();

        $packages = DB::table('customer_packages')
            ->where('customer_id', $customer->id)
            ->orderByDesc('id')
            ->get();

        return view('customer.memberships', compact('customer', 'memberships', 'packages'));
    }

    public function wallet(Request $request)
    {
        $customer = $this->currentCustomer($request);

        $wallet = DB::table('customer_wallets')->where('customer_id', $customer->id)->first();
        $walletTransactions = $wallet
            ? DB::table('wallet_transactions')->where('customer_wallet_id', $wallet->id)->orderByDesc('id')->paginate(15)
            : collect();

        $loyaltyTransactions = DB::table('loyalty_transactions')
            ->where('customer_id', $customer->id)
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        return view('customer.wallet', compact('customer', 'wallet', 'walletTransactions', 'loyaltyTransactions'));
    }

    public function profile(Request $request)
    {
        $customer = $this->currentCustomer($request);
        return view('customer.profile', compact('customer'));
    }

    public function updateProfile(Request $request)
    {
        $customer = $this->currentCustomer($request);
        $user = auth()->user();

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
            'dob' => 'nullable|date',
            'anniversary_date' => 'nullable|date',
            'allergies' => 'nullable|string|max:500',
            'preferences' => 'nullable|string|max:500',
        ]);

        $customer->update($data);
        $user->update([
            'full_name' => $data['name'],
            'first_name' => explode(' ', $data['name'])[0] ?? $data['name'],
            'email' => $data['email'] ?: $user->email,
            'address' => $data['address'] ?? $user->address,
        ]);

        return back()->with('success', 'Profile updated successfully.');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $user = auth()->user();
        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $user->update(['password' => Hash::make($request->password)]);

        return back()->with('success', 'Password changed successfully.');
    }
}
