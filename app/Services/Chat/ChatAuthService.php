<?php

namespace App\Services\Chat;

use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\Company;
use App\Models\Client;
use App\Models\AppPanel\User as AppUser;

class ChatAuthService
{
    /**
     * Resolve the current chat actor details.
     * Returns array: [
     *   'type' => 'user' | 'company' | 'client',
     *   'id' => int,
     *   'name' => string,
     *   'company_id' => int|null,
     *   'email' => string|null,
     *   'avatar' => string|null,
     *   'role_label' => string
     * ]
     */
    public static function getCurrentActor(?\Illuminate\Http\Request $request = null): ?array
    {
        $request = $request ?: request();

        // 1. Check Company Login Guard (Logged in as Company)
        if (Auth::guard('company')->check()) {
            $companyLogin = Auth::guard('company')->user();
            $company = $companyLogin->company;
            return [
                'type'       => 'company',
                'id'         => (int) $companyLogin->company_id,
                'name'       => $company->company_name ?? ($company->name ?? 'Company User'),
                'company_id' => (int) $companyLogin->company_id,
                'email'      => $companyLogin->email,
                'avatar'     => $company->company_logo ? asset($company->company_logo) : null,
                'role_label' => 'Company',
            ];
        }

        // 2. Check Accounts Panel Guard
        if (Auth::guard('account')->check()) {
            $accUser = Auth::guard('account')->user();
            if ((int) $accUser->role_id === 2) { // Company role in accounts
                $comp = function_exists('getAuthCompany') ? getAuthCompany() : null;
                $compId = $comp ? $comp->id : $accUser->id;
                return [
                    'type'       => 'company',
                    'id'         => (int) $compId,
                    'name'       => $comp->company_name ?? ($accUser->name ?? 'Company User'),
                    'company_id' => (int) $compId,
                    'email'      => $accUser->email,
                    'avatar'     => null,
                    'role_label' => 'Company',
                ];
            } else {
                return [
                    'type'       => 'user',
                    'id'         => (int) $accUser->id,
                    'name'       => $accUser->name ?? 'Account Admin',
                    'company_id' => null,
                    'email'      => $accUser->email,
                    'avatar'     => null,
                    'role_label' => 'System User (Accounts)',
                ];
            }
        }

        // 3. Check Web Guard (Logged in as System User / Admin)
        if (Auth::guard('web')->check()) {
            $user = Auth::guard('web')->user();
            return [
                'type'       => 'user',
                'id'         => (int) $user->id,
                'name'       => $user->name ?? 'System User',
                'company_id' => $user->company_id ? (int) $user->company_id : null,
                'email'      => $user->email,
                'avatar'     => null,
                'role_label' => $user->isAdmin() ? 'Super Admin' : 'System User',
            ];
        }

        // 4. Check Mobile App User Guard (Logged in as Pilgrim / Client)
        if (Auth::guard('app_user')->check()) {
            $appUser = Auth::guard('app_user')->user();
            $compId = self::resolveCompanyIdForClient($appUser->id, 'app_user');
            return [
                'type'       => 'client',
                'id'         => (int) $appUser->id,
                'name'       => $appUser->name ?? 'Client Pilgrim',
                'company_id' => $compId,
                'email'      => $appUser->email,
                'avatar'     => $appUser->profile_picture ? asset($appUser->profile_picture) : null,
                'role_label' => 'Client',
            ];
        }

        // 5. Check API Request Headers or Parameters (For Mobile App or Postman)
        if ($request) {
            $apiActorType = $request->header('X-Actor-Type') ?: $request->input('actor_type');
            $apiActorId   = $request->header('X-Actor-Id') ?: $request->input('actor_id');

            if ($apiActorType && $apiActorId) {
                return self::getActorByTypeAndId($apiActorType, (int) $apiActorId);
            }
        }

        return null;
    }

