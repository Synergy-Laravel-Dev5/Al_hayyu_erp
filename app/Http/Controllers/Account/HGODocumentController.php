<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AccountUser;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AccountUserActivity;

use App\Models\AccommodationDocument;
use App\Models\FoodDocument;
use App\Models\HGODocument;
use App\Models\OtherdDocument;
use App\Models\TransportationDocument;
use App\Models\ZoneDocument;
use Illuminate\Support\Facades\Auth;

use Illuminate\Http\Request;

class HGODocumentController extends Controller
{

    // public function show()
    // {
    //     $accommodation_documents = AccommodationDocument::get();
    //     $transportation_documents = TransportationDocument::get();
    //     $food_documents = FoodDocument::get();
    //     $other_documents = OtherdDocument::get();
    //     return view('account.hgo_document.index', compact('accommodation_documents', 'transportation_documents', 'food_documents', 'other_documents'));
    // }

    public function show()
    {
        $user = Auth::guard('account')->user();
        $seasonId = session('selected_hajj_season_id');
        if (!$seasonId) {
            $activeSeason = \App\Models\HajjSeason::getActiveSeason();
            $seasonId = $activeSeason ? $activeSeason->id : null;
        }

        $filter = function($query) use ($seasonId) {
            return $query->where(function($q) use ($seasonId) {
                $q->where('hajj_season_id', $seasonId);
                if ($seasonId) {
                    $season = \App\Models\HajjSeason::find($seasonId);
                    if ($season) {
                        $q->orWhere('hajj_year', $season->year);
                    }
                }
            });
        };

        if ($user->role_id == 2) {
            // Role 2 -> Only own data
            $accommodation_documents = $filter(AccommodationDocument::where('user_id', $user->id))->get();
            $transportation_documents = $filter(TransportationDocument::where('user_id', $user->id))->get();
            $food_documents = $filter(FoodDocument::where('user_id', $user->id))->get();
            $other_documents = $filter(OtherdDocument::where('user_id', $user->id))->get();
            $zone_documents = $filter(ZoneDocument::where('user_id', $user->id))->get();
        } else {
            // Other roles -> All data
            $accommodation_documents = $filter(AccommodationDocument::query())->get();
            $transportation_documents = $filter(TransportationDocument::query())->get();
            $food_documents = $filter(FoodDocument::query())->get();
            $other_documents = $filter(OtherdDocument::query())->get();
            $zone_documents = $filter(ZoneDocument::query())->get();
        }

        return view('account.hgo_document.index', compact(
            'accommodation_documents',
            'transportation_documents',
            'food_documents',
            'other_documents',
            'zone_documents'
        ));
    }


    public function create()
    {
        $agents = AccountUser::where('role_id', 2)->get();
        $seasons = \App\Models\HajjSeason::orderBy('year', 'desc')->get();
        $selectedSeasonId = session('selected_hajj_season_id');
        return view('account.hgo_document.create', compact('agents', 'seasons', 'selectedSeasonId'));
    }
   
