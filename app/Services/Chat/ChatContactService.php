<?php

namespace App\Services\Chat;

use App\Models\User;
use App\Models\Company;
use App\Models\Client;
use App\Models\AppPanel\User as AppUser;
use App\Models\Booking;
use App\Models\Chat\ChatParticipant;
use Illuminate\Support\Facades\DB;

class ChatContactService
{
    /**
     * Check if an actor is currently online (last_seen within 45 seconds).
     */
    public static function isActorOnline(string $type, int $id): bool
    {
        return ChatParticipant::where('participant_type', $type)
            ->where('participant_id', $id)
            ->where('last_seen_at', '>=', now()->subSeconds(45))
            ->exists();
    }

    /**
     * Get list of contacts grouped or filtered for the current actor.
     */
    public static function getEligibleContacts(array $actor, ?string $search = null): array
    {
        $actorType = strtolower($actor['type'] ?? '');
        $actorId   = (int) ($actor['id'] ?? 0);
        $search    = trim($search ?? '');

        // Fetch list of recently online participants for quick in-memory lookup
        $onlineKeys = ChatParticipant::where('last_seen_at', '>=', now()->subSeconds(45))
            ->select('participant_type', 'participant_id')
            ->get()
            ->mapWithKeys(fn($p) => ["{$p->participant_type}_{$p->participant_id}" => true])
            ->toArray();

        $result = [
            'users'     => [],
            'companies' => [],
            'clients'   => [],
            'bot'       => [
                'type'         => 'bot',
                'id'           => 0,
                'name'         => 'Al-Afuw AI Assistant',
                'subtitle'     => 'Automated Helper / Chatbot',
                'badge'        => 'AI BOT',
                'badge_class'  => 'bg-purple',
                'avatar'       => asset('assets/images/logo/logo.png'),
                'is_online'    => true,
            ]
        ];

        // ----------------------------------------------------
        // 1. Fetch Users
        // ----------------------------------------------------
        // Users, Companies, and Clients can all view and initiate chats with system users
        $hasCompanyIdCol = \Illuminate\Support\Facades\Schema::hasColumn('users', 'company_id');
        $userSelectCols = ['id', 'name', 'email'];
        if ($hasCompanyIdCol) {
            $userSelectCols[] = 'company_id';
        }
        $usersQuery = User::select($userSelectCols);

        if ($actorType === 'user') {
            $usersQuery->where('id', '!=', $actorId);
        }

        if (!empty($search)) {
            $usersQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $result['users'] = $usersQuery->take(50)->get()->map(function ($u) use ($onlineKeys, $hasCompanyIdCol) {
            $isOnline = isset($onlineKeys["user_{$u->id}"]);
            return [
                'type'        => 'user',
                'id'          => $u->id,
                'name'        => $u->name,
                'subtitle'    => $u->email,
                'badge'       => 'USER',
                'badge_class' => 'bg-primary',
                'avatar'      => null,
                'company_id'  => $hasCompanyIdCol ? $u->company_id : null,
                'is_online'   => $isOnline,
            ];
        })->toArray();

        // ----------------------------------------------------
        // 2. Fetch Companies
        // ----------------------------------------------------
        $compQuery = Company::select('id', 'company_name', 'company_code', 'company_logo');

        if ($actorType === 'company') {
            $compQuery->where('id', '!=', $actorId);
        } elseif ($actorType === 'client') {
            $clientCompId = $actor['company_id'] ?? ChatAuthService::resolveCompanyIdForClient($actorId);
            if ($clientCompId) {
                $compQuery->where('id', $clientCompId);
            } else {
                $bookingCompIds = Booking::where('client_id', $actorId)->pluck('company_id')->toArray();
                if (!empty($bookingCompIds)) {
                    $compQuery->whereIn('id', array_unique($bookingCompIds));
                } else {
                    $compQuery->whereRaw('1 = 0');
                }
            }
        }

        if (!empty($search)) {
            $compQuery->where(function ($q) use ($search) {
                $q->where('company_name', 'like', "%{$search}%")
                  ->orWhere('company_code', 'like', "%{$search}%");
            });
        }

        $result['companies'] = $compQuery->take(50)->get()->map(function ($c) use ($onlineKeys) {
            $isOnline = isset($onlineKeys["company_{$c->id}"]);
            return [
                'type'        => 'company',
                'id'          => $c->id,
                'name'        => $c->company_name ?? ('Company #' . $c->id),
                'subtitle'    => $c->company_code ? ('Code: ' . $c->company_code) : 'Munazzam Agency',
                'badge'       => 'COMPANY',
                'badge_class' => 'bg-success',
                'avatar'      => $c->company_logo ? asset($c->company_logo) : null,
                'company_id'  => $c->id,
                'is_online'   => $isOnline,
            ];
        })->toArray();

        // ----------------------------------------------------
        // 3. Fetch Clients
        // ----------------------------------------------------
        if ($actorType !== 'client') {
            $clients = [];

            // A. Fetch from Client table
            $clientModelQuery = Client::select('id', 'name', 'company_name', 'phone', 'passport_number');

            if ($actorType === 'company') {
                $comp = Company::find($actorId);
                $compName = $comp ? trim($comp->company_name) : '';

                $clientModelQuery->where(function ($q) use ($actorId, $compName) {
                    $q->whereHas('bookings', function ($b) use ($actorId) {
                        $b->where('company_id', $actorId);
                    });
                    if ($compName) {
                        $q->orWhere('company_name', 'like', "%{$compName}%");
                    }
                });
            }

            if (!empty($search)) {
                $clientModelQuery->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%")
                      ->orWhere('passport_number', 'like', "%{$search}%");
                });
            }

            $webClients = $clientModelQuery->take(50)->get()->map(function ($c) use ($actorId, $onlineKeys) {
                $isOnline = isset($onlineKeys["client_{$c->id}"]);
                return [
                    'type'        => 'client',
                    'id'          => $c->id,
                    'name'        => $c->name,
                    'subtitle'    => $c->phone ? ('Phone: ' . $c->phone) : ($c->passport_number ? ('Passport: ' . $c->passport_number) : 'Client'),
                    'badge'       => 'CLIENT',
                    'badge_class' => 'bg-warning text-dark',
                    'avatar'      => null,
                    'company_id'  => $actorId,
                    'is_online'   => $isOnline,
                ];
            })->toArray();

            $clients = array_merge($clients, $webClients);

            // B. If fewer than 50 clients found, also fetch App Panel Users (Mobile Pilgrims)
            if (count($clients) < 50) {
                $appUserQuery = AppUser::where('user_type', 'client')
                    ->select('id', 'name', 'email', 'phone', 'passport', 'company_name', 'hgo_id');

                if ($actorType === 'company') {
                    $comp = Company::find($actorId);
                    $compName = $comp ? trim($comp->company_name) : '';

                    $appUserQuery->where(function ($q) use ($actorId, $compName) {
                        $q->where('hgo_id', $actorId);
                        if ($compName) {
                            $q->orWhere('company_name', 'like', "%{$compName}%");
                        }
                    });
                }

                if (!empty($search)) {
                    $appUserQuery->where(function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%")
                          ->orWhere('email', 'like', "%{$search}%")
                          ->orWhere('phone', 'like', "%{$search}%")
                          ->orWhere('passport', 'like', "%{$search}%");
                    });
                }

                $appClients = $appUserQuery->take(50 - count($clients))->get()->map(function ($u) use ($actorId, $onlineKeys) {
                    $isOnline = isset($onlineKeys["client_{$u->id}"]);
                    return [
                        'type'        => 'client',
                        'id'          => $u->id,
                        'name'        => $u->name,
                        'subtitle'    => $u->phone ? ('Phone: ' . $u->phone) : ($u->email ?: 'Pilgrim App User'),
                        'badge'       => 'APP CLIENT',
                        'badge_class' => 'bg-info text-white',
                        'avatar'      => null,
                        'company_id'  => $u->hgo_id ?: $actorId,
                        'is_online'   => $isOnline,
                    ];
                })->toArray();

                $clients = array_merge($clients, $appClients);
            }

