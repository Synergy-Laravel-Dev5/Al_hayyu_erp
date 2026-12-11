<?php

namespace App\Http\Controllers;

use App\Models\HajiGroup;
use App\Models\HajiGroupPerson;
use App\Models\HotelAccommodation;
use App\Models\BookingPerson;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoomAllocationController extends Controller
{
    /**
     * Standard Bed Capacity Mapping by Room Type
     */
    public const CAPACITY_MAP = [
        'single'  => 1,
        'double'  => 2,
        'triple'  => 3,
        'quad'    => 4,
        'quint'   => 5,
        'six'     => 6,
        'sharing' => 6,
        'suite'   => 2,
    ];

    /**
     * Main Room Allocation Workspace Hub
     */
    public function index(Request $request)
    {
        $hotelAccQuery = HotelAccommodation::with(['city'])->where('status', 'active');
        if (isCompanyUser()) {
            $hotelAccQuery->where('company_id', getAuthCompanyId());
        }
        $hotelAccommodations = $hotelAccQuery->orderBy('hotel_name')->get();
        if ($hotelAccommodations->isEmpty()) {
            $hotelAccommodations = HotelAccommodation::with(['city'])->orderBy('hotel_name')->get();
        }

        $hajiGroupQuery = HajiGroup::with(['persons', 'hotelAccommodation'])->where('status', 'active');
        if (isCompanyUser()) {
            $hajiGroupQuery->where('company_id', getAuthCompanyId());
        }
        $hajiGroups = $hajiGroupQuery->orderBy('group_name')->get();

        $selectedHotelId = $request->get('hotel_accommodation_id');
        $selectedGroupId = $request->get('haji_group_id');

        // Defaults if not selected: pick first group or hotel if available
        if (!$selectedGroupId && $hajiGroups->isNotEmpty()) {
            $selectedGroupId = $hajiGroups->first()->id;
        }

        $selectedGroup = $selectedGroupId ? HajiGroup::with(['groupPersons.person.booking', 'hotelAccommodation'])->find($selectedGroupId) : null;

        // If hotel is not explicitly selected in query, try to get from group's assigned hotel
        if (!$selectedHotelId && $selectedGroup && $selectedGroup->hotel_accommodation_id) {
            $selectedHotelId = $selectedGroup->hotel_accommodation_id;
        } elseif (!$selectedHotelId && $hotelAccommodations->isNotEmpty()) {
            $selectedHotelId = $hotelAccommodations->first()->id;
        }

        $selectedHotel = $selectedHotelId ? HotelAccommodation::with(['city'])->find($selectedHotelId) : null;

        // Build Hotel Structured Rooms Matrix
        $hotelRooms = $this->buildHotelRoomsMatrix($selectedHotel, $selectedGroupId);

        // Fetch unallocated & allocated pilgrims for selected Haji Group
        $groupData = $this->getHajiGroupPilgrimsData($selectedGroup, $selectedHotel);

        return view('room_allocation.index', compact(
            'hotelAccommodations',
            'hajiGroups',
            'selectedHotel',
            'selectedGroup',
            'selectedHotelId',
            'selectedGroupId',
            'hotelRooms',
            'groupData'
        ));
    }

    /**
     * Build Hotel Rooms with Live Capacity & Current Group Occupants
     */
    private function buildHotelRoomsMatrix(?HotelAccommodation $hotel, ?int $hajiGroupId): array
    {
        if (!$hotel) {
            return [];
        }

        $rooms = [];
        $floorDetails = $hotel->floor_details ?: [];

        // If floor_details array is configured
        if (!empty($floorDetails) && is_array($floorDetails)) {
            foreach ($floorDetails as $fl) {
                $fNo = trim((string)($fl['floor_no'] ?? '1'));
                $rType = trim((string)($fl['room_type'] ?? 'Quad'));
                $rNums = (array)($fl['room_numbers'] ?? []);

                if (empty($rNums)) {
                    $numRooms = (int)($fl['number_of_rooms'] ?? 1);
                    for ($i = 1; $i <= $numRooms; $i++) {
                        $rNums[] = $fNo . str_pad($i, 2, '0', STR_PAD_LEFT);
                    }
                }

                $cap = self::resolveCapacity($rType);

                foreach ($rNums as $rn) {
                    $rnClean = trim((string)$rn);
                    if ($rnClean === '') continue;

                    $key = $hotel->id . '_' . $fNo . '_' . $rnClean;
                    $rooms[$key] = [
                        'hotel_id'       => $hotel->id,
                        'hotel_name'     => $hotel->hotel_name,
                        'floor_no'       => $fNo,
                        'room_number'    => $rnClean,
                        'room_type'      => $rType,
                        'bed_capacity'   => $cap,
                        'occupied_count' => 0,
                        'room_gender'    => 'Any',
                        'occupants'      => [],
                    ];
                }
            }
        } elseif (!empty($hotel->room_numbers) && is_array($hotel->room_numbers)) {
            $fNo = trim((string)($hotel->floor_no ?: '1'));
            $rType = trim((string)($hotel->room_type ?: 'Quad'));
            $cap = self::resolveCapacity($rType);

            foreach ($hotel->room_numbers as $rn) {
                $rnClean = trim((string)$rn);
                if ($rnClean === '') continue;

                $key = $hotel->id . '_' . $fNo . '_' . $rnClean;
                $rooms[$key] = [
                    'hotel_id'       => $hotel->id,
                    'hotel_name'     => $hotel->hotel_name,
                    'floor_no'       => $fNo,
                    'room_number'    => $rnClean,
                    'room_type'      => $rType,
                    'bed_capacity'   => $cap,
                    'occupied_count' => 0,
                    'room_gender'    => 'Any',
                    'occupants'      => [],
                ];
            }
        } else {
            // Fallback default rooms if hotel doesn't have custom room numbers yet
            $fNo = trim((string)($hotel->floor_no ?: '1'));
            $rType = trim((string)($hotel->room_type ?: 'Quad'));
            $cap = self::resolveCapacity($rType);
            $numRooms = max(4, (int)($hotel->number_of_rooms ?: 4));

            for ($i = 1; $i <= $numRooms; $i++) {
                $rnClean = $fNo . str_pad($i, 2, '0', STR_PAD_LEFT);
                $key = $hotel->id . '_' . $fNo . '_' . $rnClean;
                $rooms[$key] = [
                    'hotel_id'       => $hotel->id,
                    'hotel_name'     => $hotel->hotel_name,
                    'floor_no'       => $fNo,
                    'room_number'    => $rnClean,
                    'room_type'      => $rType,
                    'bed_capacity'   => $cap,
                    'occupied_count' => 0,
                    'room_gender'    => 'Any',
                    'occupants'      => [],
                ];
            }
        }

        // Query all occupants assigned to these rooms across this hotel
        $assignedGroupPersons = HajiGroupPerson::with(['person', 'group', 'booking'])
            ->where(function ($q) use ($hotel) {
                $q->where('hotel_accommodation_id', $hotel->id)
                  ->orWhere('hotel_name', $hotel->hotel_name);
            })
            ->whereNotNull('room_number')
            ->where('room_number', '!=', '')
            ->where('room_number', '!=', 'PENDING')
            ->get();

        foreach ($assignedGroupPersons as $gp) {
            $fNo = trim((string)($gp->floor_no ?: '1'));
            $rNum = trim((string)$gp->room_number);
            $key = $hotel->id . '_' . $fNo . '_' . $rNum;

            if (!isset($rooms[$key])) {
                // If room was dynamically entered or not in floor list
                $rooms[$key] = [
                    'hotel_id'       => $hotel->id,
                    'hotel_name'     => $hotel->hotel_name,
                    'floor_no'       => $fNo,
                    'room_number'    => $rNum,
                    'room_type'      => $gp->room_type ?: 'Quad',
                    'bed_capacity'   => self::resolveCapacity($gp->room_type ?: 'Quad'),
                    'occupied_count' => 0,
                    'room_gender'    => $gp->room_gender ?: 'Any',
                    'occupants'      => [],
                ];
            }

            $person = $gp->person;
            $gender = $person ? ucfirst(strtolower($person->gender ?? 'Male')) : 'Male';

            $rooms[$key]['occupied_count']++;
            if (!empty($gp->room_gender)) {
                $rooms[$key]['room_gender'] = $gp->room_gender;
            }

            $rooms[$key]['occupants'][] = [
                'group_person_id'   => $gp->id,
                'haji_group_id'     => $gp->haji_group_id,
                'group_name'        => $gp->group->group_name ?? 'Group #' . $gp->haji_group_id,
                'is_current_group'  => $hajiGroupId && ($gp->haji_group_id == $hajiGroupId),
                'person_id'         => $gp->booking_person_id,
                'name'              => $person ? ($person->full_name ?: trim($person->given_name . ' ' . $person->surname)) : 'Pilgrim #' . $gp->booking_person_id,
                'gender'            => $gender,
                'passport_number'   => $person->passport_number ?? '—',
                'cnic'              => $person->cnic ?? '—',
                'hajj_app_no'       => $person->hajj_app_no ?? '—',
                'booking_number'    => $gp->booking ? ($gp->booking->booking_number ?? '#BK-' . $gp->booking_id) : '—',
                'seat_number'       => $gp->seat_number,
                'bed_number'        => $gp->bed_number,
                'room_number'       => $gp->room_number,
            ];
        }

        // Add available beds and flags to each room
        foreach ($rooms as &$rm) {
            $rm['available_beds'] = max(0, $rm['bed_capacity'] - $rm['occupied_count']);
            $rm['is_full'] = $rm['occupied_count'] >= $rm['bed_capacity'];
            $rm['is_overbooked'] = $rm['occupied_count'] > $rm['bed_capacity'];

            // Infer Room Gender if not explicitly set
            if ($rm['room_gender'] === 'Any' && !empty($rm['occupants'])) {
                $genders = array_unique(array_column($rm['occupants'], 'gender'));
                if (count($genders) === 1) {
                    $rm['room_gender'] = $genders[0];
                } elseif (count($genders) > 1) {
                    $rm['room_gender'] = 'Mixed / Family';
                }
            }
        }
        unset($rm);

        // Sort rooms by floor number, then by room number
        uasort($rooms, function ($a, $b) {
            if ($a['floor_no'] !== $b['floor_no']) {
                return strnatcasecmp($a['floor_no'], $b['floor_no']);
            }
            return strnatcasecmp($a['room_number'], $b['room_number']);
        });

        return $rooms;
    }

    /**
     * Get Pilgrims breakdown for Haji Group
     */
    private function getHajiGroupPilgrimsData(?HajiGroup $group, ?HotelAccommodation $hotel): array
    {
        if (!$group) {
            return [
                'unallocated' => [],
                'allocated'   => [],
                'total_count' => 0,
                'male_count'  => 0,
                'female_count'=> 0,
                'families'    => [],
            ];
        }

        $groupPersons = HajiGroupPerson::with(['person', 'booking.persons'])
            ->where('haji_group_id', $group->id)
            ->get();

        $unallocated = [];
        $allocated = [];
        $maleCount = 0;
        $femaleCount = 0;
        $families = [];

        foreach ($groupPersons as $gp) {
            $p = $gp->person;
            if (!$p) continue;

            $gender = ucfirst(strtolower($p->gender ?? 'Male'));
            if ($gender === 'Female') {
                $femaleCount++;
            } else {
                $maleCount++;
            }

            $bk = $gp->booking;
            $familyId = $bk ? $bk->id : 0;
            $familyPaxCount = $bk && $bk->persons ? $bk->persons->count() : 1;
            $isFamily = $familyPaxCount > 1;

            if (!isset($families[$familyId])) {
                $families[$familyId] = [
                    'booking_id'     => $familyId,
                    'booking_number' => $bk->booking_number ?? '#BK-' . $familyId,
                    'client_name'    => $bk->client->name ?? ($bk->company->company_name ?? 'Family Group'),
                    'total_members'  => $familyPaxCount,
                    'members'        => [],
                ];
            }

            $pilgrimInfo = [
                'group_person_id'   => $gp->id,
                'haji_group_id'     => $gp->haji_group_id,
                'person_id'         => $p->id,
                'booking_id'        => $p->booking_id,
                'booking_number'    => $bk->booking_number ?? '#BK-' . $p->booking_id,
                'client_name'       => $bk->client->name ?? ($bk->company->company_name ?? '—'),
                'full_name'         => $p->full_name ?: trim($p->given_name . ' ' . $p->surname),
                'passport_number'   => $p->passport_number ?: '—',
                'cnic'              => $p->cnic ?: '—',
                'hajj_app_no'       => $p->hajj_app_no ?: '—',
                'gender'            => $gender,
                'phone'             => $p->phone ?: '—',
                'photo'             => $p->photo,
                'is_family'         => $isFamily,
                'family_count'      => $familyPaxCount,
                'room_number'       => $gp->room_number,
                'room_type'         => $gp->room_type,
                'floor_no'          => $gp->floor_no,
                'bed_number'        => $gp->bed_number,
                'hotel_name'        => $gp->hotel_name ?: ($hotel->hotel_name ?? '—'),
            ];

            $families[$familyId]['members'][] = $pilgrimInfo;

            $isUnassigned = empty($gp->room_number) || in_array(strtoupper(trim((string)$gp->room_number)), ['PENDING', 'UNASSIGNED', '—', '-']);

            if ($isUnassigned) {
                $unallocated[] = $pilgrimInfo;
            } else {
                $allocated[] = $pilgrimInfo;
            }
        }

        return [
            'unallocated' => $unallocated,
            'allocated'   => $allocated,
            'total_count' => count($groupPersons),
            'male_count'  => $maleCount,
            'female_count'=> $femaleCount,
            'families'    => $families,
        ];
    }

    /**
     * Resolve Bed Capacity by Room Type
     */
    public static function resolveCapacity(?string $roomType): int
    {
        if (empty($roomType)) {
            return 4; // default Quad
        }
        $key = strtolower(trim($roomType));
        return self::CAPACITY_MAP[$key] ?? 4;
    }

    /**
     * Assign Pilgrims to a specific Room
     */
    public function assignRoom(Request $request)
    {
        $request->validate([
            'haji_group_id'           => 'required|exists:haji_groups,id',
            'hotel_accommodation_id'  => 'required|exists:hotel_accommodations,id',
            'group_person_ids'        => 'required|array|min:1',
            'group_person_ids.*'      => 'required|exists:haji_group_persons,id',
            'room_number'             => 'required|string|max:50',
            'floor_no'                => 'nullable|string|max:50',
            'room_type'               => 'nullable|string|max:50',
            'room_gender'             => 'nullable|string|max:50',
            'allocation_notes'        => 'nullable|string|max:500',
        ]);

        $hajiGroupId = (int)$request->haji_group_id;
        $hotelAccId = (int)$request->hotel_accommodation_id;
        $roomNumber = trim($request->room_number);
        $floorNo = trim($request->floor_no ?: '1');
        $roomType = trim($request->room_type ?: 'Quad');
        $roomGender = trim($request->room_gender ?: 'Any');
        $notes = trim($request->allocation_notes ?: '');

        $hotelAcc = HotelAccommodation::findOrFail($hotelAccId);
        $group = HajiGroup::findOrFail($hajiGroupId);

        $selectedCount = count($request->group_person_ids);
        $capacity = self::resolveCapacity($roomType);

        // Check current occupants in this room for this hotel
        $existingOccupants = HajiGroupPerson::with('person')
            ->where(function ($q) use ($hotelAccId, $hotelAcc) {
                $q->where('hotel_accommodation_id', $hotelAccId)
                  ->orWhere('hotel_name', $hotelAcc->hotel_name);
            })
            ->where('room_number', $roomNumber)
            ->whereNotIn('id', $request->group_person_ids)
            ->get();

        $existingCount = $existingOccupants->count();
        $totalProjected = $existingCount + $selectedCount;

        // Soft warning or cap check (we allow over-capacity if user insists or we can increase bed capacity)
        $isOver = $totalProjected > $capacity;

        // Perform assignment inside transaction
        DB::transaction(function () use (
            $request,
            $hotelAcc,
            $roomNumber,
            $floorNo,
            $roomType,
            $roomGender,
            $notes
        ) {
            foreach ($request->group_person_ids as $idx => $gpId) {
                $gp = HajiGroupPerson::find($gpId);
                if ($gp) {
                    $gp->hotel_accommodation_id = $hotelAcc->id;
                    $gp->hotel_name             = $hotelAcc->hotel_name;
                    $gp->floor_no               = $floorNo;
                    $gp->room_number            = $roomNumber;
                    $gp->room_type              = $roomType;
                    $gp->room_gender            = $roomGender;
                    $gp->bed_number             = 'Bed ' . ($idx + 1);
                    $gp->allocation_notes       = $notes ?: null;
                    $gp->save();
                }
            }

            // Sync HajiGroup if it doesn't have hotel linked yet
            $group = HajiGroup::find($request->haji_group_id);
            if ($group && (empty($group->hotel_accommodation_id) || empty($group->hotel_name))) {
                $group->hotel_accommodation_id = $hotelAcc->id;
                $group->hotel_id               = $hotelAcc->id;
                $group->accommodation_type     = $hotelAcc->accommodation_type;
                $group->city_name              = $hotelAcc->city_display;
                $group->save();
            }
        });

        $msg = "Successfully allocated {$selectedCount} pilgrim(s) to Room {$roomNumber} ({$hotelAcc->hotel_name} - Floor {$floorNo}).";
        if ($isOver) {
            $msg .= " Note: Room is currently at {$totalProjected}/{$capacity} beds.";
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
            ]);
        }

        return redirect()->route('room-allocation.index', [
            'hotel_accommodation_id' => $hotelAccId,
            'haji_group_id'          => $hajiGroupId,
        ])->with('success', $msg);
    }

    /**
     * Unassign / Release Pilgrims from Room back to Pending
     */
    public function unassignRoom(Request $request)
    {
        $request->validate([
            'group_person_ids' => 'required|array|min:1',
        ]);

        $unassignedCount = 0;
        foreach ($request->group_person_ids as $gpId) {
            $gp = HajiGroupPerson::find($gpId);
            if ($gp) {
                $gp->room_number      = null;
                $gp->bed_number        = null;
                $gp->allocation_notes = null;
                $gp->save();
                $unassignedCount++;
            }
        }

        $msg = "Released {$unassignedCount} pilgrim(s) back to Unallocated list.";

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
            ]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Smart Auto-Allocate Entire Haji Group into Hotel Accommodation
     * Matches families into same room, separates solo males & solo females
     */
    public function smartAutoAllocate(Request $request)
    {
        $request->validate([
            'haji_group_id'          => 'required|exists:haji_groups,id',
            'hotel_accommodation_id' => 'required|exists:hotel_accommodations,id',
        ]);

        $hajiGroupId = (int)$request->haji_group_id;
        $hotelAccId = (int)$request->hotel_accommodation_id;

        $hotelAcc = HotelAccommodation::findOrFail($hotelAccId);
        $group = HajiGroup::with(['groupPersons.person.booking'])->findOrFail($hajiGroupId);

        $matrix = $this->buildHotelRoomsMatrix($hotelAcc, $hajiGroupId);

        if (empty($matrix)) {
            return back()->with('error', "No configured rooms found for {$hotelAcc->hotel_name}. Please configure floor and room numbers in Hotel Accommodation first.");
        }

        // Get unallocated pilgrims of this group
        $unassignedGroupPersons = $group->groupPersons->filter(function ($gp) {
            return empty($gp->room_number) || in_array(strtoupper(trim((string)$gp->room_number)), ['PENDING', 'UNASSIGNED', '—', '-']);
        });

        if ($unassignedGroupPersons->isEmpty()) {
            return back()->with('info', "All pilgrims in {$group->group_name} already have rooms allocated.");
        }

        // Group unallocated by booking_id (family preservation)
        $familyGroups = [];
        $soloMales = [];
        $soloFemales = [];

        foreach ($unassignedGroupPersons as $gp) {
            $p = $gp->person;
            $bId = $gp->booking_id;
            $familyTotal = $gp->booking && $gp->booking->persons ? $gp->booking->persons->count() : 1;

            if ($familyTotal > 1) {
                $familyGroups[$bId][] = $gp;
            } else {
                $gender = strtolower($p->gender ?? 'male');
                if ($gender === 'female') {
                    $soloFemales[] = $gp;
                } else {
                    $soloMales[] = $gp;
                }
            }
        }

        $allocatedCount = 0;

        DB::transaction(function () use (
            &$matrix,
            $hotelAcc,
            $familyGroups,
            $soloMales,
            $soloFemales,
            &$allocatedCount
        ) {
            // 1. Allocate Families together into available rooms with sufficient capacity
            foreach ($familyGroups as $bId => $fMembers) {
                $fCount = count($fMembers);
                $targetRoomKey = null;

                // Find a completely empty or suitable room that can fit this whole family
                foreach ($matrix as $k => $rm) {
                    if ($rm['available_beds'] >= $fCount && ($rm['occupied_count'] === 0 || $rm['room_gender'] === 'Mixed / Family')) {
                        $targetRoomKey = $k;
                        break;
                    }
                }

                // If no exact fit, find room with maximum available beds
                if (!$targetRoomKey) {
                    foreach ($matrix as $k => $rm) {
                        if ($rm['available_beds'] > 0) {
                            $targetRoomKey = $k;
                            break;
                        }
                    }
                }

                if ($targetRoomKey) {
                    $rm = &$matrix[$targetRoomKey];
                    foreach ($fMembers as $idx => $gp) {
                        $gp->hotel_accommodation_id = $hotelAcc->id;
                        $gp->hotel_name             = $hotelAcc->hotel_name;
                        $gp->floor_no               = $rm['floor_no'];
                        $gp->room_number            = $rm['room_number'];
                        $gp->room_type              = $rm['room_type'];
                        $gp->room_gender            = 'Family';
                        $gp->bed_number             = 'Bed ' . ($rm['occupied_count'] + 1);
                        $gp->save();

                        $rm['occupied_count']++;
                        $rm['available_beds'] = max(0, $rm['bed_capacity'] - $rm['occupied_count']);
                        $rm['room_gender'] = 'Family';
                        $allocatedCount++;
                    }
                }
            }

            // 2. Allocate Solo Females together (Female-only Rooms)
            foreach ($soloFemales as $gp) {
                $targetRoomKey = null;
                // Look for existing female room with available beds
                foreach ($matrix as $k => $rm) {
                    if ($rm['available_beds'] > 0 && ($rm['room_gender'] === 'Female' || $rm['occupied_count'] === 0)) {
                        $targetRoomKey = $k;
                        break;
                    }
                }

                if ($targetRoomKey) {
                    $rm = &$matrix[$targetRoomKey];
                    $gp->hotel_accommodation_id = $hotelAcc->id;
                    $gp->hotel_name             = $hotelAcc->hotel_name;
                    $gp->floor_no               = $rm['floor_no'];
                    $gp->room_number            = $rm['room_number'];
                    $gp->room_type              = $rm['room_type'];
                    $gp->room_gender            = 'Female';
                    $gp->bed_number             = 'Bed ' . ($rm['occupied_count'] + 1);
                    $gp->save();

                    $rm['occupied_count']++;
                    $rm['available_beds'] = max(0, $rm['bed_capacity'] - $rm['occupied_count']);
                    $rm['room_gender'] = 'Female';
                    $allocatedCount++;
                }
            }

            // 3. Allocate Solo Males together (Male-only Rooms)
            foreach ($soloMales as $gp) {
                $targetRoomKey = null;
                // Look for existing male room with available beds
                foreach ($matrix as $k => $rm) {
                    if ($rm['available_beds'] > 0 && ($rm['room_gender'] === 'Male' || $rm['occupied_count'] === 0)) {
                        $targetRoomKey = $k;
                        break;
                    }
                }

                if ($targetRoomKey) {
                    $rm = &$matrix[$targetRoomKey];
                    $gp->hotel_accommodation_id = $hotelAcc->id;
                    $gp->hotel_name             = $hotelAcc->hotel_name;
                    $gp->floor_no               = $rm['floor_no'];
                    $gp->room_number            = $rm['room_number'];
                    $gp->room_type              = $rm['room_type'];
                    $gp->room_gender            = 'Male';
                    $gp->bed_number             = 'Bed ' . ($rm['occupied_count'] + 1);
                    $gp->save();

                    $rm['occupied_count']++;
                    $rm['available_beds'] = max(0, $rm['bed_capacity'] - $rm['occupied_count']);
                    $rm['room_gender'] = 'Male';
                    $allocatedCount++;
                }
            }
        });

        return redirect()->route('room-allocation.index', [
            'hotel_accommodation_id' => $hotelAccId,
            'haji_group_id'          => $hajiGroupId,
        ])->with('success', "Smart Allocation complete! {$allocatedCount} pilgrim(s) successfully placed into rooms with family and gender protection rules applied.");
    }

    /**
     * Ajax Live Lookup for Pilgrims in Group
     */
    public function searchGroupPilgrims(Request $request)
    {
        $groupId = $request->get('haji_group_id');
        $term = trim($request->get('term', ''));

        if (!$groupId) {
            return response()->json(['success' => false, 'pilgrims' => []]);
        }

        $query = HajiGroupPerson::with(['person', 'booking'])
            ->where('haji_group_id', $groupId);

        if (!empty($term)) {
            $query->whereHas('person', function ($q) use ($term) {
                $q->where('full_name', 'like', "%{$term}%")
                  ->orWhere('passport_number', 'like', "%{$term}%")
                  ->orWhere('cnic', 'like', "%{$term}%")
                  ->orWhere('hajj_app_no', 'like', "%{$term}%");
            });
        }

        $items = $query->take(30)->get();

        $list = [];
        foreach ($items as $gp) {
            $p = $gp->person;
            $list[] = [
                'group_person_id' => $gp->id,
                'name'            => $p ? ($p->full_name ?: trim($p->given_name . ' ' . $p->surname)) : 'Pilgrim #' . $gp->booking_person_id,
                'gender'          => $p ? ucfirst(strtolower($p->gender ?? 'Male')) : 'Male',
                'passport'        => $p->passport_number ?? '—',
                'cnic'            => $p->cnic ?? '—',
                'room_number'     => $gp->room_number,
                'is_allocated'    => !empty($gp->room_number),
            ];
        }

        return response()->json([
            'success'  => true,
            'pilgrims' => $list,
            'count'    => count($list),
        ]);
    }
}