    public function store(Request $request)
{
    $request->validate([
        'user_id'        => 'required|exists:account_users,id',
        'hajj_season_id' => 'required|exists:hajj_seasons,id',
    ], [
        'user_id.required'        => 'Please select an HGO.',
        'user_id.exists'          => 'Selected HGO is invalid.',
        'hajj_season_id.required' => 'Please select a Hajj Season.',
        'hajj_season_id.exists'    => 'Selected Hajj Season is invalid.',
    ]);

    $season = \App\Models\HajjSeason::find($request->hajj_season_id);
    $hajjYear = $season ? $season->year : null;

    // 🔹 Check if record already exists
    $exists = AccommodationDocument::where('user_id', $request->user_id)
                ->where('hajj_season_id', $request->hajj_season_id)
                ->exists();

    if ($exists) {
        return redirect()
            ->back()
            ->with('error', 'Documents for this HGO and Hajj Season already exist!');
    }

    // 1️⃣ Accommodation
    $accommodationFields = [
        'azizia_agreement',
        'azizia_voucher',
        'makkah_agreement',
        'makkah_voucher',
        'madina_agreement',
        'madina_voucher',
    ];

    AccommodationDocument::create(
        $this->uploadDocuments(
            $request,
            'accommodation',
            $accommodationFields,
            'assets/accommodation_document'
        )
    );

    // 2️⃣ Transportation
    $transportationFields = [
        'makkah_madina_makkah_agreement',
        'makkah_madina_makkah_voucher',
        'madina_makkah_madina_agreement',
        'madina_makkah_madina_voucher',
        'jeddah_agreement',
        'jeddah_voucher',
        'makkah_agreement',
        'makkah_voucher',
        'madina_agreement',
        'madina_voucher',
        'madina_airport_agreement',
        'madina_airport_voucher',
        'makkah_hotel_agreement',
        'makkah_hotel_voucher',
        'madina_hotel_agreement',
        'madina_hotel_voucher',
        'mashaer_agreement',
        'mashaer_voucher',
    ];

    TransportationDocument::create(
        $this->uploadDocuments(
            $request,
            'transportation',
            $transportationFields,
            'assets/transportation_document'
        )
    );

    // 3️⃣ Food
    $foodFields = [
        'azizia_agreement',
        'azizia_voucher',
        'makkah_agreement',
        'makkah_voucher',
        'madina_agreement',
        'madina_voucher',
    ];

    FoodDocument::create(
        $this->uploadDocuments(
            $request,
            'food',
            $foodFields,
            'assets/food_document'
        )
    );

      // 4️⃣ Other Documents
    $zoneFields = [
        'zone_camp_agreement_1',
        'zone_camp_voucher_1',
        'zone_camp_agreement_2',
        'zone_camp_voucher_2',
        'zone_camp_agreement_3',
        'zone_camp_voucher_3',
        'zone_camp_agreement_4',
        'zone_camp_voucher_4',
        'zone_camp_agreement_5',
        'zone_camp_voucher_5',
    ];

    ZoneDocument::create(
        $this->uploadDocuments(
            $request,
            'zone',
            $zoneFields,
            'assets/zone_documents'
        )
    );

    // 4️⃣ Other Documents
    $otherFields = [
        'roza_permit_agreement',
        'roza_permit_voucher',
        'zamzam_agreement',
        'zamzam_voucher',
        'qurbani_agreement',
        'qurbani_voucher',
        'zone_camp_agreement',
        'zone_camp_voucher',
        'spc_charges_agreement',
        'spc_charges_voucher',
        'visa_fee_agreement',
        'visa_fee_voucher',
        'rawdah_permits_agreement',
        'rawdah_permits_voucher',
        'ziarat_agreement',
        'ziarat_voucher',
        'others_custom_agreement',
        'others_custom_voucher',
    ];

    OtherdDocument::create(
        $this->uploadDocuments(
            $request,
            'other',
            $otherFields,
            'assets/other_documents'
        )
    );

    return redirect()
        ->route('account.hgo_document.show')
        ->with('success', 'Documents uploaded successfully!');
}

public function destroy($user_id, $hajj_season_id)
{
    try {
        $isYear = (strlen($hajj_season_id) == 4 && is_numeric($hajj_season_id));

        // Delete query for each model
        $deleteModel = function ($modelClass) use ($user_id, $hajj_season_id, $isYear) {
            $q = $modelClass::where('user_id', $user_id);
            if ($isYear) {
                $q->where('hajj_year', $hajj_season_id);
            } else {
                $q->where('hajj_season_id', $hajj_season_id);
            }
            $record = $q->first();

            if ($record) {
                // Also delete physical files
                foreach ($record->getAttributes() as $field => $value) {
                    if (in_array($field, ['id', 'user_id', 'hajj_season_id', 'hajj_year', 'created_at', 'updated_at', 'deleted_at'])) continue;
                    if ($value && is_string($value)) {
                        $possiblePaths = [
                            public_path("assets/accommodation_document/{$value}"),
                            public_path("assets/transportation_document/{$value}"),
                            public_path("assets/food_document/{$value}"),
                            public_path("assets/other_documents/{$value}"),
                            public_path("assets/zone_documents/{$value}"),
                        ];
                        foreach ($possiblePaths as $path) {
                            if (file_exists($path)) unlink($path);
                        }
                    }
                }
                $record->delete();
            }
        };

        $deleteModel(AccommodationDocument::class);
        $deleteModel(TransportationDocument::class);
        $deleteModel(FoodDocument::class);
        $deleteModel(OtherdDocument::class);
        $deleteModel(ZoneDocument::class);

        \App\Http\Controllers\Account\UserActivityController::log('Delete', "Deleted HGO documents for user_id: {$user_id}, season: {$hajj_season_id}");

        return back()->with('success', 'Documents deleted successfully!');
    } catch (\Throwable $th) {
        \Illuminate\Support\Facades\Log::error("HGO Document Delete Failed: " . $th->getMessage());
        return back()->with('error', 'Delete failed: ' . $th->getMessage());
    }
}