    /**
     * Build actor array by type and id.
     */
    public static function getActorByTypeAndId(string $type, int $id): ?array
    {
        switch ($type) {
            case 'user':
                $user = User::find($id);
                if (!$user) return null;
                return [
                    'type'       => 'user',
                    'id'         => $user->id,
                    'name'       => $user->name,
                    'company_id' => $user->company_id,
                    'email'      => $user->email,
                    'avatar'     => null,
                    'role_label' => $user->isAdmin() ? 'Super Admin' : 'System User',
                ];

            case 'company':
                $comp = Company::find($id);
                if (!$comp) return null;
                return [
                    'type'       => 'company',
                    'id'         => $comp->id,
                    'name'       => $comp->company_name ?? ($comp->name ?? 'Company #' . $comp->id),
                    'company_id' => $comp->id,
                    'email'      => $comp->login->email ?? null,
                    'avatar'     => $comp->company_logo ? asset($comp->company_logo) : null,
                    'role_label' => 'Company',
                ];

            case 'client':
                $client = Client::find($id);
                if ($client) {
                    $compId = self::resolveCompanyIdForClient($id, 'client');
                    return [
                        'type'       => 'client',
                        'id'         => $client->id,
                        'name'       => $client->name,
                        'company_id' => $compId,
                        'email'      => null,
                        'avatar'     => null,
                        'role_label' => 'Client',
                    ];
                }

                $appUser = AppUser::find($id);
                if ($appUser) {
                    $compId = self::resolveCompanyIdForClient($id, 'app_user');
                    return [
                        'type'       => 'client',
                        'id'         => $appUser->id,
                        'name'       => $appUser->name,
                        'company_id' => $compId,
                        'email'      => $appUser->email,
                        'avatar'     => $appUser->profile_picture ? asset($appUser->profile_picture) : null,
                        'role_label' => 'Client',
                    ];
                }
                return null;

            case 'bot':
                return [
                    'type'       => 'bot',
                    'id'         => 0,
                    'name'       => 'Al-Afuw AI Assistant',
                    'company_id' => null,
                    'email'      => 'bot@alafuw.com',
                    'avatar'     => asset('assets/images/logo/logo.png'),
                    'role_label' => 'Automated Bot',
                ];

            default:
                return null;
        }
    }

    /**
     * Resolve company_id associated with a client.
     */
    public static function resolveCompanyIdForClient(int $clientId, string $clientSource = 'client'): ?int
    {
        // Check bookings table for client_id
        $bookingCompId = \App\Models\Booking::where('client_id', $clientId)->whereNotNull('company_id')->value('company_id');
        if ($bookingCompId) {
            return (int) $bookingCompId;
        }

        // Check if Client model has company_name matching a company
        $client = Client::find($clientId);
        if ($client && !empty($client->company_name)) {
            $comp = Company::where('company_name', 'like', trim($client->company_name))->first();
            if ($comp) {
                return (int) $comp->id;
            }
        }

        // Check AppUser if source is app_user
        if ($clientSource === 'app_user') {
            $appUser = AppUser::find($clientId);
            if ($appUser) {
                if (!empty($appUser->hgo_id)) {
                    return (int) $appUser->hgo_id;
                }
                if (!empty($appUser->company_name)) {
                    $comp = Company::where('company_name', 'like', trim($appUser->company_name))->first();
                    if ($comp) return (int) $comp->id;
                }
                // Check by passport or CNIC in bookings
                if (!empty($appUser->passport)) {
                    $cId = \App\Models\Booking::where('passport_number', $appUser->passport)->whereNotNull('company_id')->value('company_id');
                    if ($cId) return (int) $cId;
                }
                if (!empty($appUser->cnic)) {
                    $cId = \App\Models\Booking::where('cnic', $appUser->cnic)->whereNotNull('company_id')->value('company_id');
                    if ($cId) return (int) $cId;
                }
            }
        }

        return null;
    }
}
