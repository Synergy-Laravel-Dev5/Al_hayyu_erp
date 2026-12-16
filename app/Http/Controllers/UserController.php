<?php

namespace App\Http\Controllers;

use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class UserController extends Controller
{
    use AuthorizesRequests;

    private function authorizeUserAccess(User $user)
    {
        if (isCompanyUser() && $user->company_id != getAuthCompanyId()) {
            abort(403, 'Unauthorized access to this user.');
        }
    }

    public function index()
    {
        if (auth('web')->check()) {
            $this->authorize('user_view');
        } elseif (isCompanyUser() && !companyCan('user_view')) {
            abort(403, 'This action is unauthorized.');
        }

        $query = User::with('roles')->latest();
        if (isCompanyUser()) {
            $query->where('company_id', getAuthCompanyId());
        }
        $users = $query->get();

        $trashuserQuery = User::onlyTrashed();
        if (isCompanyUser()) {
            $trashuserQuery->where('company_id', getAuthCompanyId());
        }
        $trashuser = $trashuserQuery->count();

        return view('user.index', compact('users', 'trashuser'));
    }

    public function create()
    {
        if (!isCompanyUser()) {
            $this->authorize('user_create');
        }

        $rolesQuery = Role::query();
        if (isCompanyUser()) {
            $rolesQuery->where(function($q) {
                $q->where('company_id', getAuthCompanyId())->orWhereNull('company_id');
            });
        }
        $roles = $rolesQuery->get();
        $companies = isCompanyUser()
            ? \App\Models\Company::where('id', getAuthCompanyId())->get()
            : \App\Models\Company::orderBy('company_name')->get();

        return view('user.create', compact('roles', 'companies'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|max:255|unique:users,email',
            'password' => 'required|string|min:3',
            'status'   => 'required|in:active,inactive',
            'quota'      => 'nullable|integer|min:0',
            'company_id' => 'nullable|exists:companies,id',
            'roles'      => 'required|array',
        ]);

        try {
            $user = new User();
            $user->name = $request->name;
            $user->email = $request->email;
            $user->status = $request->status;
            $user->quota = $request->quota ?? 0;
            $user->can_approve_booking = $request->has('can_approve_booking') ? 1 : 0;
            $user->password = Hash::make($request->password);
            if (isCompanyUser()) {
                $user->company_id = getAuthCompanyId();
            } else {
                $user->company_id = $request->company_id ?: null;
            }
            $user->save();

            $user->syncRoles($request->roles);

            logUserActivity('User Created', "User: {$user->name} ({$user->email})", $user->id, 'User');

            return redirect()->route('user.index')
                ->with('success', 'User created successfully.');
        } catch (Exception $e) {
            Log::error('User create failed: ' . $e->getMessage());

            return redirect()->back()
                ->with('error', 'Error creating user: ' . $e->getMessage());
        }
    }

    public function edit($id)
    {
        if (!isCompanyUser()) {
            $this->authorize('user_edit');
        }

        $user = User::findOrFail($id);
        $this->authorizeUserAccess($user);

        $rolesQuery = Role::query();
        if (isCompanyUser()) {
            $rolesQuery->where(function($q) {
                $q->where('company_id', getAuthCompanyId())->orWhereNull('company_id');
            });
        }
        $roles = $rolesQuery->get();
        $companies = isCompanyUser()
            ? \App\Models\Company::where('id', getAuthCompanyId())->get()
            : \App\Models\Company::orderBy('company_name')->get();

        return view('user.edit', compact('user', 'roles', 'companies'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|max:255|unique:users,email,' . $id,
            'status'   => 'required|in:active,inactive',
            'quota'      => 'nullable|integer|min:0',
            'company_id' => 'nullable|exists:companies,id',
            'roles'      => 'required|array',
            'password' => 'nullable|string|min:3',
        ]);

        try {
            $user = User::findOrFail($id);
            $this->authorizeUserAccess($user);

            $user->name = $request->name;
            $user->email = $request->email;
            $user->status = $request->status;
            $user->quota = $request->quota ?? 0;
            $user->can_approve_booking = $request->has('can_approve_booking') ? 1 : 0;

            if (!empty($request->password)) {
                $user->password = Hash::make($request->password);
            }

            if (isCompanyUser()) {
                $user->company_id = getAuthCompanyId();
            } else {
                $user->company_id = $request->company_id ?: null;
            }

            $user->save();
            $user->syncRoles($request->roles);

            logUserActivity('User Updated', "User: {$user->name} ({$user->email})", $user->id, 'User');

            return redirect()->route('user.index')
                ->with('success', 'User updated successfully.');
        } catch (Exception $e) {
            Log::error('User update failed: ' . $e->getMessage());

            return redirect()->back()
                ->with('error', 'Error updating user: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            $user = User::findOrFail($id);
            $this->authorizeUserAccess($user);
            $user->delete();

            logUserActivity('User Moved to Trash', "User: {$user->name} ({$user->email})", $user->id, 'User');

            return redirect()->route('user.index')
                ->with('success', 'User deleted successfully.');
        } catch (Exception $e) {
            Log::error('User deletion failed: ' . $e->getMessage());

            return redirect()->back()
                ->with('error', 'Error deleting user: ' . $e->getMessage());
        }
    }

    public function trash()
    {
        if (!isCompanyUser()) {
            $this->authorize('user_trash_view');
        }

        $query = User::onlyTrashed()->with('roles')->orderBy('created_at', 'desc');
        if (isCompanyUser()) {
            $query->where('company_id', getAuthCompanyId());
        }
        $users = $query->get();

        return view('user.trash', compact('users'));
    }

    public function restore($id)
    {
        try {
            $user = User::withTrashed()->findOrFail($id);
            $this->authorizeUserAccess($user);
            $user->restore();

            logUserActivity('User Restored', "User: {$user->name} ({$user->email})", $user->id, 'User');

            return redirect()->route('user.index')
                ->with('success', 'User restored successfully.');
        } catch (Exception $e) {
            Log::error('User restore failed: ' . $e->getMessage());

            return redirect()->back()
                ->with('error', 'Error restoring user: ' . $e->getMessage());
        }
    }
}