    private function uploadDocuments(Request $request, string $section, array $fields, string $path)
    {
        $season = \App\Models\HajjSeason::find($request->hajj_season_id);
        $data = [
            'user_id' => $request->user_id,
            'hajj_season_id' => $request->hajj_season_id,
            'hajj_year' => $season ? $season->year : null
        ];

        $targetDir = public_path($path);
        if (!file_exists($targetDir)) {
            mkdir($targetDir, 0777, true);
        }

        foreach ($fields as $field) {
            if ($request->hasFile("$section.$field")) {

                $file = $request->file("$section.$field");
                $fileName = time() . '_' . $field . '.' . $file->getClientOriginalExtension();
                $file->move($targetDir, $fileName);

                $data[$field] = $fileName;
            } else {
                // No file uploaded -> set null
                $data[$field] = null;
            }
        }

        return $data;
    }


    public function edit($user_id, $hajj_season_id)
    {
        $agents = AccountUser::where('role_id', 2)->get();
        $seasons = \App\Models\HajjSeason::orderBy('year', 'desc')->get();

        $isYear = (strlen($hajj_season_id) == 4 && is_numeric($hajj_season_id));

        $query = function($q) use ($user_id, $hajj_season_id, $isYear) {
            $q->where('user_id', $user_id);
            if ($isYear) {
                $q->where('hajj_year', $hajj_season_id);
            } else {
                $q->where('hajj_season_id', $hajj_season_id);
            }
            return $q;
        };

        $accommodation = $query(AccommodationDocument::query())->first();
        $transportation = $query(TransportationDocument::query())->first();
        $food = $query(FoodDocument::query())->first();
        $other = $query(OtherdDocument::query())->first();
        $zone = $query(ZoneDocument::query())->first();

        $selectedSeasonId = $isYear ? (\App\Models\HajjSeason::where('year', $hajj_season_id)->value('id')) : $hajj_season_id;

        return view('account.hgo_document.edit', compact(
            'agents',
            'seasons',
            'accommodation',
            'transportation',
            'food',
            'other',
            'zone',
            'selectedSeasonId',
            'user_id',
            'hajj_season_id'
        ));
    }





