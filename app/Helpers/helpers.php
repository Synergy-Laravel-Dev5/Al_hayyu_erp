<?php
use App\Models\UserActivity;
use Illuminate\Support\Facades\Auth;

if (!function_exists('logUserActivity')) {

    function logUserActivity($activityType, $details = null, $entityId = null, $entityType = null, $targetCompanyId = null)
    {
        try {
            $userId = null;
            $companyId = $targetCompanyId;
            $companyLoginId = null;
            $actorName = 'System';

            if (Auth::guard('company')->check()) {
                $compLogin = Auth::guard('company')->user();
                $companyLoginId = $compLogin->id;
                $companyId = $compLogin->company_id;
                $compName = $compLogin->company->company_name ?? ($compLogin->company->name ?? 'Company');
                $actorName = "Company: {$compName} ({$compLogin->email})";
            } elseif (Auth::guard('account')->check()) {
                $accUser = Auth::guard('account')->user();
                if ((int)$accUser->role_id === 2) {
                    $comp = \App\Services\LedgerSyncService::findOrCreateCompanyForAccountUser($accUser);
                    $companyId = $comp ? $comp->id : null;
                    $actorName = "Company: {$accUser->name} ({$accUser->email})";
                } else {
                    $actorName = "Account Admin: {$accUser->name}";
                }
            } elseif (Auth::guard('web')->check()) {
                $webUser = Auth::guard('web')->user();
                $userId = $webUser->id;
                if ($webUser->company_id) {
                    $companyId = $webUser->company_id;
                    $compName = $webUser->company->company_name ?? ($webUser->company->name ?? 'Company');
                    $actorName = "User: {$webUser->name} ({$compName})";
                } else {
                    $actorName = "Admin: {$webUser->name}";
                    // Auto-resolve companyId for Admin actions if not explicitly passed
                    if (!$companyId && $entityType && $entityId) {
                        if ($entityType === 'Company') {
                            $companyId = $entityId;
                        } elseif ($entityType === 'Booking') {
                            $companyId = \App\Models\Booking::where('id', $entityId)->value('company_id');
                        } elseif ($entityType === 'Transaction') {
                            $companyId = \App\Models\Transaction::where('id', $entityId)->value('company_id');
                        } elseif ($entityType === 'Package') {
                            $companyId = \App\Models\Package::where('id', $entityId)->value('company_id');
                        } elseif ($entityType === 'Client') {
                            $companyId = \App\Models\Client::where('id', $entityId)->value('company_id');
                        } elseif ($entityType === 'User') {
                            $companyId = \App\Models\User::where('id', $entityId)->value('company_id');
                        }
                    }
                }
            }

            UserActivity::create([
                'user_id'          => $userId,
                'company_id'       => $companyId,
                'company_login_id' => $companyLoginId,
                'actor_name'       => $actorName,
                'activity_type'    => $activityType,
                'details'          => $details,
                'entity_id'        => $entityId,
                'entity_type'      => $entityType,
                'ip_address'       => request()->ip(),
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Failed to log user activity: ' . $e->getMessage());
        }
    }
}

if (!function_exists('isCompanyUser')) {
    function isCompanyUser()
    {
        if (Auth::guard('company')->check()) {
            return true;
        }
        if (Auth::guard('web')->check() && Auth::guard('web')->user()->company_id) {
            return true;
        }
        if (Auth::guard('account')->check()) {
            $accUser = Auth::guard('account')->user();
            if ($accUser && (int)$accUser->role_id === 2) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('getAuthCompanyId')) {
    function getAuthCompanyId()
    {
        if (Auth::guard('company')->check()) {
            return Auth::guard('company')->user()->company_id;
        }
        if (Auth::guard('web')->check() && Auth::guard('web')->user()->company_id) {
            return Auth::guard('web')->user()->company_id;
        }
        if (Auth::guard('account')->check()) {
            $accUser = Auth::guard('account')->user();
            if ($accUser && (int)$accUser->role_id === 2) {
                $comp = \App\Services\LedgerSyncService::findOrCreateCompanyForAccountUser($accUser);
                return $comp ? $comp->id : null;
            }
        }
        return null;
    }
}

if (!function_exists('getAuthCompany')) {
    function getAuthCompany()
    {
        if (Auth::guard('company')->check()) {
            return Auth::guard('company')->user()->company;
        }
        
        if (Auth::guard('web')->check() && Auth::guard('web')->user()->company_id) {
            return Auth::guard('web')->user()->company;
        }

        if (Auth::guard('account')->check()) {
            $accUser = Auth::guard('account')->user();
            if ($accUser && (int)$accUser->role_id === 2) {
                return \App\Services\LedgerSyncService::findOrCreateCompanyForAccountUser($accUser);
            }
        }
        return null;
    }
}

if (!function_exists('companyCan')) {
    function companyCan(string $permission): bool
    {
        if (!isCompanyUser()) {
            return false;
        }
        $comp = getAuthCompany();
        if (!$comp) {
            return false;
        }
        if ($comp->permissions === null) {
            return true;
        }
        return is_array($comp->permissions) && in_array($permission, $comp->permissions, true);
    }
}

if (!function_exists('sendAppNotification')) {
    /**
     * Send in-app notification to Admin, Company, or User
     */
    function sendAppNotification(
        string $title,
        string $message,
        ?string $link = null,
        string $type = 'info',
        string $icon = 'mdi-bell-ring-outline',
        bool $forAdmin = false,
        ?int $companyId = null,
        ?int $userId = null
    ) {
        try {
            return \App\Models\AppNotification::create([
                'user_id'    => $userId,
                'company_id' => $companyId,
                'for_admin'  => $forAdmin,
                'title'      => $title,
                'message'    => $message,
                'type'       => $type,
                'icon'       => $icon,
                'link'       => $link,
                'is_read'    => false,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Failed to send app notification: ' . $e->getMessage());
            return null;
        }
    }
}

if (!function_exists('getAuthUnreadNotificationsCount')) {
    function getAuthUnreadNotificationsCount()
    {
        try {
            return \App\Models\AppNotification::forCurrentAuth()->where('is_read', false)->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }
}

if (!function_exists('getAuthRecentNotifications')) {
    function getAuthRecentNotifications($limit = 6)
    {
        try {
            return \App\Models\AppNotification::forCurrentAuth()->latest()->take($limit)->get();
        } catch (\Throwable $e) {
            return collect();
        }
    }
}

if (!function_exists('uploadFileToPublic')) {
    /**
     * Move uploaded file directly into public/assets/uploads/$subFolder
     * Avoids any dependency on symlinks, Storage disks, or cPanel 403 /storage/ folder restrictions.
     * Returns relative asset path e.g. 'assets/uploads/bookings/persons/photo/17260000_abc123.jpg'
     */
    function uploadFileToPublic($file, string $subFolder = 'uploads'): ?string
    {
        if (!$file || !($file instanceof \Illuminate\Http\UploadedFile)) {
            return null;
        }

        $cleanSubFolder = trim(str_replace('\\', '/', $subFolder), '/');
        $targetDir = public_path('assets/uploads/' . $cleanSubFolder);

        if (!file_exists($targetDir)) {
            @mkdir($targetDir, 0777, true);
        }

        $extension = $file->getClientOriginalExtension() ?: 'bin';
        $filename = time() . '_' . uniqid() . '.' . $extension;

        $file->move($targetDir, $filename);

        return 'assets/uploads/' . $cleanSubFolder . '/' . $filename;
    }
}

if (!function_exists('deletePublicFile')) {
    /**
     * Safely delete a file from public/assets/uploads, public/storage, etc.
     */
    function deletePublicFile(?string $relativePath): void
    {
        if (!$relativePath) {
            return;
        }
        $cleanPath = trim(str_replace('\\', '/', $relativePath), '/');
        $filesToCheck = [
            public_path($cleanPath),
            public_path('assets/uploads/' . $cleanPath),
            public_path('storage/' . $cleanPath),
            storage_path('app/public/' . $cleanPath),
        ];
        foreach ($filesToCheck as $file) {
            if (file_exists($file) && !is_dir($file)) {
                @unlink($file);
            }
        }
    }
}

if (!function_exists('resolveFilePath')) {
    /**
     * Resolve absolute filesystem path for a file stored in assets/uploads, images, storage, etc.
     */
    function resolveFilePath(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        $clean = trim(str_replace('\\', '/', $path), '/');

        if (file_exists(public_path($clean))) {
            return public_path($clean);
        }

        if (file_exists(public_path('assets/uploads/' . $clean))) {
            return public_path('assets/uploads/' . $clean);
        }

        if (file_exists(public_path('assets/images/transaction_proofs/' . $clean))) {
            return public_path('assets/images/transaction_proofs/' . $clean);
        }

        if (file_exists(public_path('assets/agent_transactions/' . $clean))) {
            return public_path('assets/agent_transactions/' . $clean);
        }

        if (file_exists(public_path('storage/' . $clean))) {
            return public_path('storage/' . $clean);
        }

        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($clean)) {
            return \Illuminate\Support\Facades\Storage::disk('public')->path($clean);
        }

        return null;
    }
}

if (!function_exists('getMediaUrl')) {
    /**
     * Get clean direct asset URL for any document / image in the system.
     * Works with direct assets/, public/storage, uploads/, full URLs, or raw filenames.
     */
    function getMediaUrl(?string $path, string $fallback = 'assets/images/no-image.png'): string
    {
        if (!$path) {
            return asset($fallback);
        }

        $clean = trim(str_replace('\\', '/', $path), '/');

        if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            return $clean;
        }

        if (str_starts_with($clean, 'public/')) {
            $clean = substr($clean, 7);
        }

        // Exact match in public directory
        if (file_exists(public_path($clean))) {
            return asset($clean);
        }

        // Direct assets/ or uploads/
        if (str_starts_with($clean, 'assets/')) {
            return asset($clean);
        }

        if (str_starts_with($clean, 'uploads/')) {
            return asset('assets/' . $clean);
        }

        // Check if file exists in assets/uploads/
        if (file_exists(public_path('assets/uploads/' . $clean))) {
            return asset('assets/uploads/' . $clean);
        }

        // Check if file exists in assets/images/transaction_proofs
        if (file_exists(public_path('assets/images/transaction_proofs/' . $clean))) {
            return asset('assets/images/transaction_proofs/' . $clean);
        }

        // Check if file exists in assets/agent_transactions
        if (file_exists(public_path('assets/agent_transactions/' . $clean))) {
            return asset('assets/agent_transactions/' . $clean);
        }

        // Fallback for legacy paths in storage/
        if (file_exists(public_path('storage/' . $clean))) {
            return asset('storage/' . $clean);
        }

        if (str_starts_with($clean, 'storage/')) {
            return asset($clean);
        }

        return asset('assets/uploads/' . $clean);
    }
}

if (!function_exists('formatCnic')) {
    /**
     * Format a Pakistani CNIC/NIC number to standard format: XXXXX-XXXXXXX-X (e.g. 13302-4727133-0)
     * If the input is empty or not a 13-digit number, returns the original cleaned value.
     *
     * @param string|int|null $cnic
     * @return string|null
     */
    function formatCnic($cnic): ?string
    {
        if ($cnic === null) {
            return null;
        }

        $str = trim((string) $cnic);
        if ($str === '') {
            return '';
        }

        // Avoid touching file paths or URLs
        if (str_contains($str, '/') || str_contains($str, '\\') || preg_match('/\.(jpg|jpeg|png|webp|pdf)$/i', $str)) {
            return $str;
        }

        // Extract numeric digits
        $digits = preg_replace('/\D/', '', $str);

        // Standard Pakistani CNIC has 13 numeric digits: 5 - 7 - 1
        if (strlen($digits) === 13) {
            return substr($digits, 0, 5) . '-' . substr($digits, 5, 7) . '-' . substr($digits, 12, 1);
        }

        return $str;
    }
}