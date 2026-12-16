<?php

namespace App\Http\Controllers;

use App\Models\UserActivity;
use App\Models\Company;
use Illuminate\Http\Request;
use Carbon\Carbon;

class UserActivityController extends Controller
{
    public function index(Request $request)
    {
        if (auth('web')->check() && !auth('web')->user()->can('user_activity_view')) {
            abort(403, 'This action is unauthorized.');
        }
        if (!auth('web')->check() && isCompanyUser() && !companyCan('user_activity_view')) {
            abort(403, 'This action is unauthorized.');
        }

        $baseQuery = UserActivity::query();

        if (isCompanyUser()) {
            $baseQuery->where('company_id', getAuthCompanyId());
        }

        // Live Metric Counters
        $totalActivities = (clone $baseQuery)->count();
        $createCount = (clone $baseQuery)->where('activity_type', 'like', '%Created%')->count();
        $updateCount = (clone $baseQuery)->where(function ($q) {
            $q->where('activity_type', 'like', '%Updated%')
              ->orWhere('activity_type', 'like', '%Changed%')
              ->orWhere('activity_type', 'like', '%Approved%')
              ->orWhere('activity_type', 'like', '%Signed%');
        })->count();
        $deleteCount = (clone $baseQuery)->where(function ($q) {
            $q->where('activity_type', 'like', '%Deleted%')
              ->orWhere('activity_type', 'like', '%Trash%')
              ->orWhere('activity_type', 'like', '%Cancelled%')
              ->orWhere('activity_type', 'like', '%Rejected%');
        })->count();
        $loginCount = (clone $baseQuery)->where(function ($q) {
            $q->where('activity_type', 'like', '%Login%')
              ->orWhere('activity_type', 'like', '%Logout%');
        })->count();

        // Main Filter Query
        $query = UserActivity::with(['user', 'company', 'companyLogin'])->latest();

        if (isCompanyUser()) {
            $query->where('company_id', getAuthCompanyId());
        } elseif ($request->filled('company_id') && $request->company_id !== 'all') {
            if ($request->company_id === 'system_admin') {
                $query->whereNull('company_id');
            } else {
                $query->where('company_id', $request->company_id);
            }
        }

        if ($request->filled('entity_type') && $request->entity_type !== 'all') {
            $query->where('entity_type', $request->entity_type);
        }

        if ($request->filled('activity_type') && $request->activity_type !== 'all') {
            $query->where('activity_type', $request->activity_type);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('actor_name', 'like', "%{$search}%")
                  ->orWhere('activity_type', 'like', "%{$search}%")
                  ->orWhere('details', 'like', "%{$search}%")
                  ->orWhere('entity_type', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%");
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $userActivities = $query->take(500)->get();

        // Dropdown options
        $companies = isCompanyUser() ? collect([getAuthCompany()])->filter() : Company::orderBy('company_name')->get();
        $modules = (clone $baseQuery)->whereNotNull('entity_type')->distinct()->pluck('entity_type')->filter()->values();
        $activityTypes = (clone $baseQuery)->distinct()->pluck('activity_type')->filter()->values();

        return view('user.activity_show', compact(
            'userActivities',
            'companies',
            'modules',
            'activityTypes',
            'totalActivities',
            'createCount',
            'updateCount',
            'deleteCount',
            'loginCount'
        ));
    }
}

