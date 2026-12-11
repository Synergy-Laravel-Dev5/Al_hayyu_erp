<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Account extends Model
{
    use HasFactory;

    protected $table = 'accounts';

    protected $fillable = [
        'name',
        'balance',
        'account_no',
        'iban_no'
    ];

    public function vendorWallets()
    {
        return $this->hasMany(VendorWallet::class, 'to_account_id');
    }

    public function agentTransactions()
    {
        return $this->hasMany(AgentTransaction::class, 'account_id');
    }
}
