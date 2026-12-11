<?php

namespace App\Http\Controllers;

use App\Models\HotelAccommodation;
use App\Models\City;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class HotelAccommodationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = HotelAccommodation::with(['city'])->latest();

        if (isCompanyUser()) {
            $query->where('company_id', getAuthCompanyId());
        }

        // Search filter
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('hotel_name', 'like', "%{$search}%")
                  ->orWhere('concern_person', 'like', "%{$search}%")
                  ->orWhere('contact_no', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%")
                  ->orWhere('city_name', 'like', "%{$search}%")
                  ->orWhere('floor_no', 'like', "%{$search}%")
                  ->orWhere('room_no', 'like', "%{$search}%");
            });
        }

        // Accommodation Type Filter
        if ($request->filled('accommodation_type')) {
            $query->where('accommodation_type', $request->accommodation_type);
        }

        // City Filter
        if ($request->filled('city_id')) {
            $query->where('city_id', $request->city_id);
        }

        $accommodations = $query->paginate(15)->withQueryString();

        $trashQuery = HotelAccommodation::onlyTrashed();
        if (isCompanyUser()) {
            $trashQuery->where('company_id', getAuthCompanyId());
        }
        $trashCount = $trashQuery->count();

        // Saudi cities for filter dropdown
        $saudiCities = City::where('country', 'Saudi Arabia')
            ->orWhere('country', 'like', '%Saudi%')
            ->orderBy('name')
            ->get();

        return view('hotel_accommodation.index', compact('accommodations', 'saudiCities', 'trashCount'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $saudiCities = City::where('country', 'Saudi Arabia')
            ->orWhere('country', 'like', '%Saudi%')
            ->orderBy('name')
            ->get();

        $roomTypes = HotelAccommodation::ROOM_TYPES;

        return view('hotel_accommodation.create', compact('saudiCities', 'roomTypes'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'hotel_name'         => 'required|string|max:255',
            'accommodation_type' => 'required|in:Hotel,Building',
            'address'            => 'nullable|string',
            'city_id'            => 'nullable|exists:al_afuw_cities,id',
            'concern_person'     => 'nullable|string|max:255',
            'contact_no'         => 'nullable|string|max:100',
            'floor_no'           => 'nullable|string|max:100',
            'room_type'          => 'nullable|string|max:100',
            'number_of_rooms'    => 'nullable|integer|min:0',
            'room_numbers'       => 'nullable|array',
            'room_numbers.*'     => 'nullable|string|max:100',
            'floors'             => 'nullable|array',
            'room_no'            => 'nullable|string|max:100',
            'google_map_link'    => 'nullable|string',
            'agreement_file'     => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,doc,docx|max:15360',
            'tasreeh_file'       => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,doc,docx|max:15360',
            'tasneef_file'       => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,doc,docx|max:15360',
            'curukey_file'       => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,doc,docx|max:15360',
            'hotel_card_file'    => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,doc,docx|max:15360',
        ]);

        $data = $request->only([
            'hotel_name',
            'accommodation_type',
            'address',
            'city_id',
            'concern_person',
            'contact_no',
            'floor_no',
            'room_type',
            'number_of_rooms',
            'room_no',
            'google_map_link',
        ]);

        // Process floors structure if submitted
        $floorDetails = [];
        $allRoomsCollected = [];
        $totalRoomsCount = 0;

        if ($request->has('floors') && is_array($request->floors)) {
            foreach ($request->floors as $floorData) {
                $fNo = trim($floorData['floor_no'] ?? '');
                $rType = trim($floorData['room_type'] ?? '');
                $numRooms = intval($floorData['number_of_rooms'] ?? 0);
                $rNums = [];
                if (!empty($floorData['room_numbers']) && is_array($floorData['room_numbers'])) {
                    $rNums = array_values(array_filter(array_map('trim', $floorData['room_numbers']), function($val) {
                        return $val !== '';
                    }));
                }

                // If floor has any info
                if ($fNo !== '' || $rType !== '' || $numRooms > 0 || !empty($rNums)) {
                    $floorDetails[] = [
                        'floor_no'        => $fNo,
                        'room_type'       => $rType,
                        'number_of_rooms' => $numRooms ?: count($rNums),
                        'room_numbers'    => $rNums,
                    ];
                    $totalRoomsCount += ($numRooms ?: count($rNums));
                    foreach ($rNums as $rn) {
                        $allRoomsCollected[] = $rn;
                    }
                }
            }
        }

        if (!empty($floorDetails)) {
            $data['floor_details'] = $floorDetails;
            // Sync primary/first floor values for backwards compatibility
            $firstFloor = $floorDetails[0];
            $data['floor_no'] = implode(', ', array_unique(array_filter(array_column($floorDetails, 'floor_no'))));
            $data['room_type'] = $firstFloor['room_type'] ?? $data['room_type'];
            $data['number_of_rooms'] = $totalRoomsCount;
            $data['room_numbers'] = $allRoomsCollected;
            $data['room_no'] = implode(', ', $allRoomsCollected);
        } else if ($request->has('room_numbers') && is_array($request->room_numbers)) {
            $filteredRooms = array_values(array_filter(array_map('trim', $request->room_numbers), function($val) {
                return $val !== '';
            }));
            $data['room_numbers'] = $filteredRooms;
            if (empty($data['room_no']) && !empty($filteredRooms)) {
                $data['room_no'] = implode(', ', $filteredRooms);
            }
        }

        $data['status'] = 'active';
        if (isCompanyUser()) {
            $data['company_id'] = getAuthCompanyId();
        }
        $data['created_by'] = auth('web')->id() ?? auth('company')->id() ?? null;

        if ($request->filled('city_id')) {
            $city = City::find($request->city_id);
            $data['city_name'] = $city ? $city->name : null;
        }

        // Upload files
        $uploadDir = public_path('assets/uploads/hotel_accommodations');
        if (!File::isDirectory($uploadDir)) {
            File::makeDirectory($uploadDir, 0777, true, true);
        }

        $fileFields = [
            'agreement_file'  => 'agreement',
            'tasreeh_file'    => 'tasreeh',
            'tasneef_file'    => 'tasneef',
            'curukey_file'    => 'curukey',
            'hotel_card_file' => 'hotel_card',
        ];

        foreach ($fileFields as $field => $prefix) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);
                $ext = $file->getClientOriginalExtension() ?: 'bin';
                $filename = $prefix . '_' . time() . '_' . uniqid() . '.' . $ext;
                $file->move($uploadDir, $filename);
                $data[$field] = 'assets/uploads/hotel_accommodations/' . $filename;
            }
        }

        $accommodation = HotelAccommodation::create($data);

        logUserActivity(
            'Hotel Accommodation Created',
            "Hotel / Accommodation: {$accommodation->hotel_name} ({$accommodation->accommodation_type})",
            $accommodation->id,
            'HotelAccommodation'
        );

        return redirect()->route('hotel-accommodation.index')
            ->with('success', "Hotel Accommodation '{$accommodation->hotel_name}' created successfully.");
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $accommodation = HotelAccommodation::with(['city'])->findOrFail($id);

        if (isCompanyUser() && $accommodation->company_id !== getAuthCompanyId()) {
            abort(403, 'Unauthorized access.');
        }

        return view('hotel_accommodation.show', compact('accommodation'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $accommodation = HotelAccommodation::findOrFail($id);

        if (isCompanyUser() && $accommodation->company_id !== getAuthCompanyId()) {
            abort(403, 'Unauthorized access.');
        }

        $saudiCities = City::where('country', 'Saudi Arabia')
            ->orWhere('country', 'like', '%Saudi%')
            ->orderBy('name')
            ->get();

        $roomTypes = HotelAccommodation::ROOM_TYPES;

        return view('hotel_accommodation.edit', compact('accommodation', 'saudiCities', 'roomTypes'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $accommodation = HotelAccommodation::findOrFail($id);

        if (isCompanyUser() && $accommodation->company_id !== getAuthCompanyId()) {
            abort(403, 'Unauthorized access.');
        }

        $validated = $request->validate([
            'hotel_name'         => 'required|string|max:255',
            'accommodation_type' => 'required|in:Hotel,Building',
            'address'            => 'nullable|string',
            'city_id'            => 'nullable|exists:al_afuw_cities,id',
            'concern_person'     => 'nullable|string|max:255',
            'contact_no'         => 'nullable|string|max:100',
            'floor_no'           => 'nullable|string|max:100',
            'room_type'          => 'nullable|string|max:100',
            'number_of_rooms'    => 'nullable|integer|min:0',
            'room_numbers'       => 'nullable|array',
            'room_numbers.*'     => 'nullable|string|max:100',
            'floors'             => 'nullable|array',
            'room_no'            => 'nullable|string|max:100',
            'google_map_link'    => 'nullable|string',
            'agreement_file'     => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,doc,docx|max:15360',
            'tasreeh_file'       => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,doc,docx|max:15360',
            'tasneef_file'       => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,doc,docx|max:15360',
            'curukey_file'       => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,doc,docx|max:15360',
            'hotel_card_file'    => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,doc,docx|max:15360',
        ]);

        $data = $request->only([
            'hotel_name',
            'accommodation_type',
            'address',
            'city_id',
            'concern_person',
            'contact_no',
            'floor_no',
            'room_type',
            'number_of_rooms',
            'room_no',
            'google_map_link',
        ]);

        // Process floors structure if submitted
        $floorDetails = [];
        $allRoomsCollected = [];
        $totalRoomsCount = 0;

        if ($request->has('floors') && is_array($request->floors)) {
            foreach ($request->floors as $floorData) {
                $fNo = trim($floorData['floor_no'] ?? '');
                $rType = trim($floorData['room_type'] ?? '');
                $numRooms = intval($floorData['number_of_rooms'] ?? 0);
                $rNums = [];
                if (!empty($floorData['room_numbers']) && is_array($floorData['room_numbers'])) {
                    $rNums = array_values(array_filter(array_map('trim', $floorData['room_numbers']), function($val) {
                        return $val !== '';
                    }));
                }

                // If floor has any info
                if ($fNo !== '' || $rType !== '' || $numRooms > 0 || !empty($rNums)) {
                    $floorDetails[] = [
                        'floor_no'        => $fNo,
                        'room_type'       => $rType,
                        'number_of_rooms' => $numRooms ?: count($rNums),
                        'room_numbers'    => $rNums,
                    ];
                    $totalRoomsCount += ($numRooms ?: count($rNums));
                    foreach ($rNums as $rn) {
                        $allRoomsCollected[] = $rn;
                    }
                }
            }
        }

        if (!empty($floorDetails)) {
            $data['floor_details'] = $floorDetails;
            // Sync primary/first floor values for backwards compatibility
            $firstFloor = $floorDetails[0];
            $data['floor_no'] = implode(', ', array_unique(array_filter(array_column($floorDetails, 'floor_no'))));
            $data['room_type'] = $firstFloor['room_type'] ?? $data['room_type'];
            $data['number_of_rooms'] = $totalRoomsCount;
            $data['room_numbers'] = $allRoomsCollected;
            $data['room_no'] = implode(', ', $allRoomsCollected);
        } else if ($request->has('room_numbers') && is_array($request->room_numbers)) {
            $filteredRooms = array_values(array_filter(array_map('trim', $request->room_numbers), function($val) {
                return $val !== '';
            }));
            $data['room_numbers'] = $filteredRooms;
            if (empty($data['room_no']) && !empty($filteredRooms)) {
                $data['room_no'] = implode(', ', $filteredRooms);
            }
        }

        if ($request->filled('city_id')) {
            $city = City::find($request->city_id);
            $data['city_name'] = $city ? $city->name : null;
        }

        // Upload files & remove old ones if replaced
        $uploadDir = public_path('assets/uploads/hotel_accommodations');
        if (!File::isDirectory($uploadDir)) {
            File::makeDirectory($uploadDir, 0777, true, true);
        }

        $fileFields = [
            'agreement_file'  => 'agreement',
            'tasreeh_file'    => 'tasreeh',
            'tasneef_file'    => 'tasneef',
            'curukey_file'    => 'curukey',
            'hotel_card_file' => 'hotel_card',
        ];

        foreach ($fileFields as $field => $prefix) {
            if ($request->hasFile($field)) {
                if ($accommodation->$field && File::exists(public_path($accommodation->$field))) {
                    @File::delete(public_path($accommodation->$field));
                }

                $file = $request->file($field);
                $ext = $file->getClientOriginalExtension() ?: 'bin';
                $filename = $prefix . '_' . time() . '_' . uniqid() . '.' . $ext;
                $file->move($uploadDir, $filename);
                $data[$field] = 'assets/uploads/hotel_accommodations/' . $filename;
            }
        }

        $accommodation->update($data);

        logUserActivity(
            'Hotel Accommodation Updated',
            "Hotel / Accommodation: {$accommodation->hotel_name} ({$accommodation->accommodation_type})",
            $accommodation->id,
            'HotelAccommodation'
        );

        return redirect()->route('hotel-accommodation.index')
            ->with('success', "Hotel Accommodation '{$accommodation->hotel_name}' updated successfully.");
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $accommodation = HotelAccommodation::findOrFail($id);

        if (isCompanyUser() && $accommodation->company_id !== getAuthCompanyId()) {
            abort(403, 'Unauthorized access.');
        }

        $name = $accommodation->hotel_name;
        $accommodation->delete();

        logUserActivity(
            'Hotel Accommodation Deleted',
            "Hotel / Accommodation: {$name}",
            $id,
            'HotelAccommodation'
        );

        return redirect()->route('hotel-accommodation.index')
            ->with('success', "Hotel Accommodation '{$name}' deleted successfully.");
    }

    /**
     * Display a listing of trashed resources.
     */
    public function trash(Request $request)
    {
        $query = HotelAccommodation::onlyTrashed()->with(['city'])->latest();

        if (isCompanyUser()) {
            $query->where('company_id', getAuthCompanyId());
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('hotel_name', 'like', "%{$search}%")
                  ->orWhere('concern_person', 'like', "%{$search}%")
                  ->orWhere('contact_no', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%")
                  ->orWhere('city_name', 'like', "%{$search}%");
            });
        }

        $accommodations = $query->paginate(15)->withQueryString();

        return view('hotel_accommodation.trash', compact('accommodations'));
    }

    /**
     * Restore the specified resource from trash.
     */
    public function restore($id)
    {
        $accommodation = HotelAccommodation::onlyTrashed()->findOrFail($id);

        if (isCompanyUser() && $accommodation->company_id !== getAuthCompanyId()) {
            abort(403, 'Unauthorized access.');
        }

        $name = $accommodation->hotel_name;
        $accommodation->restore();

        logUserActivity(
            'Hotel Accommodation Restored',
            "Hotel / Accommodation: {$name}",
            $id,
            'HotelAccommodation'
        );

        return redirect()->route('hotel-accommodation.trash')
            ->with('success', "Hotel Accommodation '{$name}' restored successfully.");
    }

    /**
     * Permanently delete the specified resource from trash.
     */
    public function forceDelete($id)
    {
        $accommodation = HotelAccommodation::onlyTrashed()->findOrFail($id);

        if (isCompanyUser() && $accommodation->company_id !== getAuthCompanyId()) {
            abort(403, 'Unauthorized access.');
        }

        $name = $accommodation->hotel_name;

        // Delete uploaded files if any
        $fileFields = [
            'agreement_file',
            'tasreeh_file',
            'tasneef_file',
            'curukey_file',
            'hotel_card_file',
        ];

        foreach ($fileFields as $field) {
            if ($accommodation->$field && File::exists(public_path($accommodation->$field))) {
                @File::delete(public_path($accommodation->$field));
            }
        }

        $accommodation->forceDelete();

        logUserActivity(
            'Hotel Accommodation Permanently Deleted',
            "Hotel / Accommodation: {$name}",
            $id,
            'HotelAccommodation'
        );

        return redirect()->route('hotel-accommodation.trash')
            ->with('success', "Hotel Accommodation '{$name}' permanently deleted successfully.");
    }
}