    public function update(Request $request, $user_id, $hajj_season_id)
{
    $request->validate([
        'user_id'        => 'required|exists:account_users,id',
        'hajj_season_id' => 'required|exists:hajj_seasons,id',
    ]);

    $season = \App\Models\HajjSeason::find($request->hajj_season_id);
    $newHajjYear = $season ? $season->year : null;

    $isYear = (strlen($hajj_season_id) == 4 && is_numeric($hajj_season_id));

    // 🔹 Check if new user_id + hajj_season_id combination already exists in any other record
    $exists = AccommodationDocument::where('user_id', $request->user_id)
        ->where('hajj_season_id', $request->hajj_season_id)
        ->where(function($query) use ($user_id, $hajj_season_id, $isYear) {
            $query->where('user_id', '!=', $user_id);
            if ($isYear) {
                $query->orWhere('hajj_year', '!=', $hajj_season_id);
            } else {
                $query->orWhere('hajj_season_id', '!=', $hajj_season_id);
            }
        })
        ->exists();

    if ($exists) {
        return redirect()
            ->back()
            ->with('error', 'Documents for this HGO and Hajj Season already exist!');
    }

    $findModel = function($modelClass) use ($user_id, $hajj_season_id, $isYear) {
        $q = $modelClass::where('user_id', $user_id);
        if ($isYear) {
            $q->where('hajj_year', $hajj_season_id);
        } else {
            $q->where('hajj_season_id', $hajj_season_id);
        }
        return $q->first();
    };

    // 1️⃣ Accommodation
    $accommodationFields = [
        'azizia_agreement',
        'azizia_voucher',
        'makkah_agreement',
        'makkah_voucher',
        'madina_agreement',
        'madina_voucher',
    ];

    $accommodationModel = $findModel(AccommodationDocument::class);
    $data = $this->updateDocuments($request, 'accommodation', $accommodationFields, 'accommodation_document', $accommodationModel);
    $data['user_id'] = $request->user_id;
    $data['hajj_season_id'] = $request->hajj_season_id;
    $data['hajj_year'] = $newHajjYear;

    if ($accommodationModel) {
        $accommodationModel->update($data);
    } else {
        AccommodationDocument::create($data);
    }

    // 2️⃣ Transportation
    $transportationFields = [
        'makkah_madina_makkah_agreement',
        'makkah_madina_makkah_voucher',
        'jeddah_agreement',
        'jeddah_voucher',
        'makkah_agreement',
        'makkah_voucher',
        'madina_agreement',
        'madina_voucher',
        'madina_airport_agreement',
        'madina_airport_voucher',
        'makkah_hotel_agreement',
        'makkah_hotel_voucher',
        'madina_hotel_agreement',
        'madina_hotel_voucher',
        'mashaer_agreement',
        'mashaer_voucher',
    ];

    $transportationModel = $findModel(TransportationDocument::class);
    $data = $this->updateDocuments($request, 'transportation', $transportationFields, 'transportation_document', $transportationModel);
    $data['user_id'] = $request->user_id;
    $data['hajj_season_id'] = $request->hajj_season_id;
    $data['hajj_year'] = $newHajjYear;

    if ($transportationModel) {
        $transportationModel->update($data);
    } else {
        TransportationDocument::create($data);
    }

    // 3️⃣ Food
    $foodFields = [
        'azizia_agreement',
        'azizia_voucher',
        'makkah_agreement',
        'makkah_voucher',
        'madina_agreement',
        'madina_voucher',
    ];

    $foodModel = $findModel(FoodDocument::class);
    $data = $this->updateDocuments($request, 'food', $foodFields, 'food_document', $foodModel);
    $data['user_id'] = $request->user_id;
    $data['hajj_season_id'] = $request->hajj_season_id;
    $data['hajj_year'] = $newHajjYear;

    if ($foodModel) {
        $foodModel->update($data);
    } else {
        FoodDocument::create($data);
    }

    // 4️⃣ Other Documents
    $otherFields = [
        'roza_permit_agreement',
        'roza_permit_voucher',
        'zamzam_agreement',
        'zamzam_voucher',
        'qurbani_agreement',
        'qurbani_voucher',
        'zone_camp_agreement',
        'zone_camp_voucher',
        'spc_charges_agreement',
        'spc_charges_voucher',
        'rawdah_permits_agreement',
        'rawdah_permits_voucher',
        'visa_fee_agreement',
        'visa_fee_voucher',
        'ziarat_agreement',
        'ziarat_voucher',
        'others_custom_agreement',
        'others_custom_voucher',
    ];

    $otherModel = $findModel(OtherdDocument::class);
    $data = $this->updateDocuments($request, 'other', $otherFields, 'other_documents', $otherModel);
    $data['user_id'] = $request->user_id;
    $data['hajj_season_id'] = $request->hajj_season_id;
    $data['hajj_year'] = $newHajjYear;

    if ($otherModel) {
        $otherModel->update($data);
    } else {
        OtherdDocument::create($data);
    }

    // 5️⃣ Zone
    $zoneFields = [
        'zone_camp_agreement_1',
        'zone_camp_voucher_1',
        'zone_camp_agreement_2',
        'zone_camp_voucher_2',
        'zone_camp_agreement_3',
        'zone_camp_voucher_3',
        'zone_camp_agreement_4',
        'zone_camp_voucher_4',
        'zone_camp_agreement_5',
        'zone_camp_voucher_5',
    ];

    $zoneModel = $findModel(ZoneDocument::class);
    $data = $this->updateDocuments($request, 'zone', $zoneFields, 'zone_documents', $zoneModel);
    $data['user_id'] = $request->user_id;
    $data['hajj_season_id'] = $request->hajj_season_id;
    $data['hajj_year'] = $newHajjYear;

    if ($zoneModel) {
        $zoneModel->update($data);
    } else {
        ZoneDocument::create($data);
    }

    return redirect()->route('account.hgo_document.show')->with('success', 'Documents updated successfully!');
}


    private function updateDocuments(Request $request, $inputName, $fields, $folder, $model = null)
    {
        $data = [];
        $targetDir = public_path("assets/$folder");
        if (!file_exists($targetDir)) {
            mkdir($targetDir, 0777, true);
        }

        foreach ($fields as $field) {
            if ($request->hasFile("$inputName.$field")) {
                $file = $request->file("$inputName.$field");
                $fileName = time() . '_' . $field . '.' . $file->getClientOriginalExtension();
                $file->move($targetDir, $fileName);
                $data[$field] = $fileName;
            } else {
                $data[$field] = $model->$field ?? null;
            }
        }

        return $data;
    }
}