            $result['clients'] = $clients;
        }

        return $result;
    }

    /**
     * Get eligible members for Group or Broadcast creation.
     * - If User: Returns Companies (Rule 7 & 9)
     * - If Company: Returns its own Clients (Rule 8 & 10)
     */
    public static function getEligibleMembersForGroup(array $actor, ?string $search = null): array
    {
        $actorType = strtolower($actor['type'] ?? '');
        $actorId   = (int) ($actor['id'] ?? 0);
        $search    = trim($search ?? '');

        // User can add Companies
        if ($actorType === 'user') {
            $compQuery = Company::select('id', 'company_name', 'company_code', 'company_logo');
            if (!empty($search)) {
                $compQuery->where(function ($q) use ($search) {
                    $q->where('company_name', 'like', "%{$search}%")
                      ->orWhere('company_code', 'like', "%{$search}%");
                });
            }
            return $compQuery->take(100)->get()->map(function ($c) {
                return [
                    'type'     => 'company',
                    'id'       => $c->id,
                    'name'     => $c->company_name ?? ('Company #' . $c->id),
                    'subtitle' => $c->company_code ? ('Code: ' . $c->company_code) : 'Munazzam Agency',
                    'avatar'   => $c->company_logo ? asset($c->company_logo) : null,
                ];
            })->toArray();
        }

        // Company can add its own Clients
        if ($actorType === 'company') {
            $comp = Company::find($actorId);
            $compName = $comp ? trim($comp->company_name) : '';

            $clientModelQuery = Client::select('id', 'name', 'company_name', 'phone', 'passport_number')
                ->where(function ($q) use ($actorId, $compName) {
                    $q->whereHas('bookings', function ($b) use ($actorId) {
                        $b->where('company_id', $actorId);
                    });
                    if ($compName) {
                        $q->orWhere('company_name', 'like', "%{$compName}%");
                    }
                });

            if (!empty($search)) {
                $clientModelQuery->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%");
                });
            }

            $list = $clientModelQuery->take(100)->get()->map(function ($c) {
                return [
                    'type'     => 'client',
                    'id'       => $c->id,
                    'name'     => $c->name,
                    'subtitle' => $c->phone ? ('Phone: ' . $c->phone) : ($c->passport_number ? ('Passport: ' . $c->passport_number) : 'Client'),
                    'avatar'   => null,
                ];
            })->toArray();

            // Also include matching app users
            if (count($list) < 100) {
                $appUserQuery = AppUser::where('user_type', 'client')
                    ->where(function ($q) use ($actorId, $compName) {
                        $q->where('hgo_id', $actorId);
                        if ($compName) {
                            $q->orWhere('company_name', 'like', "%{$compName}%");
                        }
                    });

                if (!empty($search)) {
                    $appUserQuery->where(function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%")
                          ->orWhere('phone', 'like', "%{$search}%");
                    });
                }

                $appList = $appUserQuery->take(100 - count($list))->get()->map(function ($u) {
                    return [
                        'type'     => 'client',
                        'id'       => $u->id,
                        'name'     => $u->name,
                        'subtitle' => $u->phone ? ('Phone: ' . $u->phone) : ($u->email ?: 'Pilgrim App User'),
                        'avatar'   => null,
                    ];
                })->toArray();

                $list = array_merge($list, $appList);
            }

            return $list;
        }

        return [];
    }
}
