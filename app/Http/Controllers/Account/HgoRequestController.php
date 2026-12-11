<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AccountUser;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AccountUserActivity;

use App\Models\HgoFoodRequest;
use App\Models\HgoHotelRequest;
use App\Models\HgoTransportRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HgoRequestController extends Controller
{
    public function index()
    {
        $user = Auth::guard('account')->user();

        $seasonId = session('selected_hajj_season_id');
        $selectedSeason = $seasonId ? \App\Models\HajjSeason::find($seasonId) : \App\Models\HajjSeason::getActiveSeason();

        $hotelQuery = HgoHotelRequest::with('user');
        $transportQuery = HgoTransportRequest::with('user');
        $foodQuery = HgoFoodRequest::with('user');

        if ($user->role_id == 2) {
            $hotelQuery->where('user_id', $user->id);
            $transportQuery->where('user_id', $user->id);
            $foodQuery->where('user_id', $user->id);
        } else {
            $hotelQuery->orderBy('user_id', 'asc');
            $transportQuery->orderBy('user_id', 'asc');
            $foodQuery->orderBy('user_id', 'asc');
        }

        if ($selectedSeason) {
            $hotelQuery->whereYear('created_at', $selectedSeason->year);
            $transportQuery->whereYear('created_at', $selectedSeason->year);
            $foodQuery->whereYear('created_at', $selectedSeason->year);
        }

        $hotelRequests = $hotelQuery->latest()->get();
        $transportRequests = $transportQuery->latest()->get();
        $foodRequests = $foodQuery->latest()->get();

        return view('account.hgo_requests.index', compact('hotelRequests', 'transportRequests', 'foodRequests'));
    }

    public function create()
    {
        if (Auth::guard('account')->user()->role_id != 2) {
            return redirect()->route('account.hgo-requests.index')->with('error', 'Only HGO can submit requests.');
        }

        return view('account.hgo_requests.create');
    }

    public function show($type, $id)
    {
        $user = Auth::guard('account')->user();

        if ($type == 'hotel') {
            $query = HgoHotelRequest::with('user');
            if ($user->role_id == 2) {
                $query->where('user_id', $user->id);
            }
            $requestData = $query->findOrFail($id);
            $typeName = 'Hotel Request';
        } elseif ($type == 'transport') {
            $query = HgoTransportRequest::with('user');
            if ($user->role_id == 2) {
                $query->where('user_id', $user->id);
            }
            $requestData = $query->findOrFail($id);
            $typeName = 'Transportation Request';
        } elseif ($type == 'food') {
            $query = HgoFoodRequest::with('user');
            if ($user->role_id == 2) {
                $query->where('user_id', $user->id);
            }
            $requestData = $query->findOrFail($id);
            $typeName = 'Food Request';
        } else {
            return redirect()->route('account.hgo-requests.index')->with('error', 'Invalid request type.');
        }

        return view('account.hgo_requests.show', compact('requestData', 'type', 'typeName'));
    }

    public function markAsSeen($type, $id)
    {
        if (Auth::guard('account')->user()->role_id != 1) {
            return redirect()->back()->with('error', 'Only Admin can update status.');
        }

        $tab = 'hotel';
        if ($type == 'hotel') {
            $req = HgoHotelRequest::findOrFail($id);
            $tab = 'hotel';
        } elseif ($type == 'transport') {
            $req = HgoTransportRequest::findOrFail($id);
            $tab = 'transport';
        } elseif ($type == 'food') {
            $req = HgoFoodRequest::findOrFail($id);
            $tab = 'food';
        } else {
            return redirect()->back()->with('error', 'Invalid request type.');
        }

        $req->status = 'seen';
        $req->seen_at = now();
        $req->save();

        return redirect()->route('account.hgo-requests.index', ['tab' => $tab])->with('success', 'Request marked as Seen.');
    }

    public function storeHotel(Request $request)
    {
        if (Auth::guard('account')->user()->role_id != 2) {
            return redirect()->back()->with('error', 'Only HGO can submit requests.');
        }

        $request->validate([
            'hotel_name'       => 'required|string|max:255',
            'location'         => 'required|string|max:255',
            'tasree_number'    => 'nullable|string|max:255',
            'level'            => 'nullable|string|max:255',
            'hotel_category'   => 'nullable|string|max:255',
            'owner_name'       => 'nullable|string|max:255',
            'hotel_address'    => 'nullable|string',
            'rate_with_tax'    => 'nullable|numeric',
            'rate_without_tax' => 'nullable|numeric',
            'no_of_hujjaj'     => 'nullable|integer',
            'check_in_date'    => 'nullable|date',
            'check_in_time'    => 'nullable',
            'check_out_date'   => 'nullable|date',
            'check_out_time'   => 'nullable',
            'no_of_rooms'      => 'nullable|string|max:100',
            'room_type'        => 'nullable',
            'no_of_days'       => 'nullable|string|max:100',
            'owner_phone'      => 'nullable|string|max:100',
            'remarks'          => 'nullable|string',
            'attachment'       => 'nullable|file|mimes:jpeg,png,jpg,pdf,doc,docx,xlsx,xls,csv|max:204800',
        ]);

        $attachmentName = null;
        if ($request->hasFile('attachment')) {
            $path = public_path('assets/uploads/hgo_requests');
            if (!file_exists($path)) {
                mkdir($path, 0777, true);
            }
            $file = $request->file('attachment');
            $attachmentName = time() . '_hotel_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move($path, $attachmentName);
        }

        $roomType = $request->room_type;
        $roomCounts = $request->room_type_counts ?? [];
        if (is_array($roomType)) {
            $formattedRoomTypes = [];
            foreach ($roomType as $type) {
                $count = isset($roomCounts[$type]) && intval($roomCounts[$type]) > 0 ? intval($roomCounts[$type]) : null;
                if ($count) {
                    $formattedRoomTypes[] = $type . ' (' . $count . ')';
                } else {
                    $formattedRoomTypes[] = $type;
                }
            }
            $roomType = implode(', ', $formattedRoomTypes);
        }

        HgoHotelRequest::create([
            'user_id'          => Auth::guard('account')->id(),
            'hotel_name'       => $request->hotel_name,
            'location'         => $request->location,
            'tasree_number'    => $request->tasree_number,
            'level'            => $request->level,
            'hotel_category'   => $request->hotel_category,
            'owner_name'       => $request->owner_name,
            'hotel_address'    => $request->hotel_address,
            'rate_with_tax'    => $request->rate_with_tax,
            'rate_without_tax' => $request->rate_without_tax,
            'no_of_hujjaj'     => $request->no_of_hujjaj,
            'check_in_date'    => $request->check_in_date,
            'check_in_time'    => $request->check_in_time,
            'check_out_date'   => $request->check_out_date,
            'check_out_time'   => $request->check_out_time,
            'no_of_rooms'      => $request->no_of_rooms,
            'room_type'        => $roomType,
            'no_of_days'       => $request->no_of_days,
            'owner_phone'      => $request->owner_phone,
            'remarks'          => $request->remarks,
            'attachment'       => $attachmentName,
            'status'           => 'pending',
        ]);

        return redirect()->route('account.hgo-requests.index')->with('success', 'Hotel Request submitted successfully.');
    }

    public function destroyHotel($id)
    {
        if (Auth::guard('account')->user()->role_id != 1) {
            return redirect()->back()->with('error', 'Only Admin can delete requests.');
        }

        $hotelRequest = HgoHotelRequest::findOrFail($id);
        $hotelRequest->delete();

        return redirect()->route('account.hgo-requests.index')->with('success', 'Hotel Request deleted successfully.');
    }

    public function storeTransport(Request $request)
    {
        if (Auth::guard('account')->user()->role_id != 2) {
            return redirect()->back()->with('error', 'Only HGO can submit requests.');
        }

        $request->validate([
            'transport_type'   => 'required|string|max:255',
            'location'         => 'nullable|string|max:255',
            'company_name'     => 'nullable|string|max:255',
            'license_no'       => 'nullable|string|max:255',
            'owner_name'       => 'nullable|string|max:255',
            'rate_with_tax'    => 'nullable|numeric',
            'rate_without_tax' => 'nullable|numeric',
            'route'            => 'nullable',
            'travel_date'      => 'nullable|date',
            'pickup_location'  => 'nullable|string|max:255',
            'dropoff_location' => 'nullable|string|max:255',
            'no_of_passengers' => 'nullable|string|max:100',
            'shirka_phone'     => 'nullable|string|max:100',
            'remarks'          => 'nullable|string',
            'attachment'       => 'nullable|file|mimes:jpeg,png,jpg,pdf,doc,docx,xlsx,xls,csv|max:204800',
        ]);

        $attachmentName = null;
        if ($request->hasFile('attachment')) {
            $path = public_path('assets/uploads/hgo_requests');
            if (!file_exists($path)) {
                mkdir($path, 0777, true);
            }
            $file = $request->file('attachment');
            $attachmentName = time() . '_transport_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move($path, $attachmentName);
        }

        $route = $request->route;
        if (is_array($route)) {
            $route = implode(', ', $route);
        }

        HgoTransportRequest::create([
            'user_id'          => Auth::guard('account')->id(),
            'transport_type'   => $request->transport_type,
            'location'         => $request->location,
            'company_name'     => $request->company_name,
            'license_no'       => $request->license_no,
            'owner_name'       => $request->owner_name,
            'rate_with_tax'    => $request->rate_with_tax,
            'rate_without_tax' => $request->rate_without_tax,
            'route'            => $route,
            'travel_date'      => $request->travel_date,
            'pickup_time'      => null,
            'pickup_location'  => $request->pickup_location,
            'dropoff_location' => $request->dropoff_location,
            'no_of_passengers' => $request->no_of_passengers,
            'shirka_phone'     => $request->shirka_phone,
            'remarks'          => $request->remarks,
            'attachment'       => $attachmentName,
            'status'           => 'pending',
        ]);

        return redirect()->route('account.hgo-requests.index', ['tab' => 'transport'])->with('success', 'Transportation Request submitted successfully.');
    }

    public function destroyTransport($id)
    {
        if (Auth::guard('account')->user()->role_id != 1) {
            return redirect()->back()->with('error', 'Only Admin can delete requests.');
        }

        $transportRequest = HgoTransportRequest::findOrFail($id);
        $transportRequest->delete();

        return redirect()->route('account.hgo-requests.index', ['tab' => 'transport'])->with('success', 'Transportation Request deleted successfully.');
    }

    public function storeFood(Request $request)
    {
        if (Auth::guard('account')->user()->role_id != 2) {
            return redirect()->back()->with('error', 'Only HGO can submit requests.');
        }

        $request->validate([
            'meal_type'           => 'required',
            'location'            => 'nullable|string|max:255',
            'company_name'        => 'nullable|string|max:255',
            'license_no'          => 'nullable|string|max:255',
            'rate_with_tax'       => 'nullable|numeric',
            'rate_without_tax'    => 'nullable|numeric',
            'hotel_name'          => 'nullable|string|max:255',
            'start_date'          => 'nullable|date',
            'end_date'            => 'nullable|date',
            'meal_date'           => 'nullable|date',
            'no_of_persons'       => 'nullable|string|max:100',
            'menu_details'        => 'nullable|string',
            'kitchen_owner_phone' => 'nullable|string|max:100',
            'remarks'             => 'nullable|string',
            'attachment'          => 'nullable|file|mimes:jpeg,png,jpg,pdf,doc,docx,xlsx,xls,csv|max:204800',
        ]);

        $attachmentName = null;
        if ($request->hasFile('attachment')) {
            $path = public_path('assets/uploads/hgo_requests');
            if (!file_exists($path)) {
                mkdir($path, 0777, true);
            }
            $file = $request->file('attachment');
            $attachmentName = time() . '_food_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move($path, $attachmentName);
        }

        $mealType = $request->meal_type;
        if (is_array($mealType)) {
            $mealType = implode(', ', $mealType);
        }

        HgoFoodRequest::create([
            'user_id'             => Auth::guard('account')->id(),
            'meal_type'           => $mealType,
            'location'            => $request->location,
            'company_name'        => $request->company_name,
            'license_no'          => $request->license_no,
            'rate_with_tax'       => $request->rate_with_tax,
            'rate_without_tax'    => $request->rate_without_tax,
            'hotel_name'          => $request->hotel_name,
            'start_date'          => $request->start_date,
            'end_date'            => $request->end_date,
            'meal_date'           => $request->start_date ?? $request->meal_date,
            'no_of_persons'       => $request->no_of_persons,
            'menu_details'        => $request->menu_details,
            'meal_time'           => null,
            'kitchen_owner_phone' => $request->kitchen_owner_phone,
            'remarks'             => $request->remarks,
            'attachment'          => $attachmentName,
            'status'              => 'pending',
        ]);

        return redirect()->route('account.hgo-requests.index', ['tab' => 'food'])->with('success', 'Food Request submitted successfully.');
    }

    public function destroyFood($id)
    {
        if (Auth::guard('account')->user()->role_id != 1) {
            return redirect()->back()->with('error', 'Only Admin can delete requests.');
        }

        $foodRequest = HgoFoodRequest::findOrFail($id);
        $foodRequest->delete();

        return redirect()->route('account.hgo-requests.index', ['tab' => 'food'])->with('success', 'Food Request deleted successfully.');
    }
}
