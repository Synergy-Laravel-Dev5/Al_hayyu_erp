<?php

namespace App\Http\Controllers\AppPanel;

use App\Http\Controllers\Controller;
use App\Models\AppPanel\VisaApplication;
use App\Models\AppPanel\VisaType;
use Illuminate\Http\Request;

class VisaApplicationController extends Controller
{
    public function index()
    {
        $applications = VisaApplication::with(['visaType.country'])->latest()->get();
        return view('app_panel.visa-application.index', compact('applications'));
    }

    public function show($id)
    {
        $application = VisaApplication::with(['visaType.country'])->findOrFail($id);
        return view('app_panel.visa-application.show', compact('application'));
    }

    public function edit($id)
    {
        $application = VisaApplication::with(['visaType.country'])->findOrFail($id);
        $visaTypes = VisaType::with('country')->where('is_active', true)->get();
        return view('app_panel.visa-application.edit', compact('application', 'visaTypes'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'status'  => 'required|string',
            'remarks' => 'nullable|string',
        ]);

        $application = VisaApplication::findOrFail($id);
        $application->status = $request->status;
        $application->remarks = $request->remarks;
        $application->save();

        return redirect()->route('app.visa-application.index')->with('success', 'Visa application updated successfully.');
    }

    public function destroy($id)
    {
        $application = VisaApplication::findOrFail($id);
        $application->delete();

        return redirect()->route('app.visa-application.index')->with('success', 'Visa application deleted.');
    }
}
