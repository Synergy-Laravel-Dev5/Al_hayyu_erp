<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AccountUser;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AccountUserActivity;

use App\Models\HajjSeason;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class HajjSeasonController extends Controller
{
    /**
     * Show post-login welcome screen to select Hajj Season.
     */
    public function selectSeason()
    {
        $seasons = HajjSeason::orderBy('year', 'desc')->get();

        // If no seasons exist, seed current year
        if ($seasons->isEmpty()) {
            $currentYear = (int) date('Y');
            $season = HajjSeason::create([
                'name' => 'Hajj ' . $currentYear,
                'year' => $currentYear,
                'is_active' => true,
            ]);
            $seasons = collect([$season]);
        }

        return view('account.welcome_season', compact('seasons'));
    }

    /**
     * Save chosen season in session and redirect to dashboard.
     */
    public function setSeason(Request $request, $id)
    {
        $season = HajjSeason::findOrFail($id);

        session([
            'selected_hajj_season_id' => $season->id,
            'selected_hajj_season_name' => $season->name,
            'selected_hajj_season_year' => $season->year,
        ]);

        return redirect()->route('account.home')->with('success', "Switched to {$season->name}");
    }

    /**
     * Display a listing of Hajj Seasons (Admin CRUD).
     */
    public function index()
    {
        $seasons = HajjSeason::orderBy('year', 'desc')->get();
        return view('account.hajj_seasons.index', compact('seasons'));
    }

    /**
     * Store a newly created Hajj Season.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'year' => [
                'required',
                'integer',
                Rule::unique('hajj_seasons', 'year')->whereNull('deleted_at'),
            ],
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
        ]);

        $isFirst = HajjSeason::count() == 0;

        // Check if soft-deleted record exists for this year
        $trashedSeason = HajjSeason::onlyTrashed()->where('year', $request->year)->first();

        if ($trashedSeason) {
            $trashedSeason->restore();
            $trashedSeason->update([
                'name' => $request->name,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'is_active' => $isFirst ? true : false,
            ]);
            UserActivityController::log('Create', "Restored and updated soft-deleted Hajj Season '{$trashedSeason->name}' ({$trashedSeason->year})");
        } else {
            $createdSeason = HajjSeason::create([
                'name' => $request->name,
                'year' => $request->year,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'is_active' => $isFirst ? true : false,
            ]);
            UserActivityController::log('Create', "Created new Hajj Season '{$createdSeason->name}' ({$createdSeason->year})");
        }

        return back()->with('success', 'Hajj Season created successfully!');
    }

    /**
     * Set a season as the active global default.
     */
    public function setActive($id)
    {
        DB::transaction(function () use ($id) {
            HajjSeason::query()->update(['is_active' => false]);
            HajjSeason::where('id', $id)->update(['is_active' => true]);
        });

        $season = HajjSeason::find($id);
        if ($season) {
            session([
                'selected_hajj_season_id' => $season->id,
                'selected_hajj_season_name' => $season->name,
                'selected_hajj_season_year' => $season->year,
            ]);
            UserActivityController::log('Update', "Set active Hajj Season to '{$season->name}' ({$season->year})");
        }

        return back()->with('success', 'Hajj Season set as active default!');
    }

    /**
     * Update an existing Hajj Season.
     */
    public function update(Request $request, $id)
    {
        $season = HajjSeason::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'year' => [
                'required',
                'integer',
                Rule::unique('hajj_seasons', 'year')->ignore($season->id)->whereNull('deleted_at'),
            ],
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
        ]);

        $season->update([
            'name' => $request->name,
            'year' => $request->year,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
        ]);

        if (session('selected_hajj_season_id') == $season->id) {
            session([
                'selected_hajj_season_name' => $season->name,
                'selected_hajj_season_year' => $season->year,
            ]);
        }

        UserActivityController::log('Update', "Updated Hajj Season '{$season->name}' ({$season->year})");

        return back()->with('success', 'Hajj Season updated successfully!');
    }

    /**
     * Remove a Hajj Season.
     */
    public function destroy($id)
    {
        $season = HajjSeason::findOrFail($id);
        $name = $season->name;
        $year = $season->year;
        $season->delete();

        UserActivityController::log('Delete', "Deleted Hajj Season '{$name}' ({$year})");

        return back()->with('success', 'Hajj Season deleted successfully!');
    }
}
