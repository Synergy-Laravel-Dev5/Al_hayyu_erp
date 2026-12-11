<?php

namespace App\Services\Chat;

use App\Models\User;
use App\Models\Company;
use App\Models\Client;
use App\Models\AppPanel\User as AppUser;

class ChatPermissionService
{
    /**
     * Determine if $actor can chat with $target in a direct chat.
     */
    public static function canChat(array $actor, array $target): array
    {
        $actorType  = strtolower($actor['type'] ?? '');
        $actorId    = (int) ($actor['id'] ?? 0);
        $targetType = strtolower($target['type'] ?? '');
        $targetId   = (int) ($target['id'] ?? 0);

        // Same person cannot chat with themselves
        if ($actorType === $targetType && $actorId === $targetId) {
            return ['allowed' => false, 'reason' => 'You cannot start a chat with yourself.'];
        }

        // Bot is open to everyone
        if ($targetType === 'bot' || $actorType === 'bot') {
            return ['allowed' => true, 'reason' => null];
        }

        // ==========================================
        // RULE 1: User <-> User (Allowed)
        // ==========================================
        if ($actorType === 'user' && $targetType === 'user') {
            return ['allowed' => true, 'reason' => null];
        }

        // ==========================================
        // RULE 2: User <-> Company (Allowed)
        // ==========================================
        if (($actorType === 'user' && $targetType === 'company') || ($actorType === 'company' && $targetType === 'user')) {
            return ['allowed' => true, 'reason' => null];
        }

        // ==========================================
        // RULE 3: Company <-> Company (Allowed)
        // ==========================================
        if ($actorType === 'company' && $targetType === 'company') {
            return ['allowed' => true, 'reason' => null];
        }

        // ==========================================
        // RULE 4: Company <-> Client
        // (Company can ONLY chat with its OWN clients)
        // ==========================================
        if ($actorType === 'company' && $targetType === 'client') {
            $companyId = $actorId;
            $clientCompanyId = $target['company_id'] ?? ChatAuthService::resolveCompanyIdForClient($targetId);

            if ($clientCompanyId && (int)$clientCompanyId === (int)$companyId) {
                return ['allowed' => true, 'reason' => null];
            }

            // Fallback: Check if client has any booking under this company
            $hasBooking = \App\Models\Booking::where('client_id', $targetId)
                ->where('company_id', $companyId)
                ->exists();

            if ($hasBooking) {
                return ['allowed' => true, 'reason' => null];
            }

            return [
                'allowed' => false,
                'reason'  => 'Companies are only authorized to chat with their own registered clients.'
            ];
        }

        if ($actorType === 'client' && $targetType === 'company') {
            $clientCompanyId = $actor['company_id'] ?? ChatAuthService::resolveCompanyIdForClient($actorId);

            if ($clientCompanyId && (int)$clientCompanyId === (int)$targetId) {
                return ['allowed' => true, 'reason' => null];
            }

            // Fallback: Check if client has any booking under this company
            $hasBooking = \App\Models\Booking::where('client_id', $actorId)
                ->where('company_id', $targetId)
                ->exists();

            if ($hasBooking) {
                return ['allowed' => true, 'reason' => null];
            }

            return [
                'allowed' => false,
                'reason'  => 'Clients are only permitted to chat with their designated company.'
            ];
        }

        // ==========================================
        // RULE 5: Client <-> User
        // (System Users / Admins can chat with Clients and vice versa)
        // ==========================================
        if ($actorType === 'client' && $targetType === 'user') {
            return ['allowed' => true, 'reason' => null];
        }

        if ($actorType === 'user' && $targetType === 'client') {
            return ['allowed' => true, 'reason' => null];
        }

        // ==========================================
        // BLOCKED: Client <-> Client
        // ==========================================
        if ($actorType === 'client' && $targetType === 'client') {
            return [
                'allowed' => false,
                'reason'  => 'Clients are not permitted to chat with other clients.'
            ];
        }

        return [
            'allowed' => false,
            'reason'  => 'Chat between these participant types is not authorized.'
        ];
    }

