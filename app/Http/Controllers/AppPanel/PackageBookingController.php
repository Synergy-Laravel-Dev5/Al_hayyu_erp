<?php

namespace App\Http\Controllers\AppPanel;

use App\Http\Controllers\Controller;
use App\Models\AppPanel\PackageBooking;
use Illuminate\Http\Request;

class PackageBookingController extends Controller
{
    public function index()
    {
        $bookings = PackageBooking::with('user')->latest()->get();
        return view('app_panel.package-booking.index', compact('bookings'));
    }

    public function show($id)
    {
        $booking = PackageBooking::with(['user', 'package'])->findOrFail($id);
        return view('app_panel.package-booking.show', compact('booking'));
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending,confirmed,cancelled',
        ]);

        $booking = PackageBooking::findOrFail($id);
        $booking->status = $request->status;
        $booking->save();

        return redirect()->back()->with('success', 'Booking status updated successfully.');
    }

    public function cancel(Request $request, $id)
    {
        $booking = PackageBooking::findOrFail($id);
        $booking->status = 'cancelled';
        if ($request->filled('notes')) {
            $booking->notes = $request->notes;
        }
        $booking->save();

        return redirect()->back()->with('success', 'Booking cancelled successfully.');
    }

    public function destroy($id)
    {
        $booking = PackageBooking::findOrFail($id);
        $booking->delete();

        return redirect()->route('app.package-booking.index')->with('success', 'Booking deleted successfully.');
    }
}
