<?php

namespace App\Http\Controllers\AppPanel;

use App\Http\Controllers\Controller;
use App\Models\AppPanel\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class HgoController extends Controller
{
    public function index()
    {
        $trashCount = User::whereIn('user_type', ['hgo', 'company'])->onlyTrashed()->count();
        $hgos = User::whereIn('user_type', ['hgo', 'company'])
            ->latest()
            ->get();

        return view('app_panel.hgo.index', compact('hgos', 'trashCount'));
    }

    public function show($id)
    {
        $hgo = User::whereIn('user_type', ['hgo', 'company'])->findOrFail($id);
        return view('app_panel.hgo.show', compact('hgo'));
    }

    public function edit($id)
    {
        $hgo = User::whereIn('user_type', ['hgo', 'company'])->findOrFail($id);
        return view('app_panel.hgo.edit', compact('hgo'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name'         => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'email'        => 'required|email|unique:al_afuw_users,email,' . $id,
            'phone'        => 'nullable|string|max:30',
            'status'       => 'required|in:active,inactive',
            'password'     => 'nullable|string|min:3',
            'logo'         => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        try {
            $hgo = User::whereIn('user_type', ['hgo', 'company'])->findOrFail($id);
            $hgo->name         = $request->name;
            $hgo->company_name = $request->company_name ?? $request->name;
            $hgo->email        = $request->email;
            $hgo->phone        = $request->phone;
            $hgo->status       = $request->status;

            if ($request->filled('password')) {
                $hgo->password = Hash::make($request->password);
            }

            if ($request->hasFile('logo')) {
                $uploadDir = public_path('uploads/user_documents');
                if (!file_exists($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $file = $request->file('logo');
                $filename = time() . '_hgo_logo_' . $file->getClientOriginalName();
                $file->move($uploadDir, $filename);
                $hgo->logo = 'uploads/user_documents/' . $filename;
            }

            $hgo->save();

            return redirect()->route('app.hgo.index')
                ->with('success', 'HGO partner updated successfully.');
        } catch (Exception $e) {
            Log::error('HGO update failed: ' . $e->getMessage());

            return redirect()->back()
                ->withInput()
                ->with('error', 'Error updating HGO: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $hgo = User::whereIn('user_type', ['hgo', 'company'])->findOrFail($id);
        $hgo->delete();

        return redirect()->route('app.hgo.index')
            ->with('success', 'HGO partner moved to trash successfully.');
    }

    public function trash()
    {
        $hgos = User::whereIn('user_type', ['hgo', 'company'])->onlyTrashed()->get();
        return view('app_panel.hgo.trash', compact('hgos'));
    }

    public function restore($id)
    {
        $hgo = User::whereIn('user_type', ['hgo', 'company'])->onlyTrashed()->findOrFail($id);
        $hgo->restore();

        return redirect()->route('app.hgo.trash')
            ->with('success', 'HGO partner restored successfully.');
    }
}
