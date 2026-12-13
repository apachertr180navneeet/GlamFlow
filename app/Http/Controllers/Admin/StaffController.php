<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Staff;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Validator, Exception, File;

class StaffController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:view staffs')->only(['index', 'show']);
        $this->middleware('permission:create staffs')->only(['create', 'store']);
        $this->middleware('permission:edit staffs')->only(['edit', 'update', 'toggleStatus']);
        $this->middleware('permission:delete staffs')->only('destroy');
    }

    public function index()
    {
        $storeId = auth()->user()->store_id;
        $isAdmin = auth()->user()->hasRole('Admin');

        $staffs = Staff::with(['store', 'user'])
            ->when($storeId && !$isAdmin, fn($q) => $q->where('store_id', $storeId))
            ->latest()->paginate(10);

        return view('admin.staffs.index', compact('staffs'));
    }

    public function create()
    {
        $stores = Store::where('status', true)->get();
        return view('admin.staffs.create', compact('stores'));
    }

    public function store(Request $request)
    {
        try {
            $enableLogin = $request->boolean('enable_login');
            $rules = [
                'store_id' => 'required|exists:stores,id',
                'first_name' => 'required',
                'last_name' => 'nullable',
                'email' => 'nullable|email|unique:staffs,email',
                'phone' => ($enableLogin ? 'required' : 'nullable') . '|unique:staffs,phone',
                'salary' => 'nullable|numeric',
            ];
            if ($enableLogin) {
                $rules['login_password'] = 'required|string|min:6';
            }

            $validator = Validator::make($request->all(), $rules, [
                'phone.required' => 'Mobile number is required to enable Staff Portal login.',
                'login_password.required' => 'Please set a password for Staff Portal login.',
            ]);

            if ($validator->fails()) {
                return redirect()->back()->withInput()->withErrors($validator->errors());
            }

            $data = $request->except(['enable_login', 'login_password']);
            $data['store_id'] = $request->store_id ?? auth()->user()->store_id;
            $data['status'] = true;

            if ($request->file('id_proof')) {
                $file = $request->file('id_proof');
                $filename = time() . '_id_' . $file->getClientOriginalName();
                $file->move(public_path('uploads'), $filename);
                $data['id_proof'] = asset('uploads/' . $filename);
            }

            if ($request->file('qualification_doc')) {
                $file = $request->file('qualification_doc');
                $filename = time() . '_qual_' . $file->getClientOriginalName();
                $file->move(public_path('uploads'), $filename);
                $data['qualification_doc'] = asset('uploads/' . $filename);
            }

            $staff = Staff::create($data);

            if ($enableLogin) {
                $user = $this->syncStaffUserLogin($staff, $request->input('login_password'), true);
                $staff->user_id = $user->id;
                $staff->save();
            }

            logActivity('Created', 'Staff', "Created staff {$staff->full_name}");
            return redirect()->route('admin.staffs.index')->with('success', $enableLogin ? 'Staff created with portal login enabled.' : 'Staff created successfully');
        } catch (Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function edit($id)
    {
        $staff = Staff::with('user')->findOrFail($id);
        $stores = Store::where('status', true)->get();
        return view('admin.staffs.edit', compact('staff', 'stores'));
    }

    public function update(Request $request, $id)
    {
        try {
            $staff = Staff::with('user')->findOrFail($id);
            $enableLogin = $request->boolean('enable_login');
            $needsNewPassword = $enableLogin && !$staff->user_id;

            $rules = [
                'store_id' => 'required|exists:stores,id',
                'first_name' => 'required',
                'last_name' => 'nullable',
                'email' => 'nullable|email|unique:staffs,email,' . $id,
                'phone' => ($enableLogin ? 'required' : 'nullable') . '|unique:staffs,phone,' . $id,
                'salary' => 'nullable|numeric',
                'login_password' => ($needsNewPassword ? 'required' : 'nullable') . '|string|min:6',
            ];

            $validator = Validator::make($request->all(), $rules, [
                'phone.required' => 'Mobile number is required to enable Staff Portal login.',
                'login_password.required' => 'Please set a password to create Staff Portal login.',
            ]);

            if ($validator->fails()) {
                return redirect()->back()->withInput()->withErrors($validator->errors());
            }

            $data = $request->except(['enable_login', 'login_password']);
            $data['status'] = $staff->status;

            if ($request->file('id_proof')) {
                if ($staff->id_proof && File::exists(public_path(str_replace(url('/'), '', $staff->id_proof)))) {
                    File::delete(public_path(str_replace(url('/'), '', $staff->id_proof)));
                }
                $file = $request->file('id_proof');
                $filename = time() . '_id_' . $file->getClientOriginalName();
                $file->move(public_path('uploads'), $filename);
                $data['id_proof'] = asset('uploads/' . $filename);
            }

            if ($request->file('qualification_doc')) {
                if ($staff->qualification_doc && File::exists(public_path(str_replace(url('/'), '', $staff->qualification_doc)))) {
                    File::delete(public_path(str_replace(url('/'), '', $staff->qualification_doc)));
                }
                $file = $request->file('qualification_doc');
                $filename = time() . '_qual_' . $file->getClientOriginalName();
                $file->move(public_path('uploads'), $filename);
                $data['qualification_doc'] = asset('uploads/' . $filename);
            }

            $staff->update($data);

            if ($enableLogin || $staff->user_id) {
                $user = $this->syncStaffUserLogin($staff, $request->input('login_password'), $enableLogin && (bool) $staff->status);
                if (!$staff->user_id) {
                    $staff->user_id = $user->id;
                    $staff->save();
                }
            }

            logActivity('Updated', 'Staff', "Updated staff {$staff->full_name}");
            return redirect()->route('admin.staffs.index')->with('success', 'Staff updated successfully');
        } catch (Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function toggleStatus($id)
    {
        try {
            $staff = Staff::with('user')->findOrFail($id);
            $staff->status = !$staff->status;
            $staff->save();

            if ($staff->user) {
                $staff->user->status = $staff->status ? 'active' : 'inactive';
                $staff->user->save();
            }

            logActivity('Updated', 'Staff', "Toggled status of staff {$staff->full_name}");
            return response()->json(['success' => true, 'status' => $staff->status, 'message' => 'Status updated successfully']);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    private function syncStaffUserLogin(Staff $staff, ?string $plainPassword, bool $isActive): User
    {
        $user = $staff->user_id ? User::find($staff->user_id) : null;
        $fullName = trim($staff->first_name . ' ' . $staff->last_name);
        $fallbackEmail = 'staff.' . $staff->id . '.' . preg_replace('/\D+/', '', (string) $staff->phone) . '@glamora.local';
        $email = $staff->email ?: ($user?->email ?: $fallbackEmail);

        if (!$user) {
            $user = new User();
            $user->role = 'user';
            $user->country = 'India';
            $user->country_code = 91;
            $user->slug = Str::slug($fullName . '-' . $staff->id . '-' . rand(100, 999));
        }

        $user->company_id = $staff->company_id ?? auth()->user()->company_id;
        $user->store_id = $staff->store_id;
        $user->branch_id = $staff->branch_id;
        $user->first_name = $staff->first_name;
        $user->last_name = $staff->last_name ?? '';
        $user->full_name = $fullName;
        $user->email = $email;
        $user->phone = $staff->phone;
        $user->address = $staff->address;
        $user->status = $isActive ? 'active' : 'inactive';

        if (!empty($plainPassword)) {
            $user->password = Hash::make($plainPassword);
        }

        $user->save();

        if ($user->roles()->count() === 0 && class_exists(\Spatie\Permission\Models\Role::class)) {
            $staffRole = \Spatie\Permission\Models\Role::firstOrCreate([
                'name' => 'Staff',
                'guard_name' => 'web',
            ]);
            $user->assignRole($staffRole);
        }

        return $user;
    }

    public function destroy($id)
    {
        try {
            $staff = Staff::findOrFail($id);
            $staff->delete();
            logActivity('Deleted', 'Staff', "Deleted staff {$staff->full_name}");
            if (request()->ajax()) {
                return response()->json(['success' => true, 'message' => 'Staff deleted successfully']);
            }
            return redirect()->route('admin.staffs.index')->with('success', 'Staff deleted successfully');
        } catch (Exception $e) {
            if (request()->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
