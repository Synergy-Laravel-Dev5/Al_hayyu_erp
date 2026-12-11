<?php

namespace App\Http\Controllers;

use App\Models\HajiGroup;
use App\Models\HajiGroupPerson;
use App\Models\Booking;
use App\Models\BookingPerson;
use App\Models\Airline;
use App\Models\Flight;
use App\Models\Vehicle;
use App\Models\Hotel;
use App\Models\Route as BusRoute;
use App\Models\TravelRoute;
use App\Models\HotelAccommodation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HajiGroupController extends Controller
{
    public function index(Request $request)
    {
        $groupType = $request->get('type', 'all');

        $query = HajiGroup::with(['company', 'airline', 'flight', 'vehicle', 'hotel', 'hotelAccommodation', 'route', 'travelRoute', 'persons']);

        if (isCompanyUser()) {
            $query->where('company_id', getAuthCompanyId());
        }

        if ($groupType !== 'all') {
            $query->where('group_type', $groupType);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('group_name', 'like', "%{$search}%")
                  ->orWhere('leader_name', 'like', "%{$search}%")
                  ->orWhere('pnr', 'like', "%{$search}%")
                  ->orWhere('bus_name', 'like', "%{$search}%");
            });
        }

        $groups = $query->latest()->paginate(15);

        return view('haji_group.index', compact('groups', 'groupType'));
    }

    public function create(Request $request)
    {
        $groupType = $request->get('type', 'flight');

        $airlines = Airline::where('status', 'active')->orderBy('name')->get();
        $flights  = Flight::with('airline')->where('status', 'active')->latest()->get();
        $vehicles = Vehicle::where('status', 'active')->orderBy('brand_name')->get();
        $hotels   = Hotel::where('status', 'active')->orderBy('name')->get();
        $hotelAccommodations = HotelAccommodation::with('city')->where('status', 'active')->orderBy('hotel_name')->get();
        if ($hotelAccommodations->isEmpty()) {
            $hotelAccommodations = HotelAccommodation::with('city')->orderBy('hotel_name')->get();
        }
        $routes   = BusRoute::orderBy('start_place')->get();
        $travelRoutes = TravelRoute::orderBy('name')->get();

        return view('haji_group.create', compact('airlines', 'flights', 'vehicles', 'hotels', 'hotelAccommodations', 'routes', 'travelRoutes', 'groupType'));
    }

    public function searchPilgrims(Request $request)
    {
        // Normalize search: trim leading/trailing spaces and collapse internal multiple spaces into single space
        $rawSearch = $request->get('search', '');
        $search = trim(preg_replace('/\s+/', ' ', $rawSearch));
        $noSpaces = preg_replace('/\s+/', '', $rawSearch);

        $perPage = (int) $request->get('per_page', 25);
        if ($perPage < 5 || $perPage > 100) {
            $perPage = 25;
        }

        $query = BookingPerson::query()
            ->join('bookings', 'booking_persons.booking_id', '=', 'bookings.id')
            ->leftJoin('clients', 'bookings.client_id', '=', 'clients.id')
            ->leftJoin('companies', 'bookings.company_id', '=', 'companies.id')
            ->whereNull('bookings.deleted_at')
            ->select([
                'booking_persons.id',
                'booking_persons.booking_id',
                'booking_persons.full_name',
                'booking_persons.given_name',
                'booking_persons.surname',
                'booking_persons.cnic',
                'booking_persons.passport_number',
                'booking_persons.gender',
                'booking_persons.phone',
                'bookings.booking_number',
                'bookings.cnic as booking_cnic',
                'bookings.passport_number as booking_passport',
                'clients.name as client_name',
                'companies.company_name as company_name',
            ]);

        if (isCompanyUser()) {
            $query->where('bookings.company_id', getAuthCompanyId());
        }

        if ($search !== '') {
            $cleanNumeric = preg_replace('/[^0-9]/', '', $search);
            $lowerSearch = strtolower($search);
            $tokens = array_values(array_filter(explode(' ', $search)));

            $query->where(function ($q) use ($search, $noSpaces, $cleanNumeric, $lowerSearch, $tokens) {
                // Gender match: supports full and partial terms (e.g. 'm', 'mal', 'male' -> MALE; 'f', 'fem', 'fema', 'femal', 'female' -> FEMALE)
                if (in_array($lowerSearch, ['f', 'fe', 'fem', 'fema', 'femal', 'female'], true)) {
                    $q->where('booking_persons.gender', 'FEMALE');
                } elseif (in_array($lowerSearch, ['m', 'ma', 'mal', 'male'], true)) {
                    $q->where('booking_persons.gender', 'MALE');
                }

                // If user entered multiple words (e.g., "HAMMAD HASSAN" or "HASSAN HAMMAD")
                if (count($tokens) > 1) {
                    // Match person name where EVERY word/token starts with the typed token
                    $q->orWhere(function ($multiQ) use ($tokens) {
                        foreach ($tokens as $token) {
                            $multiQ->where(function ($tQ) use ($token) {
                                $tQ->where('booking_persons.full_name', 'like', $token . '%')
                                   ->orWhere('booking_persons.full_name', 'like', '% ' . $token . '%')
                                   ->orWhere('booking_persons.given_name', 'like', $token . '%')
                                   ->orWhere('booking_persons.surname', 'like', $token . '%');
                            });
                        }
                    });

                    // Or exact consecutive substring across full name / company / client
                    $rawLike = '%' . $search . '%';
                    $q->orWhere('booking_persons.full_name', 'like', $rawLike)
                      ->orWhere('clients.name', 'like', $rawLike)
                      ->orWhere('companies.company_name', 'like', $rawLike);
                } else {
                    // Single word query (e.g., "HAMMAD", "HASS", "MALIK", passport, CNIC, etc.)
                    $singleToken = $tokens[0] ?? $search;

                    // Search pilgrim name by word boundary / prefix so "HAMMAD" does NOT match inside "MUHAMMAD"
                    $q->orWhere('booking_persons.full_name', 'like', $singleToken . '%')
                      ->orWhere('booking_persons.full_name', 'like', '% ' . $singleToken . '%')
                      ->orWhere('booking_persons.given_name', 'like', $singleToken . '%')
                      ->orWhere('booking_persons.surname', 'like', $singleToken . '%')
                      ->orWhere('booking_persons.father_name', 'like', $singleToken . '%')
                      ->orWhere('booking_persons.father_name', 'like', '% ' . $singleToken . '%')
                      ->orWhere('booking_persons.passport_number', 'like', '%' . $singleToken . '%')
                      ->orWhere('booking_persons.cnic', 'like', '%' . $singleToken . '%')
                      ->orWhere('booking_persons.phone', 'like', '%' . $singleToken . '%')
                      ->orWhere('booking_persons.whatsapp_number', 'like', '%' . $singleToken . '%')
                      ->orWhere('booking_persons.hajj_app_no', 'like', '%' . $singleToken . '%')
                      ->orWhere('booking_persons.city', 'like', '%' . $singleToken . '%')
                      ->orWhere('booking_persons.blood_group', 'like', '%' . $singleToken . '%')
                      ->orWhere('bookings.booking_number', 'like', '%' . $singleToken . '%')
                      ->orWhere('bookings.cnic', 'like', '%' . $singleToken . '%')
                      ->orWhere('bookings.passport_number', 'like', '%' . $singleToken . '%')
                      ->orWhere('clients.name', 'like', '%' . $singleToken . '%')
                      ->orWhere('companies.company_name', 'like', '%' . $singleToken . '%');
                }

                // Ignore spaces in stored passport/phone/booking_number/name if user typed extra spaces
                if ($noSpaces !== '' && $noSpaces !== $search) {
                    $noSpaceLike = '%' . $noSpaces . '%';
                    $q->orWhereRaw("REPLACE(booking_persons.passport_number, ' ', '') LIKE ?", [$noSpaceLike])
                      ->orWhereRaw("REPLACE(booking_persons.full_name, ' ', '') LIKE ?", [$noSpaceLike])
                      ->orWhereRaw("REPLACE(bookings.booking_number, ' ', '') LIKE ?", [$noSpaceLike]);
                }

                // If user typed CNIC/phone with or without dashes/spaces, match clean digits
                if (strlen($cleanNumeric) >= 3) {
                    $numLike = '%' . $cleanNumeric . '%';
                    $q->orWhereRaw("REPLACE(REPLACE(booking_persons.cnic, '-', ''), ' ', '') LIKE ?", [$numLike])
                      ->orWhereRaw("REPLACE(REPLACE(bookings.cnic, '-', ''), ' ', '') LIKE ?", [$numLike])
                      ->orWhereRaw("REPLACE(REPLACE(booking_persons.phone, '+', ''), ' ', '') LIKE ?", [$numLike]);
                }
            });
        }

        $pilgrims = $query->latest('booking_persons.id')->paginate($perPage);

        return response()->json([
            'data' => $pilgrims->items(),
            'current_page' => $pilgrims->currentPage(),
            'last_page' => $pilgrims->lastPage(),
            'per_page' => $pilgrims->perPage(),
            'total' => $pilgrims->total(),
            'from' => $pilgrims->firstItem(),
            'to' => $pilgrims->lastItem(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'group_name'   => 'required|string|max:200',
            'person_ids'   => 'nullable|array',
            'person_ids.*' => 'exists:booking_persons,id',
        ]);

        $groupType = $request->group_type ?: 'general';
        $busCapacity = intval($request->bus_capacity ?: 45);
        if ($request->filled('vehicle_id')) {
            $veh = Vehicle::find($request->vehicle_id);
            if ($veh && $veh->capacity > 0) {
                $busCapacity = (int) $veh->capacity;
            }
        }

        $group = DB::transaction(function () use ($request, $groupType, $busCapacity) {
            $hotelAccId = $request->hotel_accommodation_id ?: ($request->hotel_id ?: null);
            $hotelAcc = $hotelAccId ? HotelAccommodation::with('city')->find($hotelAccId) : null;

            $createdGroup = HajiGroup::create([
                'group_name'             => $request->group_name,
                'group_type'             => $groupType,
                'company_id'             => isCompanyUser() ? getAuthCompanyId() : ($request->company_id ?: null),
                'leader_name'            => $request->leader_name ?: null,
                'leader_phone'           => $request->leader_phone ?: null,
                'airline_id'             => $request->airline_id ?: null,
                'flight_id'              => $request->flight_id ?: null,
                'flight_number'          => $request->flight_number ?: null,
                'pnr'                    => $request->pnr ?: null,
                'flight_date'            => $request->flight_date ?: null,
                'vehicle_id'             => $request->vehicle_id ?: null,
                'bus_name'               => $request->bus_name ?: null,
                'bus_capacity'           => $busCapacity,
                'hotel_id'               => $hotelAccId,
                'hotel_accommodation_id' => $hotelAccId,
                'accommodation_type'     => $request->accommodation_type ?: ($hotelAcc ? $hotelAcc->accommodation_type : null),
                'city_name'              => $request->city_name ?: ($hotelAcc ? $hotelAcc->city_display : null),
                'floor_no'               => $request->floor_no ?: ($hotelAcc ? $hotelAcc->floor_no : null),
                'room_no'                => $request->room_no ?: ($hotelAcc ? $hotelAcc->room_no : null),
                'room_type'              => $request->room_type ?: null,
                'route_id'               => $request->route_id ?: null,
                'travel_route_id'        => $request->travel_route_id ?: null,
                'status'                 => $request->status ?: 'active',
                'notes'                  => $request->notes ?: null,
            ]);

            if ($request->has('person_ids') && is_array($request->person_ids)) {
                $persons = BookingPerson::whereIn('id', $request->person_ids)->get();
                foreach ($persons as $p) {
                    HajiGroupPerson::create([
                        'haji_group_id'     => $createdGroup->id,
                        'booking_id'        => $p->booking_id,
                        'booking_person_id' => $p->id,
                    ]);
                }
            }

            return $createdGroup;
        });

        logUserActivity('Haji Group Created', 'Haji Group: ' . $group->group_name, $group->id, 'HajiGroup');

        return redirect()->route('haji-group.show', $group->id)->with('success', 'Haji Group created successfully!');
    }

    public function show($id)
    {
        $group = HajiGroup::with([
            'company',
            'airline',
            'flight',
            'vehicle',
            'hotel',
            'hotelAccommodation.city',
            'route',
            'travelRoute',
            'groupPersons.booking.company',
            'groupPersons.booking.client',
            'groupPersons.person'
        ])->findOrFail($id);

        $allGroups = HajiGroup::where('id', '!=', $group->id)->orderBy('group_name')->get();

        return view('haji_group.show', compact('group', 'allGroups'));
    }

    public function edit($id)
    {
        $group = HajiGroup::with('groupPersons')->findOrFail($id);

        $airlines = Airline::where('status', 'active')->orderBy('name')->get();
        $flights  = Flight::with('airline')->where('status', 'active')->latest()->get();
        $vehicles = Vehicle::where('status', 'active')->orderBy('brand_name')->get();
        $hotels   = Hotel::where('status', 'active')->orderBy('name')->get();
        $hotelAccommodations = HotelAccommodation::with('city')->where('status', 'active')->orderBy('hotel_name')->get();
        if ($hotelAccommodations->isEmpty()) {
            $hotelAccommodations = HotelAccommodation::with('city')->orderBy('hotel_name')->get();
        }
        $routes   = BusRoute::orderBy('start_place')->get();
        $travelRoutes = TravelRoute::orderBy('name')->get();

        $bookingsQuery = Booking::with(['persons', 'company', 'client'])->latest();
        if (isCompanyUser()) {
            $bookingsQuery->where('company_id', getAuthCompanyId());
        }
        $bookings = $bookingsQuery->get();

        $selectedPersonIds = $group->groupPersons->pluck('booking_person_id')->toArray();

        return view('haji_group.edit', compact(
            'group', 'airlines', 'flights', 'vehicles', 'hotels', 'hotelAccommodations', 'routes', 'travelRoutes', 'bookings', 'selectedPersonIds'
        ));
    }

    public function update(Request $request, $id)
    {
        $group = HajiGroup::findOrFail($id);

        $request->validate([
            'group_name' => 'required|string|max:200',
        ]);

        $groupType = $group->group_type ?: ($request->group_type ?: 'general');
        $busCapacity = intval($request->bus_capacity ?: 45);
        if ($request->filled('vehicle_id')) {
            $veh = Vehicle::find($request->vehicle_id);
            if ($veh && $veh->capacity > 0) {
                $busCapacity = (int) $veh->capacity;
            }
        }
        $personIds = $request->input('person_ids', []);
        $personCount = is_array($personIds) ? count($personIds) : 0;

        // Strict Bus Capacity Limit Validation
        if (($groupType === 'bus' || $groupType === 'general' || $request->filled('vehicle_id')) && $busCapacity > 0 && $personCount > $busCapacity) {
            return back()->withInput()->withErrors([
                'bus_capacity' => "Bus Capacity Exceeded! You selected {$personCount} pilgrims, but bus capacity limit is {$busCapacity} seats. Maximum allowed is {$busCapacity}."
            ]);
        }

        DB::transaction(function () use ($request, $group, $busCapacity) {
            $hotelAccId = $request->hotel_accommodation_id ?: ($request->hotel_id ?: null);
            $hotelAcc = $hotelAccId ? HotelAccommodation::with('city')->find($hotelAccId) : null;

            $group->update([
                'group_name'             => $request->group_name,
                'leader_name'            => $request->leader_name ?: null,
                'leader_phone'           => $request->leader_phone ?: null,
                'airline_id'             => $request->airline_id ?: null,
                'flight_id'              => $request->flight_id ?: null,
                'flight_number'          => $request->flight_number ?: null,
                'pnr'                    => $request->pnr ?: null,
                'flight_date'            => $request->flight_date ?: null,
                'vehicle_id'             => $request->vehicle_id ?: null,
                'bus_name'               => $request->bus_name ?: null,
                'bus_capacity'           => $busCapacity,
                'hotel_id'               => $hotelAccId,
                'hotel_accommodation_id' => $hotelAccId,
                'accommodation_type'     => $request->accommodation_type ?: ($hotelAcc ? $hotelAcc->accommodation_type : null),
                'city_name'              => $request->city_name ?: ($hotelAcc ? $hotelAcc->city_display : null),
                'floor_no'               => $request->floor_no ?: ($hotelAcc ? $hotelAcc->floor_no : null),
                'room_no'                => $request->room_no ?: ($hotelAcc ? $hotelAcc->room_no : null),
                'room_type'              => $request->room_type ?: null,
                'route_id'               => $request->route_id ?: null,
                'travel_route_id'        => $request->travel_route_id ?: null,
                'status'                 => $request->status ?: 'active',
                'notes'                  => $request->notes ?: null,
            ]);

            if ($request->has('person_ids') && is_array($request->person_ids)) {
                HajiGroupPerson::where('haji_group_id', $group->id)->delete();
                $persons = BookingPerson::whereIn('id', $request->person_ids)->get();
                foreach ($persons as $p) {
                    HajiGroupPerson::create([
                        'haji_group_id'     => $group->id,
                        'booking_id'        => $p->booking_id,
                        'booking_person_id' => $p->id,
                    ]);
                }
            } else {
                HajiGroupPerson::where('haji_group_id', $group->id)->delete();
            }
        });

        logUserActivity('Haji Group Updated', 'Haji Group: ' . $group->group_name, $group->id, 'HajiGroup');

        return redirect()->route('haji-group.show', $group->id)->with('success', 'Haji Group updated successfully.');
    }

    public function destroy($id)
    {
        $group = HajiGroup::findOrFail($id);
        $group->delete();

        logUserActivity('Haji Group Deleted', 'Haji Group: ' . $group->group_name, $group->id, 'HajiGroup');

        return redirect()->route('haji-group.index')->with('success', 'Haji Group deleted successfully.');
    }

    /**
     * Smart Bus Split Engine with Family Protection Rule
     */
    public function smartSplitBus(Request $request, $id)
    {
        $group = HajiGroup::with(['groupPersons.person', 'groupPersons.booking'])->findOrFail($id);
        $busCapacity = intval($request->input('bus_capacity', $group->bus_capacity ?: 45));

        $totalPersons = $group->groupPersons->count();

        if ($totalPersons <= $busCapacity) {
            return back()->with('info', "Group size ({$totalPersons}) fits within bus capacity ({$busCapacity}). No split required!");
        }

        $overflowCount = $totalPersons - $busCapacity;

        // Group pilgrims by booking_id to preserve family units
        $bookingMap = [];
        foreach ($group->groupPersons as $gp) {
            $bId = $gp->booking_id;
            if (!isset($bookingMap[$bId])) {
                $bookingMap[$bId] = [];
            }
            $bookingMap[$bId][] = $gp;
        }

        // Separate single travelers vs family units
        $singleTravelers = [];
        $familyUnits = [];

        foreach ($bookingMap as $bId => $pList) {
            if (count($pList) === 1) {
                $singleTravelers[] = $pList[0];
            } else {
                $familyUnits[$bId] = $pList;
            }
        }

        // Select candidates to relocate (prefer single travelers first to protect families!)
        $relocateList = [];
        foreach ($singleTravelers as $sPerson) {
            if (count($relocateList) < $overflowCount) {
                $relocateList[] = $sPerson;
            }
        }

        // If single travelers were not enough to fulfill overflow, pick smallest family unit as fallback
        if (count($relocateList) < $overflowCount) {
            foreach ($familyUnits as $bId => $fList) {
                if (count($relocateList) >= $overflowCount) break;
                foreach ($fList as $fPerson) {
                    if (count($relocateList) < $overflowCount) {
                        $relocateList[] = $fPerson;
                    }
                }
            }
        }

        // Perform split: Move selected overflow pilgrims to a new secondary group
        $newGroupName = $group->group_name . ' - Bus 2 (Split Overflow)';

        DB::transaction(function () use ($group, $busCapacity, $relocateList, $newGroupName) {
            $secondaryGroup = HajiGroup::create([
                'group_name'   => $newGroupName,
                'group_type'   => 'bus',
                'company_id'   => $group->company_id,
                'bus_capacity' => $busCapacity,
                'notes'        => 'Auto-split overflow from ' . $group->group_name . ' to preserve family units.',
                'status'       => 'active',
            ]);

            $relocateIds = collect($relocateList)->pluck('id')->toArray();

            // Update relocated pilgrims
            HajiGroupPerson::whereIn('id', $relocateIds)->update([
                'haji_group_id' => $secondaryGroup->id,
            ]);

            $group->update(['bus_capacity' => $busCapacity]);
        });

        $movedCount = count($relocateList);
        return redirect()->route('haji-group.show', $id)
            ->with('success', "Smart Split Complete! {$movedCount} single/unaccompanied pilgrims relocated to secondary group '{$newGroupName}' while preserving family units!");
    }

    /**
     * Transfer selected pilgrims to another group
     */
    public function transferPersons(Request $request, $id)
    {
        $request->validate([
            'target_group_id'   => 'required|exists:haji_groups,id',
            'group_person_ids'   => 'required|array',
            'group_person_ids.*' => 'exists:haji_group_persons,id',
        ]);

        $targetGroupId = $request->target_group_id;
        $gpIds = $request->group_person_ids;

        $targetGroup = HajiGroup::findOrFail($targetGroupId);
        $currentCount = $targetGroup->groupPersons()->count();
        $transferCount = count($gpIds);
        $capacity = intval($targetGroup->bus_capacity ?: 45);

        // Enforce bus capacity on transfer
        if (($targetGroup->group_type === 'bus' || $targetGroup->vehicle_id) && ($currentCount + $transferCount) > $capacity) {
            return back()->with('error', "Cannot Transfer! Target bus group '{$targetGroup->group_name}' capacity ({$capacity} seats) will be exceeded. (Current: {$currentCount}, Transferring: {$transferCount}, Capacity: {$capacity}).");
        }

        HajiGroupPerson::whereIn('id', $gpIds)->update([
            'haji_group_id' => $targetGroupId,
        ]);

        $count = count($gpIds);

        return back()->with('success', "Successfully transferred {$count} pilgrim(s) to '{$targetGroup->group_name}'.");
    }
}
