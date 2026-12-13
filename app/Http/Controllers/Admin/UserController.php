<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Hash, Validator, Exception, DB;

class UserController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:view users')->only(['index', 'show']);
        $this->middleware('permission:create users')->only(['create', 'store']);
        $this->middleware('permission:edit users')->only(['edit', 'update']);
        $this->middleware('permission:delete users')->only('destroy');
    }

    public function index()
    {
        $scopedCompanyId = $this->scopedCompanyId();
        $base = User::query()->when($scopedCompanyId !== null, fn ($q) => $q->where('company_id', $scopedCompanyId));

        $users = (clone $base)->with(['roles', 'company', 'store', 'branch'])->latest()->paginate(15);
        $stats = [
            'total' => (clone $base)->count(),
            'active' => (clone $base)->where('status', 'active')->count(),
            'admins' => (clone $base)->role(['Admin', 'Company Admin', 'Branch Manager'])->count(),
            'portal' => (clone $base)->role(['Staff', 'Customer'])->count(),
        ];
        return view('admin.users.index', compact('users', 'stats'));
    }

    public function create()
    {
        $roles = Role::with('permissions')->get();
        $companies = \App\Models\Company::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $stores = \App\Models\Store::where('status', true)->orderBy('store_name')->get(['id', 'company_id', 'store_name']);
        $branches = \App\Models\Branch::where('status', true)->orderBy('name')->get(['id', 'company_id', 'store_id', 'name']);
        $groupedPermissions = $this->groupedPermissions();
        $rolePermissionsMap = $roles->mapWithKeys(fn($r) => [$r->name => $r->permissions->pluck('name')->values()->all()]);
        $userDirectPermissions = [];
        return view('admin.users.create', compact('roles', 'companies', 'stores', 'branches', 'groupedPermissions', 'rolePermissionsMap', 'userDirectPermissions'));
    }

    public function store(Request $request)
    {
        try {
            $roleName = strtolower(trim((string) $request->role));
            $isAdminRole = $roleName === 'admin';
            $isCompanyAdmin = $roleName === 'company admin';
            $companyRule = $isAdminRole ? 'nullable' : 'required';
            $storeBranchRule = ($isAdminRole || $isCompanyAdmin) ? 'nullable' : 'required';

            $validator = Validator::make($request->all(), [
                'company_id' => $companyRule . '|exists:companies,id',
                'store_id' => $storeBranchRule . '|exists:stores,id',
                'branch_id' => $storeBranchRule . '|exists:branches,id',
                'first_name' => 'required',
                'last_name' => 'required',
                'email' => 'required|email|unique:users,email',
                'phone' => 'required|unique:users,phone',
                'password' => 'required|min:6',
                'role' => 'required',
            ]);

            if ($validator->fails()) {
                return redirect()->back()->withInput()->withErrors($validator->errors());
            }

            DB::beginTransaction();
            $user = User::create([
                'company_id' => $request->company_id ?: null,
                'store_id' => $request->store_id ?: null,
                'branch_id' => $request->branch_id ?: null,
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
                'full_name' => $request->first_name . ' ' . $request->last_name,
                'slug' => \Str::slug($request->first_name . '-' . $request->last_name),
                'email' => $request->email,
                'phone' => $request->phone,
                'country' => $request->country ?? '',
                'password' => Hash::make($request->password),
                'status' => $request->status ?? 'active',
            ]);
            $user->assignRole($request->role);
            if ($request->boolean('customize_permissions')) {
                $user->syncPermissions($request->input('permissions', []));
            }
            DB::commit();

            logActivity('Created', 'User', "Created user {$user->full_name}");
            return redirect()->route('admin.users.index')->with('success', 'User created successfully');
        } catch (Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function edit($id)
    {
        $user = User::with(['roles', 'permissions'])->findOrFail($id);
        $roles = Role::with('permissions')->get();
        $companies = \App\Models\Company::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $stores = \App\Models\Store::where('status', true)->orderBy('store_name')->get(['id', 'company_id', 'store_name']);
        $branches = \App\Models\Branch::where('status', true)->orderBy('name')->get(['id', 'company_id', 'store_id', 'name']);
        $groupedPermissions = $this->groupedPermissions();
        $rolePermissionsMap = $roles->mapWithKeys(fn($r) => [$r->name => $r->permissions->pluck('name')->values()->all()]);
        $userDirectPermissions = $user->permissions->pluck('name')->values()->all();
        return view('admin.users.edit', compact('user', 'roles', 'companies', 'stores', 'branches', 'groupedPermissions', 'rolePermissionsMap', 'userDirectPermissions'));
    }

    public function update(Request $request, $id)
    {
        try {
            $user = User::with(['roles', 'permissions'])->findOrFail($id);
            $this->assertCompanyAccess($user->company_id);
            $roleName = strtolower(trim((string) $request->role));
            $isAdminRole = $roleName === 'admin';
            $isCompanyAdmin = $roleName === 'company admin';
            $companyRule = $isAdminRole ? 'nullable' : 'required';
            $storeBranchRule = ($isAdminRole || $isCompanyAdmin) ? 'nullable' : 'required';

            $validator = Validator::make($request->all(), [
                'company_id' => $companyRule . '|exists:companies,id',
                'store_id' => $storeBranchRule . '|exists:stores,id',
                'branch_id' => $storeBranchRule . '|exists:branches,id',
                'first_name' => 'required',
                'last_name' => 'required',
                'email' => 'required|email|unique:users,email,' . $id,
                'phone' => 'required|unique:users,phone,' . $id,
                'role' => 'required',
            ]);

            if ($validator->fails()) {
                return redirect()->back()->withInput()->withErrors($validator->errors());
            }

            DB::beginTransaction();
            $user->update([
                'company_id' => $request->company_id ?: null,
                'store_id' => $request->store_id ?: null,
                'branch_id' => $request->branch_id ?: null,
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
                'full_name' => $request->first_name . ' ' . $request->last_name,
                'email' => $request->email,
                'phone' => $request->phone,
                'status' => $request->status ?? $user->status,
            ]);

            if ($request->password) {
                $user->update(['password' => Hash::make($request->password)]);
            }

            $user->syncRoles([$request->role]);
            if ($request->boolean('customize_permissions')) {
                $user->syncPermissions($request->input('permissions', []));
            } else {
                $user->syncPermissions([]);
            }
            DB::commit();

            logActivity('Updated', 'User', "Updated user {$user->full_name}");
            return redirect()->route('admin.users.index')->with('success', 'User updated successfully');
        } catch (Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            $user = User::with(['roles', 'permissions'])->findOrFail($id);
            $this->assertCompanyAccess($user->company_id);
            $user->delete();
            logActivity('Deleted', 'User', "Deleted user {$user->full_name}");
            return redirect()->route('admin.users.index')->with('success', 'User deleted successfully');
        } catch (Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    private function groupedPermissions()
    {
        return Permission::orderBy('name')->get()->groupBy(function ($perm) {
            $name = strtolower($perm->name);
            if (str_contains($name, 'report') || str_contains($name, 'ledger') || str_contains($name, 'package usage')) {
                return 'Reports';
            }
            $parts = explode(' ', $perm->name);
            $module = count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : 'general';
            return ucwords($module);
        })->sortKeys();
    }
}
