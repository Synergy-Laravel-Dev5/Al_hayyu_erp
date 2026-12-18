<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AgentTransaction extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'agent_transactions';

    protected $fillable = [
        'user_id',
        'account_id',
        'bank_id',
        'transaction_id',
        'vendor_id',
        'from_account',
        'amount',
        'currency',
        'tax',
        'remittance_tax',
        'third_party',
        'opap_tax',
        'percentage',
        'roe',
        'transaction_type',
        'transaction_date',
        'reason',
        'remarks',
        'pop',
        'is_refunded',
        'image',
        'statements',
        'reference_no',
        'munazzam_id',
        'munazzam_usd',
        'munazzam_roe',
        'is_journal',
        'expense_id',
        'cheque_number',
        'client_id',
        'hajj_season_id',
    ];

    protected $appends = ['proof_url'];

    protected $casts = [
        'amount' => 'float',
        'roe' => 'float',
    ];

    public function getProofUrlAttribute(): ?string
    {
        if (empty($this->image)) {
            return null;
        }

        $img = trim($this->image);

        if (filter_var($img, FILTER_VALIDATE_URL)) {
            return $img;
        }

        if (str_starts_with($img, 'bookings/') || str_starts_with($img, 'storage/')) {
            $clean = str_replace('storage/', '', $img);
            return asset('storage/' . $clean);
        }

        // Auto-heal / fallback from base_path('assets/agent_transactions') if saved there previously
        $baseFile = base_path('assets/agent_transactions/' . $img);
        $publicFile = public_path('assets/agent_transactions/' . $img);

        if (file_exists($baseFile) && !file_exists($publicFile)) {
            $targetDir = public_path('assets/agent_transactions');
            if (!file_exists($targetDir)) {
                @mkdir($targetDir, 0777, true);
            }
            @copy($baseFile, $publicFile);
        }

        if (file_exists($publicFile)) {
            return asset('assets/agent_transactions/' . $img);
        }

        if (file_exists(public_path('assets/images/transaction_proofs/' . $img))) {
            return asset('assets/images/transaction_proofs/' . $img);
        }

        if (file_exists(public_path('storage/' . $img))) {
            return asset('storage/' . $img);
        }

        if (file_exists(storage_path('app/public/' . $img))) {
            return asset('storage/' . $img);
        }

        return asset('assets/agent_transactions/' . $img);
    }

    public function getStatementUrlAttribute(): ?string
    {
        if (empty($this->statements)) {
            return null;
        }

        $stmt = trim($this->statements);

        if (filter_var($stmt, FILTER_VALIDATE_URL)) {
            return $stmt;
        }

        $baseFile = base_path('assets/agent_transactions/' . $stmt);
        $publicFile = public_path('assets/agent_transactions/' . $stmt);

        if (file_exists($baseFile) && !file_exists($publicFile)) {
            $targetDir = public_path('assets/agent_transactions');
            if (!file_exists($targetDir)) {
                @mkdir($targetDir, 0777, true);
            }
            @copy($baseFile, $publicFile);
        }

        return asset('assets/agent_transactions/' . $stmt);
    }

    public function bank()
    {
        return $this->belongsTo(Bank::class, 'bank_id');
    }

    public function agent()
    {
        return $this->belongsTo(AccountUser::class, 'user_id');
    }

    public function hajjSeason()
    {
        return $this->belongsTo(HajjSeason::class, 'hajj_season_id');
    }

    public function user()
    {
        return $this->belongsTo(AccountUser::class, 'user_id');
    }

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function from_account()
    {
        return $this->belongsTo(Account::class, 'from_account');
    }

    public function relatedTransactions()
    {
        return $this->hasMany(AgentTransaction::class, 'transaction_id');
    }

    public function expense()
    {
        return $this->hasOne(ExpenseTransaction::class, 'id', 'expense_id');
    }

    public function parent()
    {
        return $this->hasOne(AgentTransaction::class, 'id', 'transaction_id');
    }

    public function client()
    {
        return $this->belongsTo(AccountClient::class, 'client_id');
    }
}