    /**
     * Validate Group Creation:
     * - User can only create group of Companies (Rule 7)
     * - Company can only create group of its own Clients (Rule 8)
     */
    public static function canCreateGroup(array $creator, array $members): array
    {
        $creatorType = strtolower($creator['type'] ?? '');
        $creatorId   = (int) ($creator['id'] ?? 0);

        if ($creatorType === 'client') {
            return [
                'allowed' => false,
                'reason'  => 'Clients are not permitted to create groups.'
            ];
        }

        if (empty($members)) {
            return [
                'allowed' => false,
                'reason'  => 'Please select at least one member to create a group.'
            ];
        }

        // RULE 7: User can ONLY create group of companies
        if ($creatorType === 'user') {
            foreach ($members as $m) {
                $mType = strtolower($m['type'] ?? '');
                if ($mType !== 'company') {
                    return [
                        'allowed' => false,
                        'reason'  => 'System users are only allowed to create Groups consisting of Companies.'
                    ];
                }
            }
            return ['allowed' => true, 'reason' => null];
        }

        // RULE 8: Company can ONLY create group of its OWN clients
        if ($creatorType === 'company') {
            foreach ($members as $m) {
                $mType = strtolower($m['type'] ?? '');
                $mId   = (int) ($m['id'] ?? 0);

                if ($mType !== 'client') {
                    return [
                        'allowed' => false,
                        'reason'  => 'Companies are only allowed to create Groups with their own Clients.'
                    ];
                }

                $clientCompId = $m['company_id'] ?? ChatAuthService::resolveCompanyIdForClient($mId);
                $hasBooking = \App\Models\Booking::where('client_id', $mId)->where('company_id', $creatorId)->exists();

                if ((int)$clientCompId !== (int)$creatorId && !$hasBooking) {
                    return [
                        'allowed' => false,
                        'reason'  => 'One or more selected clients do not belong to your company.'
                    ];
                }
            }
            return ['allowed' => true, 'reason' => null];
        }

        return ['allowed' => false, 'reason' => 'Unauthorized group creation.'];
    }

    /**
     * Validate Broadcast Creation:
     * - User can broadcast to Companies (Rule 9)
     * - Company can broadcast to its own Clients (Rule 10)
     */
    public static function canCreateBroadcast(array $creator, array $recipients): array
    {
        $creatorType = strtolower($creator['type'] ?? '');
        $creatorId   = (int) ($creator['id'] ?? 0);

        if ($creatorType === 'client') {
            return [
                'allowed' => false,
                'reason'  => 'Clients are not permitted to create broadcast lists.'
            ];
        }

        if (empty($recipients)) {
            return [
                'allowed' => false,
                'reason'  => 'Please select at least one recipient for the broadcast list.'
            ];
        }

        // RULE 9: User can broadcast to companies
        if ($creatorType === 'user') {
            foreach ($recipients as $r) {
                $rType = strtolower($r['type'] ?? '');
                if ($rType !== 'company') {
                    return [
                        'allowed' => false,
                        'reason'  => 'System users can only create Broadcast lists targeted to Companies.'
                    ];
                }
            }
            return ['allowed' => true, 'reason' => null];
        }

        // RULE 10: Company can broadcast to its own clients
        if ($creatorType === 'company') {
            foreach ($recipients as $r) {
                $rType = strtolower($r['type'] ?? '');
                $rId   = (int) ($r['id'] ?? 0);

                if ($rType !== 'client') {
                    return [
                        'allowed' => false,
                        'reason'  => 'Companies can only create Broadcast lists targeted to their own Clients.'
                    ];
                }

                $clientCompId = $r['company_id'] ?? ChatAuthService::resolveCompanyIdForClient($rId);
                $hasBooking = \App\Models\Booking::where('client_id', $rId)->where('company_id', $creatorId)->exists();

                if ((int)$clientCompId !== (int)$creatorId && !$hasBooking) {
                    return [
                        'allowed' => false,
                        'reason'  => 'One or more selected clients do not belong to your company.'
                    ];
                }
            }
            return ['allowed' => true, 'reason' => null];
        }

        return ['allowed' => false, 'reason' => 'Unauthorized broadcast creation.'];
    }
}
