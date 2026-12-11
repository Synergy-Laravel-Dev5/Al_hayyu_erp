<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppPanel\VisaType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class VisaTypeController extends Controller
{
    /**
     * Get all active Visa Types.
     */
    public function index(Request $request)
    {
        $query = VisaType::where('is_active', 1)->with('country');

        if ($request->filled('visa_country_id')) {
            $query->where('visa_country_id', $request->visa_country_id);
        }

        $visaTypes = $query->get();

        return response()->json([
            'success'    => true,
            'count'      => $visaTypes->count(),
            'visa_types' => $visaTypes,
            'data'       => $visaTypes,
        ]);
    }

    /**
     * Get single Visa Type.
     */
    public function show($id)
    {
        $visaType = VisaType::with('country')->find($id);

        if (!$visaType) {
            return response()->json([
                'success' => false,
                'message' => 'Visa Type not found.'
            ], 404);
        }

        return response()->json([
            'success'   => true,
            'visa_type' => $visaType,
            'data'      => $visaType,
        ]);
    }

    /**
     * Store a new Visa Type.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'visa_country_id' => 'required|integer',
            'visa_name'       => 'required|string|max:255',
            'b2b_rate'        => 'nullable|numeric',
            'visa_fee'        => 'nullable|numeric',
            'processing_time' => 'nullable|string|max:100',
            'requirements'    => 'nullable',
            'notes'           => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors()
            ], 422);
        }

        $data = $request->all();
        $data['is_active'] = 1;
        $visaType = VisaType::create($data);

        return response()->json([
            'success'   => true,
            'message'   => 'Visa Type created successfully.',
            'visa_type' => $visaType,
        ], 201);
    }

    /**
     * Update Visa Type.
     */
    public function update(Request $request, $id)
    {
        $visaType = VisaType::find($id);

        if (!$visaType) {
            return response()->json([
                'success' => false,
                'message' => 'Visa Type not found.'
            ], 404);
        }

        $visaType->update($request->all());

        return response()->json([
            'success'   => true,
            'message'   => 'Visa Type updated successfully.',
            'visa_type' => $visaType,
        ]);
    }

    /**
     * Delete Visa Type.
     */
    public function destroy($id)
    {
        $visaType = VisaType::find($id);

        if (!$visaType) {
            return response()->json([
                'success' => false,
                'message' => 'Visa Type not found.'
            ], 404);
        }

        $visaType->delete();

        return response()->json([
            'success' => true,
            'message' => 'Visa Type deleted successfully.'
        ]);
    }
}
