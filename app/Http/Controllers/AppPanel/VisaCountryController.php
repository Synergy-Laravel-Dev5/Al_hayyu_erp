<?php

namespace App\Http\Controllers\AppPanel;

use App\Http\Controllers\Controller;
use App\Models\AppPanel\VisaCountry;
use App\Models\AppPanel\VisaType;
use Illuminate\Http\Request;

class VisaCountryController extends Controller
{
    public function index()
    {
        $countries = VisaCountry::with('visaTypes')->latest()->get();
        return view('app_panel.visa-country.index', compact('countries'));
    }

    public function create()
    {
        return view('app_panel.visa-country.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'country_name'   => 'required|string|max:255',
            'country_code'   => 'nullable|string|max:5',
            'monument_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'flag'           => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'b2b_rate'       => 'nullable|string|max:255',
            'visa_fee'       => 'nullable|string|max:255',
            'notes'          => 'nullable|string',
            'visa_types'     => 'nullable|array',
        ]);

        $country = new VisaCountry();
        $country->country_name = $request->country_name;
        $country->country_code = $request->country_code;
        $country->b2b_rate = $request->b2b_rate;
        $country->visa_fee = $request->visa_fee;
        $country->notes = $request->notes;
        $country->is_active = $request->boolean('is_active', true);

        if ($request->hasFile('monument_image')) {
            $dest = public_path('assets/images/visa_monuments');
            if (!file_exists($dest)) {
                mkdir($dest, 0777, true);
            }
            $file = $request->file('monument_image');
            $filename = time() . '_monument_' . $file->getClientOriginalName();
            $file->move($dest, $filename);
            $country->monument_image = $filename;
        }

        if ($request->hasFile('flag')) {
            $dest = public_path('assets/images/visa_flags');
            if (!file_exists($dest)) {
                mkdir($dest, 0777, true);
            }
            $file = $request->file('flag');
            $filename = time() . '_flag_' . $file->getClientOriginalName();
            $file->move($dest, $filename);
            $country->flag = $filename;
        }

        $country->save();

        if ($request->has('visa_types') && is_array($request->visa_types)) {
            foreach ($request->visa_types as $vt) {
                if (!empty($vt['visa_name'])) {
                    $country->visaTypes()->create([
                        'visa_name'       => $vt['visa_name'],
                        'b2b_rate'        => $vt['b2b_rate'] ?? null,
                        'visa_fee'        => $vt['visa_fee'] ?? null,
                        'processing_time' => $vt['processing_time'] ?? ($vt['process_time'] ?? null),
                        'process_time'    => $vt['processing_time'] ?? ($vt['process_time'] ?? null),
                        'requirements'    => isset($vt['requirements']) ? (is_array($vt['requirements']) ? array_values(array_filter($vt['requirements'])) : explode("\n", $vt['requirements'])) : null,
                        'notes'           => $vt['notes'] ?? null,
                        'is_active'       => true,
                    ]);
                }
            }
        }

        return redirect()->route('app.visa-country.index')->with('success', 'Visa country created successfully.');
    }

    public function edit($id)
    {
        $country = VisaCountry::with('visaTypes')->findOrFail($id);
        return view('app_panel.visa-country.edit', compact('country'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'country_name'   => 'required|string|max:255',
            'country_code'   => 'nullable|string|max:5',
            'monument_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'flag'           => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'b2b_rate'       => 'nullable|string|max:255',
            'visa_fee'       => 'nullable|string|max:255',
            'notes'          => 'nullable|string',
            'visa_types'     => 'nullable|array',
        ]);

        $country = VisaCountry::findOrFail($id);
        $country->country_name = $request->country_name;
        $country->country_code = $request->country_code;
        $country->b2b_rate = $request->b2b_rate;
        $country->visa_fee = $request->visa_fee;
        $country->notes = $request->notes;
        $country->is_active = $request->boolean('is_active', true);

        if ($request->hasFile('monument_image')) {
            $dest = public_path('assets/images/visa_monuments');
            if (!file_exists($dest)) {
                mkdir($dest, 0777, true);
            }
            $file = $request->file('monument_image');
            $filename = time() . '_monument_' . $file->getClientOriginalName();
            $file->move($dest, $filename);
            $country->monument_image = $filename;
        }

        if ($request->hasFile('flag')) {
            $dest = public_path('assets/images/visa_flags');
            if (!file_exists($dest)) {
                mkdir($dest, 0777, true);
            }
            $file = $request->file('flag');
            $filename = time() . '_flag_' . $file->getClientOriginalName();
            $file->move($dest, $filename);
            $country->flag = $filename;
        }

        $country->save();

        if ($request->has('visa_types') && is_array($request->visa_types)) {
            $existingIds = [];
            foreach ($request->visa_types as $vt) {
                if (!empty($vt['visa_name'])) {
                    $requirements = isset($vt['requirements'])
                        ? (is_array($vt['requirements']) ? array_values(array_filter($vt['requirements'])) : array_filter(array_map('trim', explode("\n", $vt['requirements']))))
                        : null;

                    if (!empty($vt['id'])) {
                        $type = VisaType::where('visa_country_id', $country->id)->find($vt['id']);
                        if ($type) {
                            $type->update([
                                'visa_name'       => $vt['visa_name'],
                                'b2b_rate'        => $vt['b2b_rate'] ?? null,
                                'visa_fee'        => $vt['visa_fee'] ?? null,
                                'processing_time' => $vt['processing_time'] ?? ($vt['process_time'] ?? null),
                                'process_time'    => $vt['processing_time'] ?? ($vt['process_time'] ?? null),
                                'requirements'    => $requirements,
                                'notes'           => $vt['notes'] ?? null,
                            ]);
                            $existingIds[] = $type->id;
                        }
                    } else {
                        $newType = $country->visaTypes()->create([
                            'visa_name'       => $vt['visa_name'],
                            'b2b_rate'        => $vt['b2b_rate'] ?? null,
                            'visa_fee'        => $vt['visa_fee'] ?? null,
                            'processing_time' => $vt['processing_time'] ?? ($vt['process_time'] ?? null),
                            'process_time'    => $vt['processing_time'] ?? ($vt['process_time'] ?? null),
                            'requirements'    => $requirements,
                            'notes'           => $vt['notes'] ?? null,
                            'is_active'       => true,
                        ]);
                        $existingIds[] = $newType->id;
                    }
                }
            }
        }

        return redirect()->route('app.visa-country.index')->with('success', 'Visa country updated successfully.');
    }

    public function destroy($id)
    {
        VisaCountry::findOrFail($id)->delete();
        return back()->with('success', 'Visa country moved to trash.');
    }

    public function trash()
    {
        $countries = VisaCountry::onlyTrashed()->latest()->get();
        return view('app_panel.visa-country.trash', compact('countries'));
    }

    public function restore($id)
    {
        VisaCountry::onlyTrashed()->findOrFail($id)->restore();
        return back()->with('success', 'Visa country restored successfully.');
    }
}
