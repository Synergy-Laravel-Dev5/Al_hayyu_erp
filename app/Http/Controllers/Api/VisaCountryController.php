<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppPanel\VisaCountry;
use App\Models\AppPanel\VisaType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class VisaCountryController extends Controller
{
    /**
     * Get all active Visa Countries.
     */
    public function index(Request $request)
    {
        $query = VisaCountry::where('is_active', 1)->with('visaTypes');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where('country_name', 'like', "%{$search}%")
                  ->orWhere('country_code', 'like', "%{$search}%");
        }

        $countries = $query->get()->map(function ($c) {
            return $this->formatCountry($c);
        });

        return response()->json([
            'success'   => true,
            'count'     => $countries->count(),
            'countries' => $countries,
            'data'      => $countries,
        ]);
    }

    /**
     * Show single Visa Country.
     */
    public function show($id)
    {
        $country = VisaCountry::with('visaTypes')->find($id);

        if (!$country) {
            return response()->json([
                'success' => false,
                'message' => 'Visa Country not found.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'country' => $this->formatCountry($country),
            'data'    => $this->formatCountry($country),
        ]);
    }

    /**
     * Get all visa types for a specific country.
     */
    public function visas($id)
    {
        $country = VisaCountry::find($id);

        if (!$country) {
            return response()->json([
                'success' => false,
                'message' => 'Visa Country not found.'
            ], 404);
        }

        $visas = VisaType::where('visa_country_id', $id)
            ->where('is_active', 1)
            ->get();

        return response()->json([
            'success' => true,
            'country' => $this->formatCountry($country),
            'visas'   => $visas,
            'data'    => $visas,
        ]);
    }

    /**
     * Store a new Visa Country.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'country_name'   => 'required|string|max:255',
            'country_code'   => 'nullable|string|max:10',
            'b2b_rate'       => 'nullable|numeric',
            'visa_fee'       => 'nullable|numeric',
            'notes'          => 'nullable|string',
            'monument_image' => 'nullable|image|max:5120',
            'flag'           => 'nullable|image|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors()
            ], 422);
        }

        $data = $request->only(['country_name', 'country_code', 'b2b_rate', 'visa_fee', 'notes']);
        $data['is_active'] = 1;

        $destDir = public_path('uploads/visas');
        if (!file_exists($destDir)) {
            mkdir($destDir, 0777, true);
        }

        if ($request->hasFile('monument_image')) {
            $f = $request->file('monument_image');
            $fn = time() . '_monument_' . uniqid() . '.' . $f->getClientOriginalExtension();
            $f->move($destDir, $fn);
            $data['monument_image'] = 'uploads/visas/' . $fn;
        }

        if ($request->hasFile('flag')) {
            $f = $request->file('flag');
            $fn = time() . '_flag_' . uniqid() . '.' . $f->getClientOriginalExtension();
            $f->move($destDir, $fn);
            $data['flag'] = 'uploads/visas/' . $fn;
        }

        $country = VisaCountry::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Visa country created successfully.',
            'country' => $this->formatCountry($country),
        ], 201);
    }

    /**
     * Update Visa Country.
     */
    public function update(Request $request, $id)
    {
        $country = VisaCountry::find($id);

        if (!$country) {
            return response()->json([
                'success' => false,
                'message' => 'Visa Country not found.'
            ], 404);
        }

        $country->update($request->only(['country_name', 'country_code', 'b2b_rate', 'visa_fee', 'notes', 'is_active']));

        return response()->json([
            'success' => true,
            'message' => 'Visa country updated successfully.',
            'country' => $this->formatCountry($country),
        ]);
    }

    /**
     * Delete Visa Country.
     */
    public function destroy($id)
    {
        $country = VisaCountry::find($id);

        if (!$country) {
            return response()->json([
                'success' => false,
                'message' => 'Visa Country not found.'
            ], 404);
        }

        $country->delete();

        return response()->json([
            'success' => true,
            'message' => 'Visa country deleted successfully.'
        ]);
    }

    protected function formatCountry($c)
    {
        $flagUrl = null;
        if ($c->flag) {
            $flagUrl = str_starts_with($c->flag, 'http') ? $c->flag : asset($c->flag);
        }

        $monumentUrl = null;
        if ($c->monument_image) {
            $monumentUrl = str_starts_with($c->monument_image, 'http') ? $c->monument_image : asset($c->monument_image);
        }

        return [
            'id'                 => $c->id,
            'country_name'       => $c->country_name,
            'country_code'       => $c->country_code,
            'b2b_rate'           => (float) $c->b2b_rate,
            'visa_fee'           => (float) $c->visa_fee,
            'notes'              => $c->notes,
            'flag'               => $c->flag,
            'flag_url'           => $flagUrl,
            'monument_image'     => $c->monument_image,
            'monument_image_url' => $monumentUrl,
            'is_active'          => (bool) $c->is_active,
            'visa_types'         => $c->visaTypes ?? [],
        ];
    }
}
