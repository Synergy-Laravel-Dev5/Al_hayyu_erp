<?php

namespace App\Http\Controllers\AppPanel;

use App\Http\Controllers\Controller;
use App\Models\AppPanel\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class UserController extends Controller
{
    public function index()
    {
        $trashuser = User::where(function($q) {
            $q->where('user_type', 'client')->orWhereNull('user_type');
        })->onlyTrashed()->count();

        $users = User::where(function($q) {
            $q->where('user_type', 'client')->orWhereNull('user_type');
        })->latest()->get();

        return view('app_panel.user.index', compact('users', 'trashuser'));
    }

    public function show($id)
    {
        $user = User::findOrFail($id);
        return view('app_panel.user.show', compact('user'));
    }

    public function create()
    {
        return view('app_panel.user.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:al_afuw_users,email',
            'password' => 'required|string|min:3',
            'status'   => 'required|in:active,inactive',
            'role'     => 'nullable|string',
        ]);

        try {
            $user = new User();
            $user->name = $request->name;
            $user->email = $request->email;
            $user->status = $request->status;
            $user->role = $request->role ?? 'user';
            $user->password = Hash::make($request->password);
            $user->save();

            return redirect()->route('app.user.index')
                ->with('success', 'User created successfully.');
        } catch (Exception $e) {
            Log::error('User create failed: ' . $e->getMessage());

            return redirect()->back()
                ->with('error', 'Error creating user: ' . $e->getMessage());
        }
    }

    public function edit($id)
    {
        $user = User::findOrFail($id);
        return view('app_panel.user.edit', compact('user'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name'            => 'required|string|max:255',
            'email'           => 'required|email|unique:al_afuw_users,email,' . $id,
            'phone'           => 'nullable|string|max:30',
            'status'          => 'required|in:active,inactive',
            'role'            => 'nullable|string',
            'password'        => 'nullable|string|min:3',
            'profile_picture' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:5120',
            'passport'        => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
            'cnic_front'      => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
            'cnic_back'       => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
            'visa'            => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
            'ticket'          => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
        ]);

        try {
            $user = User::findOrFail($id);
            $user->name = $request->name;
            $user->email = $request->email;
            $user->phone = $request->phone;
            $user->status = $request->status;
            if ($request->filled('role')) {
                $user->role = $request->role;
            }

            if ($request->filled('password')) {
                $user->password = Hash::make($request->password);
            }

            $uploadDir = public_path('uploads/user_documents');
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            if ($request->hasFile('profile_picture')) {
                $file = $request->file('profile_picture');
                $filename = time() . '_profile_' . $file->getClientOriginalName();
                $file->move($uploadDir, $filename);
                $user->profile_picture = 'uploads/user_documents/' . $filename;
            }

            if ($request->hasFile('passport')) {
                $file = $request->file('passport');
                $filename = time() . '_pass_' . $file->getClientOriginalName();
                $file->move($uploadDir, $filename);
                $user->passport = 'uploads/user_documents/' . $filename;
            }

            if ($request->hasFile('cnic_front')) {
                $file = $request->file('cnic_front');
                $filename = time() . '_cnic_f_' . $file->getClientOriginalName();
                $file->move($uploadDir, $filename);
                $user->cnic_front = 'uploads/user_documents/' . $filename;
            }

            if ($request->hasFile('cnic_back')) {
                $file = $request->file('cnic_back');
                $filename = time() . '_cnic_b_' . $file->getClientOriginalName();
                $file->move($uploadDir, $filename);
                $user->cnic_back = 'uploads/user_documents/' . $filename;
            }

            if ($request->hasFile('visa')) {
                $file = $request->file('visa');
                $filename = time() . '_visa_' . $file->getClientOriginalName();
                $file->move($uploadDir, $filename);
                $user->visa = 'uploads/user_documents/' . $filename;
            }

            if ($request->hasFile('ticket')) {
                $file = $request->file('ticket');
                $filename = time() . '_ticket_' . $file->getClientOriginalName();
                $file->move($uploadDir, $filename);
                $user->ticket = 'uploads/user_documents/' . $filename;
            }

            $user->save();

            return redirect()->route('app.user.index')
                ->with('success', 'User updated successfully.');
        } catch (Exception $e) {
            Log::error('User update failed: ' . $e->getMessage());

            return redirect()->back()
                ->with('error', 'Error updating user: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);
        $user->delete();

        return redirect()->route('app.user.index')
            ->with('success', 'User deleted successfully.');
    }

    public function trash()
    {
        $users = User::where(function($q) {
            $q->where('user_type', 'client')->orWhereNull('user_type');
        })->onlyTrashed()->get();
        return view('app_panel.user.trash', compact('users'));
    }

    public function restore($id)
    {
        $user = User::onlyTrashed()->findOrFail($id);
        $user->restore();

        return redirect()->route('app.user.trash')
            ->with('success', 'User restored successfully.');
    }
}
