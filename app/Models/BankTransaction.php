<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BankTransaction extends Model
{
    use HasFactory;

    protected $table = 'bank_transactions';

    protected $fillable = [
        'user_id',
        'account_id',
        'amount',
        'currency',
        'transaction_type',
        'transaction_date',
        'reason',
    ];

    public function agent()
    {
        return $this->belongsTo(AccountUser::class, 'user_id');
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }
}
