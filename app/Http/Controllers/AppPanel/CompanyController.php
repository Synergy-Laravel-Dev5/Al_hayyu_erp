<?php

namespace App\Http\Controllers\AppPanel;

use App\Http\Controllers\Controller;
use App\Models\AppPanel\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CompanyController extends Controller
{
    public function index()
    {
        $companies = User::where('user_type', 'company')->latest()->get();
        return view('app_panel.company.index', compact('companies'));
    }

    public function edit($id)
    {
        $company = User::where('user_type', 'company')->findOrFail($id);
        return view('app_panel.company.edit', compact('company'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'company_name' => 'required|string|max:255',
            'email'        => 'required|email|unique:al_afuw_users,email,' . $id,
            'phone'        => 'nullable|string|max:30',
            'status'       => 'required|in:active,inactive',
            'logo'         => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        try {
            $company = User::where('user_type', 'company')->findOrFail($id);
            $company->company_name = $request->company_name;
            $company->name = $request->company_name;
            $company->email = $request->email;
            $company->phone = $request->phone;
            $company->status = $request->status;

            if ($request->hasFile('logo')) {
                $uploadDir = public_path('uploads/user_documents');
                if (!file_exists($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $file = $request->file('logo');
                $filename = time() . '_logo_' . $file->getClientOriginalName();
                $file->move($uploadDir, $filename);
                $company->logo = 'uploads/user_documents/' . $filename;
            }

            $company->save();

            return redirect()->route('app.company.index')
                ->with('success', 'Company updated successfully.');
        } catch (Exception $e) {
            Log::error('Company update failed: ' . $e->getMessage());

            return redirect()->back()
                ->with('error', 'Error updating company: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $company = User::where('user_type', 'company')->findOrFail($id);
        $company->delete();

        return redirect()->route('app.company.index')
            ->with('success', 'Company deleted successfully.');
    }
}
