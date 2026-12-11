<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaction extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'client_id',
        'company_id',
        'booking_id',
        'payment_type',
        'amount',
        'payment_date',
        'reference_number',
        'proof_of_payment',
        'notes',
        'status',
        'agent_transaction_id',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'amount'       => 'decimal:2',
    ];

    protected $appends = ['proof_url'];

    public function getProofUrlAttribute(): ?string
    {
        if (empty($this->proof_of_payment)) {
            return null;
        }

        $img = trim($this->proof_of_payment);

        if (filter_var($img, FILTER_VALIDATE_URL)) {
            return $img;
        }

        if (function_exists('getMediaUrl')) {
            return getMediaUrl($img);
        }

        return asset('assets/images/transaction_proofs/' . $img);
    }

    protected static function booted()
    {
        static::deleting(function ($transaction) {
            \App\Services\LedgerSyncService::deleteSyncedLedgerEntry($transaction);
        });

        static::restored(function ($transaction) {
            if ($transaction->status === 'confirmed') {
                $booking = $transaction->booking;
                if (!$booking || $booking->isFinalApproved()) {
                    \App\Services\LedgerSyncService::syncTransactionToLedger($transaction);
                }
            }
        });
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function agentTransaction()
    {
        return $this->belongsTo(AgentTransaction::class, 'agent_transaction_id');
    }

    // ─── Scopes ──────────────────────────────────────────────────────
    public function scopeConfirmed($query)
    {
        return $query->where('status', 'confirmed');
    }

    public function scopeForClient($query, $clientId)
    {
        return $query->where('client_id', $clientId);
    }
}
