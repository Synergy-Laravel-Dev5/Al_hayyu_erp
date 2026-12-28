<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AccountUser;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AccountUserActivity;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserActivityController extends Controller
{
    public static function log($type, $details)
    {
        try {
            AccountUserActivity::create([
                'user_id' => Auth::guard('account')->id() ?? 1, // Fallback if no user logged in (e.g. CLI/guest)
                'activity_type' => $type,
                'details' => $details,
                'ip_address' => request()->ip(),
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to log UserActivity: ' . $e->getMessage());
        }
    }

    public function index(Request $request)
    {
        if (Auth::guard('account')->user()->role_id != 1) {
            abort(403, 'Unauthorized access.');
        }

        $query = AccountUserActivity::with('user')->orderBy('created_at', 'desc');

        if ($request->filled('activity_type')) {
            $query->where('activity_type', $request->activity_type);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('activity_type', 'like', '%' . $search . '%')
                    ->orWhere('details', 'like', '%' . $search . '%')
                    ->orWhere('ip_address', 'like', '%' . $search . '%')
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', '%' . $search . '%');
                    });
            });
        }

        $perPage = (int) $request->input('per_page', 50);
        if (!in_array($perPage, [25, 50, 100, 200], true)) {
            $perPage = 50;
        }

        $activities = $query->paginate($perPage)->withQueryString();

        return view('account.user_activity.index', compact('activities'));
    }
}
