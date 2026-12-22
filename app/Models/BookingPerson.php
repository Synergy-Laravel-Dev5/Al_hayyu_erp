<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookingPerson extends Model
{
    protected $table = 'booking_persons';

    protected $fillable = [
        'booking_id',
        'hajj_id',
        'hb_number',
        'full_name',
        'father_name',
        'gender',
        'surname',
        'given_name',
        'dob',
        'passport_number',
        'date_of_issue',
        'passport_issue_date',
        'passport_expiry_date',
        'cnic',
        'phone',
        'photo',
        'ticket_status',
        'passport_image',
        'room_number',
        'room_group_id',
        'room_type',
        'hotel_name',
        'location',
        'room_gender',
    ];

    protected static function booted()
    {
        static::creating(function ($person) {
            // If booking_id is provided, check if an HB number already exists for that booking
            if (!empty($person->booking_id)) {
                $existing = self::where('booking_id', $person->booking_id)
                    ->whereNotNull('hb_number')
                    ->where('hb_number', '!=', '')
                    ->value('hb_number');
                if (!empty($existing)) {
                    $person->hb_number = self::formatHbNumber($existing);
                }
            }

            if (empty($person->hb_number)) {
                $person->hb_number = self::generateNextHbNumber($person->booking_id);
            } else {
                $person->hb_number = self::formatHbNumber($person->hb_number);
            }

            // Auto-generate Hajj ID ({COMPANY_PREFIX}27001, ...) if empty
            if (empty($person->hajj_id)) {
                $person->hajj_id = self::generateNextHajjId($person->booking_id);
            } else {
                $person->hajj_id = self::formatHajjId($person->hajj_id, $person->booking_id);
            }
        });

        static::saving(function ($person) {
            if (empty($person->dob)) $person->dob = null;
            if (empty($person->date_of_issue)) $person->date_of_issue = null;
            if (empty($person->passport_issue_date)) $person->passport_issue_date = null;
            if (empty($person->passport_expiry_date)) $person->passport_expiry_date = null;
        });

        static::updating(function ($person) {
            if (!empty($person->hb_number)) {
                $person->hb_number = self::formatHbNumber($person->hb_number);
            }
            if (!empty($person->hajj_id)) {
                $person->hajj_id = self::formatHajjId($person->hajj_id, $person->booking_id);
            }
        });
    }

    /**
     * Build a short uppercase prefix from a company's name (e.g. "Mina Al Arfat Travels" -> "MAAT").
     */
    public static function getCompanyPrefix(?int $bookingId = null, ?int $companyId = null): string
    {
        $company = null;
        if ($companyId) {
            $company = Company::find($companyId);
        } elseif ($bookingId) {
            $booking = Booking::with('company')->find($bookingId);
            $company = $booking?->company;
        }
        if (!$company && function_exists('isCompanyUser') && isCompanyUser() && function_exists('getAuthCompany')) {
            $company = getAuthCompany();
        }

        $rawName = $company ? ($company->company_name ?? $company->name ?? '') : 'Al-Hayyu Munazzam';
        $clean = preg_replace('/\b(pvt\.?|private|ltd\.?|limited|inc\.?|llc|co\.?|company|and)\b/i', ' ', $rawName);
        $clean = str_replace(['(', ')', '&', '-', '_', '.', ','], ' ', $clean);
        $words = preg_split('/\s+/', trim($clean), -1, PREG_SPLIT_NO_EMPTY);

        $initials = '';
        foreach ($words as $w) {
            $ch = preg_replace('/[^A-Za-z0-9]/', '', $w);
            if ($ch !== '') {
                $initials .= strtoupper($ch[0]);
            }
            if (strlen($initials) >= 4) {
                break;
            }
        }

        if (strlen($initials) < 2) {
            $alpha = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $rawName));
            $initials = substr($alpha ?: 'AHM', 0, 3);
        }

        return $initials ?: 'AHM';
    }

    /**
     * Standardize Hajj ID to company prefix + year + sequence: e.g. MAAT27001, AHM27001.
     */
    public static function formatHajjId(?string $value, ?int $bookingId = null, ?int $companyId = null): ?string
    {
        if (empty($value)) {
            return null;
        }
        $trimmed = strtoupper(trim($value));
        $prefix = self::getCompanyPrefix($bookingId, $companyId);
        $yearSuffix = substr((string) (session('dashboard_year', 2027) ?: 2027), -2);
        if ($bookingId) {
            $booking = Booking::find($bookingId);
            if ($booking && $booking->package_year) {
                $yearSuffix = substr((string) $booking->package_year, -2);
            }
        }

        // If purely digits or legacy PW27NNN, convert to current company prefix
        if (preg_match('/^(?:PW)?(?:2\d)?(\d+)$/i', $trimmed, $matches)) {
            $num = (int) $matches[1];
            return $prefix . $yearSuffix . str_pad($num, 3, '0', STR_PAD_LEFT);
        }

        return $trimmed;
    }

    /**
     * Mutator to ensure hajj_id is always saved in standard format
     */
    public function setHajjIdAttribute($value)
    {
        $this->attributes['hajj_id'] = self::formatHajjId($value, $this->booking_id ?? null);
    }

    /**
     * Auto-generate sequential Hajj ID per company (e.g. MAAT27001, MAAT27002, ...)
     */
    public static function generateNextHajjId(?int $bookingId = null, ?int $companyId = null): string
    {
        $booking = $bookingId ? Booking::find($bookingId) : null;
        $resolvedCompanyId = $companyId ?? ($booking?->company_id);
        $prefix = self::getCompanyPrefix($bookingId, $resolvedCompanyId);
        $yearSuffix = substr((string) ($booking?->package_year ?? session('dashboard_year', 2027) ?: 2027), -2);
        $fullPrefix = $prefix . $yearSuffix;

        $maxNum = 0;
        $query = self::whereNotNull('hajj_id')
            ->where('hajj_id', '!=', '')
            ->where('hajj_id', 'LIKE', $fullPrefix . '%');

        if ($resolvedCompanyId) {
            $query->whereHas('booking', fn($q) => $q->where('company_id', $resolvedCompanyId));
        } else {
            $query->whereHas('booking');
        }

        $all = $query->pluck('hajj_id');

        foreach ($all as $hid) {
            if (preg_match('/^' . preg_quote($fullPrefix, '/') . '(\d+)$/i', $hid, $matches)) {
                $val = (int) $matches[1];
                if ($val > $maxNum) {
                    $maxNum = $val;
                }
            }
        }

        $next = $maxNum > 0 ? ($maxNum + 1) : 1;

        return $fullPrefix . str_pad($next, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Standardize HB number to strict 4-digit format: HB0001, HB0002, ..., HB0010
     */
    public static function formatHbNumber(?string $value): ?string
    {
        if (empty($value)) {
            return null;
        }
        $trimmed = trim($value);
        if (preg_match('/(\d+)/', $trimmed, $matches)) {
            $num = (int) $matches[1];
            return 'HB' . str_pad($num, 4, '0', STR_PAD_LEFT);
        }
        return $trimmed;
    }

    /**
     * Mutator to ensure hb_number is always saved in standard HB0001 format
     */
    public function setHbNumberAttribute($value)
    {
        $this->attributes['hb_number'] = self::formatHbNumber($value);
    }

    /**
     * Auto-generate sequential HB number (HB0001, HB0002, ...)
     * If booking_id is provided and that booking already has an HB number, inherits it.
     */
    public static function generateNextHbNumber(?int $bookingId = null): string
    {
        if ($bookingId) {
            $existing = self::where('booking_id', $bookingId)
                ->whereNotNull('hb_number')
                ->where('hb_number', '!=', '')
                ->first();
            if ($existing && !empty($existing->hb_number)) {
                return self::formatHbNumber($existing->hb_number);
            }
        }

        $maxNum = 0;
        $all = self::whereNotNull('hb_number')
            ->where('hb_number', '!=', '')
            ->whereHas('booking')
            ->pluck('hb_number');

        foreach ($all as $hb) {
            if (preg_match('/(\d+)/', $hb, $matches)) {
                $val = (int) $matches[1];
                if ($val > $maxNum) {
                    $maxNum = $val;
                }
            }
        }

        $next = $maxNum > 0 ? ($maxNum + 1) : 1;

        return 'HB' . str_pad($next, 4, '0', STR_PAD_LEFT);
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function roomAllocations()
    {
        return $this->hasMany(BookingPersonRoomAllocation::class, 'booking_person_id');
    }
    public function documents()
    {
        return $this->hasOne(\App\Models\PersonDocument::class, 'person_id');
    }
}
