<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppPanel\VisaApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class VisaApplicationController extends Controller
{
    /**
     * List Visa Applications for authenticated user.
     */
    public function index(Request $request)
    {
        $user = $request->user() ?: Auth::guard('app_user')->user();

        $query = VisaApplication::with('visaType.country');

        if ($user && $user->role !== 'admin') {
            $query->where('email', $user->email)->orWhere('phone', $user->phone);
        }

        $applications = $query->latest()->get();

        return response()->json([
            'success'      => true,
            'count'        => $applications->count(),
            'applications' => $applications,
            'data'         => $applications,
        ]);
    }

    /**
     * Submit new Visa Application with documents upload.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'visa_type_id'   => 'required|integer',
            'full_name'      => 'required|string|max:255',
            'phone'          => 'required|string|max:50',
            'email'          => 'nullable|email|max:255',
            'cnic'           => 'nullable|string|max:50',
            'passport_scan'  => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:10240',
            'picture'        => 'nullable|file|mimes:jpeg,png,jpg|max:5120',
            'cnic_front'     => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:10240',
            'cnic_back'      => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:10240',
            'bank_statement' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:20480',
            'other_document' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:20480',
            'remarks'        => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors()
            ], 422);
        }

        $destDir = public_path('uploads/visas/applications');
        if (!file_exists($destDir)) {
            mkdir($destDir, 0777, true);
        }

        $data = $request->only(['visa_type_id', 'full_name', 'phone', 'email', 'cnic', 'remarks']);
        $data['status'] = 'pending';

        $fileFields = ['passport_scan', 'picture', 'cnic_front', 'cnic_back', 'bank_statement', 'other_document'];
        foreach ($fileFields as $field) {
            if ($request->hasFile($field)) {
                $f = $request->file($field);
                $fn = time() . "_{$field}_" . uniqid() . '.' . $f->getClientOriginalExtension();
                $f->move($destDir, $fn);
                $data[$field] = 'uploads/visas/applications/' . $fn;
            }
        }

        $application = VisaApplication::create($data);

        return response()->json([
            'success'     => true,
            'message'     => 'Visa application submitted successfully.',
            'application' => $application,
            'data'        => $application,
        ], 201);
    }

    /**
     * Show single Visa Application.
     */
    public function show(Request $request, $id)
    {
        $application = VisaApplication::with('visaType.country')->find($id);

        if (!$application) {
            return response()->json([
                'success' => false,
                'message' => 'Visa Application not found.'
            ], 404);
        }

        return response()->json([
            'success'     => true,
            'application' => $application,
            'data'        => $application,
        ]);
    }

    /**
     * Update Visa Application status.
     */
    public function updateStatus(Request $request, $id)
    {
        $application = VisaApplication::find($id);

        if (!$application) {
            return response()->json([
                'success' => false,
                'message' => 'Visa Application not found.'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'status'  => 'required|string|in:pending,under_process,approved,rejected',
            'remarks' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors()
            ], 422);
        }

        $application->status = $request->status;
        if ($request->filled('remarks')) {
            $application->remarks = $request->remarks;
        }
        $application->save();

        return response()->json([
            'success'     => true,
            'message'     => 'Visa application status updated successfully.',
            'application' => $application,
        ]);
    }

    /**
     * Delete Visa Application.
     */
    public function destroy($id)
    {
        $application = VisaApplication::find($id);

        if (!$application) {
            return response()->json([
                'success' => false,
                'message' => 'Visa Application not found.'
            ], 404);
        }

        $application->delete();

        return response()->json([
            'success' => true,
            'message' => 'Visa application deleted successfully.'
        ]);
    }
}
