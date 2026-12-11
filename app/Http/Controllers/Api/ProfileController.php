<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppPanel\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class ProfileController extends Controller
{
    /**
     * Get logged-in user profile.
     */
    public function getProfile(Request $request)
    {
        $user = $request->user() ?: Auth::guard('app_user')->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated'
            ], 401);
        }

        return response()->json([
            'success' => true,
            'user'    => [
                'id'                  => $user->id,
                'name'                => $user->name,
                'email'               => $user->email,
                'phone'               => $user->phone,
                'user_type'           => $user->user_type ?? 'client',
                'role'                => $user->role ?? ($user->user_type === 'hgo' ? 'hgo' : 'user'),
                'company_name'        => $user->company_name,
                'hgo_id'              => $user->hgo_id,
                'hgo'                 => $user->hgo ? [
                    'id'           => $user->hgo->id,
                    'name'         => $user->hgo->name,
                    'company_name' => $user->hgo->company_name,
                    'logo_url'     => $user->hgo->logo_url,
                    'phone'        => $user->hgo->phone,
                    'email'        => $user->hgo->email,
                ] : null,
                'profile_picture'     => $user->profile_picture,
                'profile_picture_url' => $user->profile_picture_url,
                'passport_url'        => $user->passport_url,
                'cnic_url'            => $user->cnic_url,
                'cnic_front_url'      => $user->cnic_front_url,
                'cnic_back_url'       => $user->cnic_back_url,
                'visa_url'            => $user->visa_url,
                'ticket_url'          => $user->ticket_url,
                'logo_url'            => $user->logo_url,
                'email_verified'      => !empty($user->email_verified_at),
                'created_at'          => $user->created_at ? $user->created_at->toIso8601String() : null,
            ]
        ]);
    }

    /**
     * Update Profile information.
     */
    public function updateProfile(Request $request)
    {
        $user = $request->user() ?: Auth::guard('app_user')->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated'
            ], 401);
        }

        $validator = Validator::make($request->all(), [
            'name'            => 'nullable|string|max:255',
            'phone'           => 'nullable|string|max:50',
            'company_name'    => 'nullable|string|max:255',
            'hgo_id'          => 'nullable|integer',
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'logo'            => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors()
            ], 422);
        }

        if ($request->filled('name')) {
            $user->name = $request->name;
        }
        if ($request->filled('phone')) {
            $user->phone = $request->phone;
        }
        if ($request->filled('company_name')) {
            $user->company_name = $request->company_name;
        }
        if ($request->has('hgo_id')) {
            $user->hgo_id = $request->hgo_id;
        }

        if ($request->hasFile('profile_picture')) {
            $destDir = public_path('uploads/profile_pictures');
            if (!file_exists($destDir)) {
                mkdir($destDir, 0777, true);
            }
            $file = $request->file('profile_picture');
            $filename = time() . '_avatar_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move($destDir, $filename);
            $user->profile_picture = 'profile_pictures/' . $filename;
        }

        if ($request->hasFile('logo')) {
            $destDir = public_path('uploads/logos');
            if (!file_exists($destDir)) {
                mkdir($destDir, 0777, true);
            }
            $file = $request->file('logo');
            $filename = time() . '_logo_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move($destDir, $filename);
            $user->logo = 'uploads/logos/' . $filename;
        }

        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully.',
            'user'    => $user
        ]);
    }

    /**
     * Upload Pilgrim Documents (CNIC, Passport, Visa, Ticket).
     */
    public function uploadDocuments(Request $request)
    {
        $user = $request->user() ?: Auth::guard('app_user')->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated'
            ], 401);
        }

        $validator = Validator::make($request->all(), [
            'passport'   => 'nullable|file|mimes:jpeg,png,jpg,pdf,webp|max:10240',
            'cnic'       => 'nullable|file|mimes:jpeg,png,jpg,pdf,webp|max:10240',
            'cnic_front' => 'nullable|file|mimes:jpeg,png,jpg,pdf,webp|max:10240',
            'cnic_back'  => 'nullable|file|mimes:jpeg,png,jpg,pdf,webp|max:10240',
            'visa'       => 'nullable|file|mimes:jpeg,png,jpg,pdf,webp|max:10240',
            'ticket'     => 'nullable|file|mimes:jpeg,png,jpg,pdf,webp|max:10240',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors()
            ], 422);
        }

        $destDir = public_path('uploads/user_documents');
        if (!file_exists($destDir)) {
            mkdir($destDir, 0777, true);
        }

        $fields = ['passport', 'cnic', 'cnic_front', 'cnic_back', 'visa', 'ticket'];
        foreach ($fields as $field) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);
                $filename = time() . "_{$field}_" . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move($destDir, $filename);
                $user->{$field} = 'user_documents/' . $filename;
            }
        }

        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Documents uploaded successfully.',
            'user'    => $user
        ]);
    }
}
