<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppPanel\HotelBooking;
use App\Models\AppPanel\Hotel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class HotelBookingController extends Controller
{
    /**
     * List hotel bookings for authenticated user.
     */
    public function index(Request $request)
    {
        $user = $request->user() ?: Auth::guard('app_user')->user();

        $query = HotelBooking::with('hotel');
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
     * Submit new hotel booking.
     */
    public function store(Request $request)
    {
        $user = $request->user() ?: Auth::guard('app_user')->user();

        $validator = Validator::make($request->all(), [
            'hotel_id'         => 'nullable|integer',
            'hotel_name'       => 'nullable|string|max:255',
            'guest_name'       => 'required|string|max:255',
            'contact_no'       => 'required|string|max:50',
            'email'            => 'nullable|email|max:255',
            'room_type'        => 'nullable|string|max:100',
            'check_in'         => 'required|date',
            'check_out'        => 'required|date|after:check_in',
            'no_of_rooms'      => 'nullable|integer',
            'meal'             => 'nullable|string|max:255',
            'payment_proof'    => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:10240',
            'documents_upload' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:10240',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors()
            ], 422);
        }

        $hotelName = $request->hotel_name;
        if ($request->hotel_id && !$hotelName) {
            $h = Hotel::find($request->hotel_id);
            if ($h) {
                $hotelName = $h->name;
            }
        }

        $paymentProofPath = null;
        if ($request->hasFile('payment_proof')) {
            $destDir = public_path('uploads/bookings/payments');
            if (!file_exists($destDir)) {
                mkdir($destDir, 0777, true);
            }
            $file = $request->file('payment_proof');
            $filename = time() . '_pay_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move($destDir, $filename);
            $paymentProofPath = 'uploads/bookings/payments/' . $filename;
        }

        $docPath = null;
        if ($request->hasFile('documents_upload')) {
            $destDir = public_path('uploads/bookings/documents');
            if (!file_exists($destDir)) {
                mkdir($destDir, 0777, true);
            }
            $file = $request->file('documents_upload');
            $filename = time() . '_doc_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move($destDir, $filename);
            $docPath = 'uploads/bookings/documents/' . $filename;
        }

        $booking = HotelBooking::create([
            'user_id'          => $user ? $user->id : null,
            'hotel_id'         => $request->hotel_id,
            'hotel_name'       => $hotelName,
            'guest_name'       => $request->guest_name,
            'contact_no'       => $request->contact_no,
            'email'            => $request->email ?: ($user ? $user->email : null),
            'room_type'        => $request->room_type,
            'check_in'         => $request->check_in,
            'check_out'        => $request->check_out,
            'no_of_rooms'      => $request->no_of_rooms ?: 1,
            'meal'             => $request->meal,
            'payment_proof'    => $paymentProofPath,
            'documents_upload' => $docPath,
            'status'           => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Hotel booking request submitted successfully.',
            'booking' => $booking,
            'data'    => $booking,
        ], 201);
    }

    /**
     * Get single hotel booking.
     */
    public function show(Request $request, $id)
    {
        $user = $request->user() ?: Auth::guard('app_user')->user();

        $booking = HotelBooking::with('hotel')->find($id);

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
     * Cancel booking.
     */
    public function cancel(Request $request, $id)
    {
        $user = $request->user() ?: Auth::guard('app_user')->user();

        $booking = HotelBooking::find($id);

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
