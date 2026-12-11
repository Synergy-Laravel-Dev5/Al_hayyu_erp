<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppPanel\PackageBooking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class FlightBookingController extends Controller
{
    /**
     * List Flight Bookings for authenticated user.
     */
    public function index(Request $request)
    {
        $user = $request->user() ?: Auth::guard('app_user')->user();

        $query = PackageBooking::where('package_type', 'flight');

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
     * Submit Flight Booking / Request.
     */
    public function store(Request $request)
    {
        $user = $request->user() ?: Auth::guard('app_user')->user();

        $validator = Validator::make($request->all(), [
            'departure_city'   => 'nullable|string|max:255',
            'destination_city' => 'nullable|string|max:255',
            'departure_date'   => 'nullable|date',
            'return_date'      => 'nullable|date',
            'passenger_count'  => 'nullable|integer',
            'full_name'        => 'nullable|string|max:255',
            'passenger_name'   => 'nullable|string|max:255',
            'phone'            => 'nullable|string|max:50',
            'contact_number'   => 'nullable|string|max:50',
            'email'            => 'nullable|email|max:255',
            'airline'          => 'nullable|string|max:255',
            'notes'            => 'nullable|string',
            'remarks'          => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors()
            ], 422);
        }

        $name = $request->full_name ?: ($request->passenger_name ?: ($user ? $user->name : 'Valued Passenger'));
        $phone = $request->phone ?: ($request->contact_number ?: ($user ? $user->phone : ''));
        $email = $request->email ?: ($user ? $user->email : '');
        $routeNotes = "Flight Request: " . ($request->departure_city ?? 'Origin') . " -> " . ($request->destination_city ?? 'Destination') . " on " . ($request->departure_date ?? 'TBD') . " | Airline: " . ($request->airline ?? 'Any') . " | " . ($request->notes ?: $request->remarks);

        $booking = PackageBooking::create([
            'package_id'   => null,
            'package_type' => 'flight',
            'user_id'      => $user ? $user->id : null,
            'full_name'    => $name,
            'phone'        => $phone,
            'email'        => $email,
            'notes'        => $routeNotes,
            'status'       => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Flight booking request submitted successfully.',
            'booking' => $booking,
            'data'    => $booking,
        ], 201);
    }

    /**
     * Show flight booking details.
     */
    public function show(Request $request, $id)
    {
        $booking = PackageBooking::where('package_type', 'flight')->find($id);

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'Flight booking not found.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'booking' => $booking,
            'data'    => $booking,
        ]);
    }

    /**
     * Cancel flight booking.
     */
    public function cancel(Request $request, $id)
    {
        $booking = PackageBooking::where('package_type', 'flight')->find($id);

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'Flight booking not found.'
            ], 404);
        }

        $booking->status = 'cancelled';
        $booking->save();

        return response()->json([
            'success' => true,
            'message' => 'Flight booking cancelled successfully.',
            'booking' => $booking,
        ]);
    }
}
