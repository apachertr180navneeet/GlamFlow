<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Customer;
use App\Models\Company;
use App\Models\Store;
use App\Models\Branch;
use App\Models\User;
use App\Models\WhatsappLog;
use App\Models\Appointment;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Validator, Exception, DB;

class CustomerController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:view customers')->only(['index', 'show', 'ajaxSearch']);
        $this->middleware('permission:create customers')->only(['create', 'store']);
        $this->middleware('permission:edit customers')->only(['edit', 'update']);
        $this->middleware('permission:delete customers')->only('destroy');
        $this->middleware('permission:view birthday customers')->only('getBirthdayCustomers');
        $this->middleware('permission:view birthday msg logs')->only('birthdayWhatsappLogs');
        $this->middleware('permission:send birthday whatsapp')->only('storeBirthdayWhatsappLog');
    }

    private function orgDropdownData(): array
    {
        $scopedId = $this->scopedCompanyId();
        $companies = Company::when($scopedId !== null, fn($q) => $q->where('id', $scopedId))
            ->orderBy('name')
            ->get(['id', 'name', 'code']);
        $stores = Store::when($scopedId !== null, fn($q) => $q->where('company_id', $scopedId))
            ->orderBy('store_name')
            ->get(['id', 'company_id', 'store_name']);
        $branches = Branch::when($scopedId !== null, fn($q) => $q->where('company_id', $scopedId))
            ->orderBy('name')
            ->get(['id', 'company_id', 'store_id', 'name']);

        return compact('companies', 'stores', 'branches', 'scopedId');
    }

    public function index(Request $request)
    {
        $scopedId = $this->scopedCompanyId();
        $query = Customer::with(['company:id,name', 'store:id,store_name', 'branch:id,name']);

        if ($scopedId !== null) {
            $query->where('company_id', $scopedId);
        }

        if ($request->filled('search')) {
            $search = trim($request->get('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('mobile', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('gender', 'like', "%{$search}%");
            });
        }

        $customers = $query->orderBy('id', 'desc')->paginate(10)->withQueryString();
        return view('admin.customers.index', compact('customers'));
    }

    public function create()
    {
        return view('admin.customers.create', $this->orgDropdownData());
    }

    public function store(Request $request)
    {
        try {
            $scopedId = $this->scopedCompanyId();
            if ($scopedId !== null) {
                $request->merge(['company_id' => $scopedId]);
            }

            $enableLogin = $request->boolean('enable_login');
            $rules = [
                'company_id' => 'required|exists:companies,id',
                'store_id' => 'nullable|exists:stores,id',
                'branch_id' => 'nullable|exists:branches,id',
                'name' => 'required',
                'mobile' => 'required|unique:customers,mobile',
                'email' => 'nullable|email|unique:customers,email',
                'dob' => 'nullable|date',
            ];
            if ($enableLogin) {
                $rules['login_password'] = 'required|string|min:6';
            }

            $validator = Validator::make($request->all(), $rules, [
                'company_id.required' => 'Please select a company.',
                'login_password.required' => 'Please set a password to enable Customer Portal login.',
            ]);

            $validator->after(function ($v) use ($request) {
                if ($request->filled('store_id') && $request->filled('company_id')) {
                    $validStore = Store::where('id', $request->store_id)->where('company_id', $request->company_id)->exists();
                    if (!$validStore) {
                        $v->errors()->add('store_id', 'Selected store does not belong to the selected company.');
                    }
                }
                if ($request->filled('branch_id')) {
                    $bQuery = Branch::where('id', $request->branch_id);
                    if ($request->filled('company_id')) $bQuery->where('company_id', $request->company_id);
                    if ($request->filled('store_id')) $bQuery->where('store_id', $request->store_id);
                    if (!$bQuery->exists()) {
                        $v->errors()->add('branch_id', 'Selected branch does not belong to the selected store/company.');
                    }
                }
            });

            if ($validator->fails()) {
                return redirect()->back()->withInput()->withErrors($validator->errors());
            }

            $customer = Customer::create($request->except(['enable_login', 'login_password']));

            if ($enableLogin) {
                $user = $this->syncCustomerUserLogin($customer, $request->input('login_password'), true);
                $customer->user_id = $user->id;
                $customer->save();
            }

            logActivity('Created', 'Customer', "Created customer {$request->name}");
            return redirect()->route('admin.customers.index')->with('success', $enableLogin ? 'Customer created with portal login enabled.' : 'Customer created successfully');
        } catch (Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function show($id)
    {
        $customer = Customer::with(['company', 'store', 'branch', 'appointments' => function ($q) {
            $q->with(['service', 'staff', 'feedback'])->latest();
        }])->findOrFail($id);
        $this->assertCompanyAccess($customer->company_id);

        $adjustedBalances = Appointment::calculateAdjustedBalancesForAppointments($customer->appointments);

        return view('admin.customers.show', compact('customer', 'adjustedBalances'));
    }

    public function edit($id)
    {
        $customer = Customer::with('user')->findOrFail($id);
        $this->assertCompanyAccess($customer->company_id);
        return view('admin.customers.edit', array_merge(['customer' => $customer], $this->orgDropdownData()));
    }

    public function update(Request $request, $id)
    {
        try {
            $customer = Customer::with('user')->findOrFail($id);
            $this->assertCompanyAccess($customer->company_id);

            $scopedId = $this->scopedCompanyId();
            if ($scopedId !== null) {
                $request->merge(['company_id' => $scopedId]);
            }

            $enableLogin = $request->boolean('enable_login');
            $needsNewPassword = $enableLogin && !$customer->user_id;

            $validator = Validator::make($request->all(), [
                'company_id' => 'required|exists:companies,id',
                'store_id' => 'nullable|exists:stores,id',
                'branch_id' => 'nullable|exists:branches,id',
                'name' => 'required',
                'mobile' => 'required|unique:customers,mobile,' . $id,
                'email' => 'nullable|email|unique:customers,email,' . $id,
                'dob' => 'nullable|date',
                'login_password' => ($needsNewPassword ? 'required' : 'nullable') . '|string|min:6',
            ], [
                'company_id.required' => 'Please select a company.',
                'login_password.required' => 'Please set a password to create Customer Portal login.',
            ]);

            $validator->after(function ($v) use ($request) {
                if ($request->filled('store_id') && $request->filled('company_id')) {
                    $validStore = Store::where('id', $request->store_id)->where('company_id', $request->company_id)->exists();
                    if (!$validStore) {
                        $v->errors()->add('store_id', 'Selected store does not belong to the selected company.');
                    }
                }
                if ($request->filled('branch_id')) {
                    $bQuery = Branch::where('id', $request->branch_id);
                    if ($request->filled('company_id')) $bQuery->where('company_id', $request->company_id);
                    if ($request->filled('store_id')) $bQuery->where('store_id', $request->store_id);
                    if (!$bQuery->exists()) {
                        $v->errors()->add('branch_id', 'Selected branch does not belong to the selected store/company.');
                    }
                }
            });

            if ($validator->fails()) {
                return redirect()->back()->withInput()->withErrors($validator->errors());
            }

            $customer->update($request->except(['enable_login', 'login_password']));

            if ($enableLogin || $customer->user_id) {
                $user = $this->syncCustomerUserLogin($customer, $request->input('login_password'), $enableLogin);
                if (!$customer->user_id) {
                    $customer->user_id = $user->id;
                    $customer->save();
                }
            }

            logActivity('Updated', 'Customer', "Updated customer {$customer->name}");
            return redirect()->route('admin.customers.index')->with('success', 'Customer updated successfully');
        } catch (Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    private function syncCustomerUserLogin(Customer $customer, ?string $plainPassword, bool $isActive): User
    {
        $user = $customer->user_id ? User::find($customer->user_id) : null;
        $parts = explode(' ', trim($customer->name), 2);
        $firstName = $parts[0] ?? $customer->name;
        $lastName = $parts[1] ?? '';
        $fallbackEmail = 'customer.' . $customer->id . '.' . preg_replace('/\D+/', '', (string) $customer->mobile) . '@glamora.local';
        $email = $customer->email ?: ($user?->email ?: $fallbackEmail);

        if (!$user) {
            $user = new User();
            $user->role = 'user';
            $user->country = 'India';
            $user->country_code = 91;
            $user->slug = Str::slug($customer->name . '-' . $customer->id . '-' . rand(100, 999));
        }

        $user->company_id = $customer->company_id ?? auth()->user()->company_id;
        $user->store_id = $customer->store_id;
        $user->branch_id = $customer->branch_id;
        $user->first_name = $firstName;
        $user->last_name = $lastName;
        $user->full_name = $customer->name;
        $user->email = $email;
        $user->phone = $customer->mobile;
        $user->address = $customer->address;
        $user->status = $isActive ? 'active' : 'inactive';

        if (!empty($plainPassword)) {
            $user->password = Hash::make($plainPassword);
        }

        $user->save();

        $customerRole = Role::firstOrCreate(['name' => 'Customer', 'guard_name' => 'web']);
        $user->syncRoles([$customerRole]);

        return $user;
    }

    public function destroy($id)
    {
        try {
            $customer = Customer::findOrFail($id);
            $this->assertCompanyAccess($customer->company_id);
            $customer->delete();
            logActivity('Deleted', 'Customer', "Deleted customer {$customer->name}");
            return redirect()->route('admin.customers.index')->with('success', 'Customer deleted successfully');
        } catch (Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function getBirthdayCustomers()
    {
        $scopedId = $this->scopedCompanyId();
        $currentMonth = now()->month;
        $today = now()->format('m-d');
        $birthdays = Customer::when($scopedId !== null, fn($q) => $q->where('company_id', $scopedId))
            ->whereMonth('dob', $currentMonth)
            ->orderByRaw("DAY(dob) ASC")
            ->get();
        return view('admin.customers.birthdays', compact('birthdays', 'today'));
    }

    public function storeBirthdayWhatsappLog(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'customers' => 'required|array',
                'customers.*.name' => 'required|string',
                'customers.*.mobile' => 'required|string',
                'customers.*.message' => 'required|string',
            ]);

            if ($validator->fails()) {
                return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
            }

            $count = 0;
            foreach ($request->customers as $data) {
                $customer = Customer::where('mobile', $data['mobile'])->first();

                WhatsappLog::create([
                    'customer_id' => $customer ? $customer->id : null,
                    'mobile' => $data['mobile'],
                    'message' => $data['message'],
                    'type' => 'birthday',
                    'status' => 'sent',
                ]);
                $count++;
            }

            logActivity('Sent WhatsApp', 'Birthday', "Sent birthday WhatsApp to {$count} customer(s)");
            return response()->json(['success' => true, 'message' => "Message log saved for {$count} customer(s)"]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function birthdayWhatsappLogs()
    {
        $logs = WhatsappLog::with('customer')->where('type', 'birthday')->latest()->paginate(20);
        return view('admin.customers.birthday_msg_logs', compact('logs'));
    }

    public function ajaxSearch(Request $request)
    {
        $q = trim($request->get('q', ''));
        $customers = Customer::when($q, function ($query) use ($q) {
            $query->where(function($sub) use ($q) {
                $sub->where('name', 'LIKE', "%{$q}%")
                    ->orWhere('mobile', 'LIKE', "%{$q}%")
                    ->orWhere('email', 'LIKE', "%{$q}%");
            });
        })->latest()->limit(30)->get();

        return response()->json($customers->map(function ($c) {
            return [
                'id' => $c->id,
                'name' => $c->name,
                'mobile' => $c->mobile ?? '',
                'text' => $c->name . ($c->mobile ? ' (' . $c->mobile . ')' : '')
            ];
        }));
    }
}
