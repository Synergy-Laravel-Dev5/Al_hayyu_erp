<?php

namespace App\Http\Controllers;

use App\Models\Airline;
use App\Models\Company;
use App\Models\Giveaway;
use App\Models\Hotel;
use App\Models\Package;
use App\Models\Train;
use App\Models\TrainingSession;
use App\Models\TravelRoute;
use App\Models\User;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class PackageController extends Controller
{
    protected $itineraryImagePath = 'assets/images/packages/itinerary';

    public function index()
    {
        if (isCompanyUser()) {
            $companyId = getAuthCompanyId();
            $query = Package::with(['company', 'companies'])
                ->where(function($q) use ($companyId) {
                    $q->where('company_id', $companyId)
                      ->orWhereHas('companies', function($cq) use ($companyId) {
                          $cq->where('companies.id', $companyId);
                      })
                      ->orWhere(function($sub) {
                          $sub->whereNull('company_id')
                              ->whereDoesntHave('companies');
                      });
                })
                ->latest();
            $trashCount = 0;
        } else {
            $query = Package::with(['company', 'companies'])->latest();
            $trashCount = Package::onlyTrashed()->count();
        }

        $packages = $query->get();

        return view('package.index', compact('packages', 'trashCount'));
    }

    public function create()
    {
        if (isCompanyUser()) {
            abort(403, 'Company users can only view packages.');
        }

        $package = new Package();
        $giveaways = Giveaway::all();
        $companies = Company::all();
        $trainingSessions = TrainingSession::all();
        $hotels = Hotel::where('status', 'active')->get();
        $airlines = Airline::where('status', 'active')->get();
        $trainsList = Train::where('status', 'active')->get();
        $travelRoutes = TravelRoute::with('vehicle')->where('status', 'active')->get();

        return view('package.create', compact('package', 'giveaways', 'companies', 'trainingSessions', 'hotels', 'airlines', 'trainsList', 'travelRoutes'));
    }

    public function store(Request $request)
    {
        if (isCompanyUser()) {
            abort(403, 'Company users can only view packages.');
        }

        $data = $this->validated($request);

        $createdPackage = DB::transaction(function () use ($request, $data) {
            $package = new Package();
            $package->fill($data['package']);
            $package->save();

            $this->saveRelations($request, $package, $data);
            return $package;
        });

        logUserActivity('Package Created', "Package: {$createdPackage->name} ({$createdPackage->code})", $createdPackage->id, 'Package');

        $targetCompanyIds = $createdPackage->companies()->pluck('companies.id')->toArray();
        if (empty($targetCompanyIds) && $createdPackage->company_id) {
            $targetCompanyIds = [$createdPackage->company_id];
        }

        foreach ($targetCompanyIds as $cid) {
            sendAppNotification(
                'New Package Assigned',
                "Package '{$createdPackage->name}' ({$createdPackage->code}) has been assigned to your company.",
                route('package.show', $createdPackage->id),
                'primary',
                'mdi-package-variant-closed',
                false,
                $cid
            );
        }

        return redirect()->route('package.index')->with('success', 'Package created successfully.');
    }

    public function edit($id)
    {
        if (isCompanyUser()) {
            abort(403, 'Company users can only view packages.');
        }

        $package = Package::with([
            'accommodations',
            'itinerary',
            'terms',
            'maktabAddress',
            'transports',
            'transportFlights',
            'transportTrains',
            'giveaways',
            'trainingSessions',
            'company',
            'companies',
        ])->findOrFail($id);

        $giveaways = Giveaway::all();
        $companies = Company::all();
        $trainingSessions = TrainingSession::all();
        $hotels = Hotel::where('status', 'active')->get();
        $airlines = Airline::where('status', 'active')->get();
        $trainsList = Train::where('status', 'active')->get();
        $travelRoutes = TravelRoute::with('vehicle')->where('status', 'active')->get();

        return view('package.edit', compact('package', 'giveaways', 'companies', 'trainingSessions', 'hotels', 'airlines', 'trainsList', 'travelRoutes'));
    }

    public function show($id)
    {
        $query = Package::with([
            'company',
            'companies',
            'accommodations.hotel',
            'itinerary',
            'terms',
            'maktabAddress',
            'transports',
            'transportFlights',
            'transportTrains',
            'trainingSessions',
            'giveaways',
        ]);

        if (isCompanyUser()) {
            $companyId = getAuthCompanyId();
            $query->where(function($q) use ($companyId) {
                $q->where('company_id', $companyId)
                  ->orWhereHas('companies', function($cq) use ($companyId) {
                      $cq->where('companies.id', $companyId);
                  })
                  ->orWhere(function($sub) {
                      $sub->whereNull('company_id')
                          ->whereDoesntHave('companies');
                  });
            });
        }

        $package = $query->findOrFail($id);

        return view('package.show', compact('package'));
    }

    public function update(Request $request, $id)
    {
        if (isCompanyUser()) {
            abort(403, 'Company users can only view packages.');
        }

        $package = Package::findOrFail($id);
        $data = $this->validated($request);

        DB::transaction(function () use ($request, $package, $data) {
            $package->fill($data['package']);
            $package->save();

            $package->accommodations()->delete();
            $package->transports()->delete();
            $package->transportFlights()->delete();
            $package->transportTrains()->delete();

            $this->saveRelations($request, $package, $data);
        });

        logUserActivity('Package Updated', "Package: {$package->name} ({$package->code})", $package->id, 'Package');

        $targetCompanyIds = $package->companies()->pluck('companies.id')->toArray();
        if (empty($targetCompanyIds) && $package->company_id) {
            $targetCompanyIds = [$package->company_id];
        }

        foreach ($targetCompanyIds as $cid) {
            sendAppNotification(
                'Package Updated',
                "Package '{$package->name}' ({$package->code}) assigned to your company was updated.",
                route('package.show', $package->id),
                'info',
                'mdi-package-variant-closed',
                false,
                $cid
            );
        }

        return redirect()->route('package.index')->with('success', 'Package updated successfully.');
    }

   public function copy($id)
{
    if (isCompanyUser()) {
        abort(403, 'Company users can only view packages.');
    }

    $original = Package::with([
        'accommodations',
        'itinerary',
        'terms',
        'maktabAddress',
        'transports',
        'transportFlights',
        'transportTrains',
        'giveaways',
        'trainingSessions',
        'companies',
    ])->findOrFail($id);

    $package = new Package();
    $package->fill($original->attributesToArray());
    $package->id = null;

    $package->setRelation('accommodations', $original->accommodations);
    $package->setRelation('itinerary', $original->itinerary);
    $package->setRelation('terms', $original->terms);
    $package->setRelation('maktabAddress', $original->maktabAddress);
    $package->setRelation('transports', $original->transports);
    $package->setRelation('transportFlights', $original->transportFlights);
    $package->setRelation('transportTrains', $original->transportTrains);
    $package->setRelation('giveaways', $original->giveaways);
    $package->setRelation('trainingSessions', $original->trainingSessions);
    $package->setRelation('companies', $original->companies);

    $giveaways = Giveaway::all();
    $companies = Company::all();
    $trainingSessions = TrainingSession::all();
    $hotels = Hotel::where('status', 'active')->get();
    $airlines = Airline::where('status', 'active')->get();
    $trainsList = Train::where('status', 'active')->get();
    $travelRoutes = TravelRoute::with('vehicle')->where('status', 'active')->get();

     return view('package.copy', compact(
        'package',
        'giveaways',
        'companies',
        'trainingSessions',
        'hotels',
        'airlines',
        'trainsList',
        'travelRoutes'
    ));
}

    public function report(Request $request)
    {
        $query = Package::with(['company', 'companies'])->latest();

        if (isCompanyUser()) {
            $companyId = getAuthCompanyId();
            $query->where(function($q) use ($companyId) {
                $q->where('company_id', $companyId)
                  ->orWhereHas('companies', function($cq) use ($companyId) {
                      $cq->where('companies.id', $companyId);
                  })
                  ->orWhere(function($sub) {
                      $sub->whereNull('company_id')
                          ->whereDoesntHave('companies');
                  });
            });
        } elseif ($request->filled('company_id')) {
            $filterId = $request->company_id;
            $query->where(function($q) use ($filterId) {
                $q->where('company_id', $filterId)
                  ->orWhereHas('companies', function($cq) use ($filterId) {
                      $cq->where('companies.id', $filterId);
                  });
            });
        }

        if ($request->filled('year')) {
            $query->where('year', $request->year);
        }

        $packages  = $query->get();
        $companies = Company::all();

        return view('package.report', compact('packages', 'companies'));
    }
    public function destroy($id)
    {
        if (isCompanyUser()) {
            abort(403, 'Company users can only view packages.');
        }

        $pkg = Package::findOrFail($id);
        $pkg->delete();

        logUserActivity('Package Moved to Trash', "Package: {$pkg->name} ({$pkg->code})", $pkg->id, 'Package');

        return back()->with('success', 'Package moved to trash.');
    }
    public function trash()
    {
        if (isCompanyUser()) {
            abort(403, 'Company users can only view packages.');
        }

        $packages = Package::onlyTrashed()->latest()->paginate(20);

        return view('package.trash', compact('packages'));
    }
    public function restore($id)
    {
        if (isCompanyUser()) {
            abort(403, 'Company users can only view packages.');
        }

        $pkg = Package::onlyTrashed()->findOrFail($id);
        $pkg->restore();

        logUserActivity('Package Restored', "Package: {$pkg->name} ({$pkg->code})", $pkg->id, 'Package');

        return redirect()->route('package.trash')->with('success', 'Package restored successfully.');
    }
    private function storeFile($file, string $folder): string
    {
        $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $file->move(public_path($folder), $filename);

        return $filename;
    }
    private function deleteFile(?string $filename, string $folder): void
    {
        if ($filename && file_exists(public_path($folder . '/' . $filename))) {
            unlink(public_path($folder . '/' . $filename));
        }
    }
    private function validated(Request $request): array
    {

      $amountFields = [
        'package_amount',
        'ticket_amount',
        'extra_facilities_amount',
        'air_ticket_amount',
    ];

    foreach ($amountFields as $field) {
        if ($request->has($field)) {
            $request[$field] = str_replace(',', '', $request[$field]);
        }
    }
        $package = $request->validate([
            'year' => 'nullable|string|max:20',
            'company_id' => 'nullable|integer|exists:companies,id',
            'package_number' => 'nullable|string|max:100',
            'category' => 'nullable|string|max:150',
            'zone' => 'nullable|string|max:150',
            'name' => 'nullable|string|max:200',
            'code' => 'nullable|string|max:100',
            'days' => 'nullable|integer',

            // ================= Pakage Type =================
            'package_type' => 'nullable|string',
            'package_amount' => 'nullable|numeric',
            'food_package' => 'nullable|string',
            'food_included' => 'nullable|in:yes,no',
            'ticket_amount' => 'nullable|numeric',
            'extra_facilities' => 'nullable|in:yes,no',
            'extra_facilities_amount' => 'nullable|numeric',
            'other_extra_facilities' => 'nullable|string',
            'qurbani_included' => 'nullable|in:yes,no',
            'ticket_included' => 'nullable|in:yes,no',
            'place_of_departure' => 'nullable|string',
            'air_ticket_amount' => 'nullable|numeric',
            'flight_type' => 'nullable|string',
            'flight_class' => 'nullable|string',
            // =============================================

            'maktab' => 'nullable|string|max:150',
            'maktab_number' => 'nullable|string|max:100',
            'medina_arrival' => 'nullable|in:before_hajj,after_hajj',
            'hajj_duration' => 'nullable|in:short,long',

            'room_type' => 'nullable|string|max:100',
            'azizia_room_type' => 'nullable|string|max:100',
            'makkah_type' => 'nullable|string|max:100',
            'medinah_type' => 'nullable|string|max:100',
            'azizia_type' => 'nullable|string|max:100',
            'mina_type' => 'nullable|string|max:100',
            'giveaway_note' => 'nullable|string',

            // Makkah / Madinah Sharing Breakdown
            'makkah_a' => 'nullable|array',
            'makkah_a.double' => 'nullable|integer|min:0',
            'makkah_a.triple' => 'nullable|integer|min:0',
            'makkah_a.quad' => 'nullable|integer|min:0',
            'makkah_a.sharing' => 'nullable|integer|min:0',

            'makkah_b' => 'nullable|array',
            'makkah_b.double' => 'nullable|integer|min:0',
            'makkah_b.triple' => 'nullable|integer|min:0',
            'makkah_b.quad' => 'nullable|integer|min:0',
            'makkah_b.sharing' => 'nullable|integer|min:0',

            'madinah_a' => 'nullable|array',
            'madinah_a.double' => 'nullable|integer|min:0',
            'madinah_a.triple' => 'nullable|integer|min:0',
            'madinah_a.quad' => 'nullable|integer|min:0',
            'madinah_a.sharing' => 'nullable|integer|min:0',

            'madinah_b' => 'nullable|array',
            'madinah_b.double' => 'nullable|integer|min:0',
            'madinah_b.triple' => 'nullable|integer|min:0',
            'madinah_b.quad' => 'nullable|integer|min:0',
            'madinah_b.sharing' => 'nullable|integer|min:0',
        ]);

        $accommodations = $request->validate([
            'accommodations' => 'nullable|array',
            'accommodations.*.place' => 'nullable|string|max:150',
            'accommodations.*.accommodation_type' => 'nullable|string|max:150',
            'accommodations.*.saudi_star_rating' => 'nullable|string|max:50',
            'accommodations.*.hotel_id' => 'nullable|integer|exists:hotels,id',
            'accommodations.*.distance' => 'nullable|integer',
            'accommodations.*.check_in' => 'nullable|date',
            'accommodations.*.check_out' => 'nullable|date',
            'accommodations.*.azizia_date' => 'nullable|date',
            'accommodations.*.food_package' => 'nullable|string|max:100',
            'accommodations.*.actual_check_in_time' => 'nullable|date',
            'accommodations.*.actual_check_out_time' => 'nullable|date',
            'accommodations.*.days' => 'nullable|integer',
            'accommodations.*.nights' => 'nullable|integer',
            'accommodations.*.makkah_ziarat' => 'nullable|in:yes,no',
            'accommodations.*.madinah_ziarat' => 'nullable|in:yes,no',
            'accommodations.*.distribution' => 'nullable|string|max:150',
            'accommodations.*.camp' => 'nullable|string|max:150',
            'accommodations.*.arafat' => 'nullable|string|max:150',
            'accommodations.*.shuttle' => 'nullable|string|max:150',
            'accommodations.*.bedding' => 'nullable|string|max:150',
            'accommodations.*.sharing' => 'nullable|string|max:150',
            'accommodations.*.sharing_type' => 'nullable|string|max:150',
            'accommodations.*.note' => 'nullable|string',
        ])['accommodations'] ?? [];

        $itinerary = $request->validate([
            'itinerary_description' => 'nullable|string',
        ]);

        $terms = $request->validate([
            'terms_content' => 'nullable|string',
        ]);

        $transports = $request->validate([
            'transports' => 'nullable|array',
            'transports.*.route' => 'nullable|string|max:150',
            'transports.*.arrival' => 'nullable|string|max:100',
            'transports.*.departure' => 'nullable|string|max:100',
            'transports.*.arrival_date' => 'nullable|date',
            'transports.*.arrival_time' => 'nullable',
            'transports.*.type' => 'nullable|string|max:100',
            'transports.*.vehicle' => 'nullable|string|max:100',
        ])['transports'] ?? [];

        $flights = $request->validate([
            'flights' => 'nullable|array',
            'flights.*.airline' => 'nullable|string|max:150',
            'flights.*.flight_no' => 'nullable|string|max:100',
            'flights.*.flight_class' => 'nullable|string|max:100',
            'flights.*.origin' => 'nullable|string|max:150',
            'flights.*.destination' => 'nullable|string|max:150',
            'flights.*.departure_date' => 'nullable|date',
            'flights.*.departure_time' => 'nullable|date_format:H:i',
            'flights.*.arrival_date' => 'nullable|date',
            'flights.*.arrival_time' => 'nullable|date_format:H:i',
            'flights.*.pnr_no' => 'nullable|string|max:100',
            'flights.*.ticket_amount' => 'nullable|numeric',
            'flights.*.is_preferred' => 'nullable|boolean',
        ])['flights'] ?? [];

        $trains = $request->validate([
            'trains' => 'nullable|array',
            'trains.*.railway' => 'nullable|string|max:150',
            'trains.*.train_no' => 'nullable|string|max:100',
            'trains.*.train_class' => 'nullable|string|max:100',
            'trains.*.origin' => 'nullable|string|max:150',
            'trains.*.destination' => 'nullable|string|max:150',
            'trains.*.departure_date' => 'nullable|date',
            'trains.*.departure_time' => 'nullable|date_format:H:i',
            'trains.*.arrival_date' => 'nullable|date',
            'trains.*.arrival_time' => 'nullable|date_format:H:i',
            'trains.*.pnr_no' => 'nullable|string|max:100',
            'trains.*.ticket_amount' => 'nullable|numeric',
        ])['trains'] ?? [];

        $maktabAddress = $request->validate([
            'maktab_address' => 'nullable|string|max:200',
            'office_address' => 'nullable|string|max:200',
        ]);

        $giveaways = $request->validate([
            'giveaways' => 'nullable|array',
            'giveaways.*' => 'integer|exists:giveaways,id',
        ])['giveaways'] ?? [];

        $trainingSessions = $request->validate([
            'training_sessions' => 'nullable|array',
            'training_sessions.*' => 'integer|exists:training_sessions,id',
        ])['training_sessions'] ?? [];

        $companyIds = $request->validate([
            'company_ids' => 'nullable|array',
            'company_ids.*' => 'integer|exists:companies,id',
        ])['company_ids'] ?? [];

        $package        = $this->sanitizeInput($package);
        $accommodations = $this->sanitizeInput($accommodations);
        $itinerary      = $this->sanitizeInput($itinerary);
        $terms          = $this->sanitizeInput($terms);
        $transports     = $this->sanitizeInput($transports);
        $flights        = $this->sanitizeInput($flights);
        $trains         = $this->sanitizeInput($trains);
        $maktabAddress  = $this->sanitizeInput($maktabAddress);

        return compact(
            'package',
            'companyIds',
            'accommodations',
            'itinerary',
            'terms',
            'transports',
            'flights',
            'trains',
            'maktabAddress',
            'giveaways',
            'trainingSessions'
        );
    }

    private function sanitizeInput($data)
    {
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $data[$key] = $this->sanitizeInput($value);
            }
            return $data;
        }
        return ($data === '' || $data === 'null') ? null : $data;
    }
    private function saveRelations(Request $request, Package $package, array $data): void
    {
        foreach ($data['accommodations'] as $row) {
            $package->accommodations()->create($row);
        }

        $existingItinerary = $package->itinerary;
        $itineraryData = ['description' => $data['itinerary']['itinerary_description'] ?? null];

        $imageFields = [
            'mina_image',
            'arafat_image',
            'muzdalifah_image',
            'makkah_mina_rami_day_one_image',
            'mina_rami_day_two_image',
            'mina_makkah_rami_day_three_image',
        ];

        foreach ($imageFields as $imageField) {
            if ($request->hasFile($imageField)) {
                if ($existingItinerary && $existingItinerary->$imageField) {
                    $this->deleteFile($existingItinerary->$imageField, $this->itineraryImagePath);
                }
                $itineraryData[$imageField] = $this->storeFile($request->file($imageField), $this->itineraryImagePath);
            }
        }

        $package->itinerary()->updateOrCreate(['package_id' => $package->id], $itineraryData);

        // Terms & Condition
        $package->terms()->updateOrCreate(
            ['package_id' => $package->id],
            ['content' => $data['terms']['terms_content'] ?? null]
        );

        // Transport (repeatable)
        foreach ($data['transports'] as $row) {
            $package->transports()->create($row);
        }

        // Flights (repeatable)
        foreach ($data['flights'] as $row) {
            $row['is_preferred'] = filter_var($row['is_preferred'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $package->transportFlights()->create($row);
        }

        // Trains (repeatable)
        foreach ($data['trains'] as $row) {
            $package->transportTrains()->create($row);
        }

        $package->maktabAddress()->updateOrCreate(
            ['package_id' => $package->id],
            $data['maktabAddress']
        );

        $package->giveaways()->sync($data['giveaways']);

        $package->trainingSessions()->sync($data['trainingSessions']);

        $companyIds = $data['companyIds'] ?? [];
        if (empty($companyIds) && $request->filled('company_id')) {
            $companyIds = [(int)$request->company_id];
        }
        $package->companies()->sync($companyIds);
        $package->company_id = !empty($companyIds) ? $companyIds[0] : null;
        $package->saveQuietly();
    }
}
