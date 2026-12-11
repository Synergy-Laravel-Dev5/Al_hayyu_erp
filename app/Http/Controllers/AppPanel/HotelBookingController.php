<?php

namespace App\Http\Controllers\AppPanel;

use App\Http\Controllers\Controller;
use App\Models\AppPanel\HotelBooking;
use Illuminate\Http\Request;

class HotelBookingController extends Controller
{
    public function index()
    {
        $bookings = HotelBooking::with(['hotel', 'user'])->latest()->get();
        return view('app_panel.hotel_booking.index', compact('bookings'));
    }

    public function show($id)
    {
        $booking = HotelBooking::with(['hotel', 'user'])->findOrFail($id);
        return view('app_panel.hotel_booking.show', compact('booking'));
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending,approved,cancelled',
        ]);

        $booking = HotelBooking::findOrFail($id);
        $booking->status = $request->status;
        $booking->save();

        return redirect()->back()->with('success', 'Hotel booking status updated successfully.');
    }

    public function cancel(Request $request, $id)
    {
        $booking = HotelBooking::findOrFail($id);
        $booking->status = 'cancelled';
        $booking->save();

        return redirect()->back()->with('success', 'Hotel booking cancelled successfully.');
    }

    public function destroy($id)
    {
        $booking = HotelBooking::findOrFail($id);
        $booking->delete();

        return redirect()->route('app.hotel-booking.index')->with('success', 'Hotel booking deleted successfully.');
    }
}
