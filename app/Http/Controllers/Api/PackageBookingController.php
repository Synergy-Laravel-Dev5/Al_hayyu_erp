<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppPanel\PackageBooking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class PackageBookingController extends Controller
{
    /**
     * List package bookings for authenticated user.
     */
    public function index(Request $request)
    {
        $user = $request->user() ?: Auth::guard('app_user')->user();

        $query = PackageBooking::query();
        if ($user) {
            $query->where('user_id', $user->id);
        }

        $bookings = $query->latest()->get();

        return response()->json([
            'success'  => true,
            'count'    => $bookings->count(),
            'bookings' => $bookings,
            'data'     => $bookings,
        ]);
    }

    /**
     * Submit new Package Booking.
     */
    public function store(Request $request)
    {
        $user = $request->user() ?: Auth::guard('app_user')->user();

        $validator = Validator::make($request->all(), [
            'package_id'           => 'nullable|integer',
            'package_type'         => 'nullable|string|in:hajj,umrah,domestic,international,general',
            'full_name'            => 'required|string|max:255',
            'phone'                => 'required|string|max:50',
            'email'                => 'nullable|email|max:255',
            'cnic'                 => 'nullable|string|max:50',
            'passport_number'      => 'nullable|string|max:50',
            'room_type'            => 'nullable|string|max:100',
            'next_of_kin_name'     => 'nullable|string|max:255',
            'next_of_kin_contact'  => 'nullable|string|max:50',
            'notes'                => 'nullable|string',
            'payment_proof'        => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:10240',
            'passport_document'    => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:10240',
            'documents_upload'     => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:10240',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors()
            ], 422);
        }

        $destDir = public_path('uploads/bookings');
        if (!file_exists($destDir)) {
            mkdir($destDir, 0777, true);
        }

        $paymentProof = null;
        if ($request->hasFile('payment_proof')) {
            $f = $request->file('payment_proof');
            $fn = time() . '_pay_' . uniqid() . '.' . $f->getClientOriginalExtension();
            $f->move($destDir, $fn);
            $paymentProof = 'uploads/bookings/' . $fn;
        }

        $passportDoc = null;
        if ($request->hasFile('passport_document')) {
            $f = $request->file('passport_document');
            $fn = time() . '_pass_' . uniqid() . '.' . $f->getClientOriginalExtension();
            $f->move($destDir, $fn);
            $passportDoc = 'uploads/bookings/' . $fn;
        }

        $docsUpload = null;
        if ($request->hasFile('documents_upload')) {
            $f = $request->file('documents_upload');
            $fn = time() . '_doc_' . uniqid() . '.' . $f->getClientOriginalExtension();
            $f->move($destDir, $fn);
            $docsUpload = 'uploads/bookings/' . $fn;
        }

        $booking = PackageBooking::create([
            'package_id'          => $request->package_id,
            'package_type'        => $request->package_type ?? 'hajj',
            'user_id'             => $user ? $user->id : null,
            'full_name'           => $request->full_name,
            'cnic'                => $request->cnic,
            'passport_number'     => $request->passport_number,
            'phone'               => $request->phone,
            'email'               => $request->email ?: ($user ? $user->email : null),
            'room_type'           => $request->room_type,
            'next_of_kin_name'    => $request->next_of_kin_name,
            'next_of_kin_contact' => $request->next_of_kin_contact,
            'notes'               => $request->notes,
            'payment_proof'       => $paymentProof,
            'passport_document'   => $passportDoc,
            'documents_upload'    => $docsUpload,
            'status'              => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Package booking submitted successfully.',
            'booking' => $booking,
            'data'    => $booking,
        ], 201);
    }

    /**
     * Show package booking details.
     */
    public function show(Request $request, $id)
    {
        $user = $request->user() ?: Auth::guard('app_user')->user();

        $booking = PackageBooking::find($id);

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'Booking not found.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'booking' => $booking,
            'data'    => $booking,
        ]);
    }

    /**
     * Cancel package booking.
     */
    public function cancel(Request $request, $id)
    {
        $user = $request->user() ?: Auth::guard('app_user')->user();

        $booking = PackageBooking::find($id);

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'Booking not found.'
            ], 404);
        }

        $booking->status = 'cancelled';
        $booking->save();

        return response()->json([
            'success' => true,
            'message' => 'Booking cancelled successfully.',
            'booking' => $booking,
        ]);
    }
}
