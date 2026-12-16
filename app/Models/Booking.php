<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'booking_number',
        'client_id',
        'company_id',
        'package_id',
        'booking_for',
        'package_type',
        'passport_number',
        'package_year',
        'cnic',
        'no_of_pax',
        'care_of',
        'voucher_number',
        'card_number',
        'phone',
        'emergency_phone',
        'cnic_front',
        'cnic_back',
        'passport_photo',
        'photo',
        'medical_certificate',
        'nominee_name',
        'nominee_relation',
        'nominee_cnic',
        'nominee_mobile',
        'departure_date',
        'departure_flight',
        'departure_time',
        'departure_airline',
        'departure_pnr',
        'arrival_date',
        'arrival_flight',
        'arrival_time',
        'arrival_airline',
        'arrival_pnr',
        'flight_attachment',
        'visa_passport',
        'visa_given_name',
        'visa_sur_name',
        'visa_dob',
        'visa_company',
        'visa_send_to',
        'package_name',
        'package_cost',
        'extra_facilities_amount',
        'extra_facilities_details',
        'discount',
        'discount_reason',
        'visa_charges',
        'flight_charges',
        'other_charges',
        'total_amount',
        'total_received',
        'balance',
        'payment_mode',
        'receipt_no',
        'payment_proof',
        'status',
        'is_first_approved',
        'is_final_approved',
        'first_approved_by',
        'first_approved_at',
        'agreement_signature',
    ];

    protected static function booted()
    {
        static::saving(function ($booking) {
            $uppercaseFields = [
                'booking_for', 'care_of', 'package_name', 'departure_flight',
                'departure_airline', 'departure_pnr', 'arrival_flight',
                'arrival_airline', 'arrival_pnr', 'payment_mode', 'receipt_no',
                'voucher_number', 'passport_number', 'nominee_name', 'nominee_relation'
            ];
            foreach ($uppercaseFields as $field) {
                if (!empty($booking->{$field}) && is_string($booking->{$field})) {
                    $booking->{$field} = mb_strtoupper(trim($booking->{$field}));
                }
            }
            if (!empty($booking->cnic)) {
                $booking->cnic = formatCnic($booking->cnic);
            }
            if (!empty($booking->nominee_cnic)) {
                $booking->nominee_cnic = formatCnic($booking->nominee_cnic);
            }
        });

        static::deleting(function ($booking) {
            \App\Services\LedgerSyncService::deleteSyncedLedgerEntriesForBooking($booking);
            $booking->transactions()->delete();
        });

        static::restoring(function ($booking) {
            $transactions = \App\Models\Transaction::onlyTrashed()->where('booking_id', $booking->id)->get();
            foreach ($transactions as $txn) {
                $txn->restore();
                if ($booking->isFinalApproved() && $txn->status === 'confirmed') {
                    \App\Services\LedgerSyncService::syncTransactionToLedger($txn);
                }
            }
        });
    }

    public function firstApprover()
    {
        return $this->belongsTo(User::class, 'first_approved_by');
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    public function persons()
    {
        return $this->hasMany(BookingPerson::class);
    }

    public function hotels()
    {
        return $this->hasMany(BookingHotel::class);
    }

    public function transports()
    {
        return $this->hasMany(BookingTransport::class);
    }

    public function visas()
    {
        return $this->hasMany(BookingVisa::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function getTransactionsPaidAttribute(): float
    {
        return (float) $this->transactions()->where('status', 'confirmed')->sum('amount');
    }

    public function getTotalPaidAttribute(): float
    {
        if ($this->transactions()->exists()) {
            return (float) $this->transactions_paid;
        }
        return (float) ($this->total_received ?? 0);
    }

    public function isFinalApproved(): bool
    {
        return (bool) $this->is_final_approved || in_array($this->status, ['approved', 'confirmed']);
    }

    public function canBeEdited(): bool
    {
        // Company User: can edit bookings belonging to their company (if not final approved, or if permitted)
        if (function_exists('isCompanyUser') && isCompanyUser()) {
            $companyId = function_exists('getAuthCompanyId') ? getAuthCompanyId() : null;
            if ((int) $this->company_id !== (int) $companyId) {
                return false;
            }
            if (function_exists('companyCan') && !companyCan('booking_edit')) {
                return false;
            }
            return !$this->isFinalApproved();
        }

        // Web User: Admin or staff with edit permissions can always edit
        if (auth('web')->check()) {
            $user = auth('web')->user();
            return ($user?->isAdmin() ?? false) || ($user?->canApproveOrManage() ?? false) || ($user?->can('booking_edit') ?? false);
        }

        return false;
    }

    public function getBookingForAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getCareOfAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getPackageNameAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getDepartureFlightAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getDepartureAirlineAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getDeparturePnrAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getArrivalFlightAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getArrivalAirlineAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getArrivalPnrAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getPaymentModeAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getReceiptNoAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getVoucherNumberAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getPassportNumberAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getNomineeNameAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getNomineeRelationAttribute($value)
    {
        return $value ? mb_strtoupper($value) : $value;
    }

    public function getCnicAttribute($value)
    {
        return formatCnic($value);
    }

    public function getNomineeCnicAttribute($value)
    {
        return formatCnic($value);
    }
}
