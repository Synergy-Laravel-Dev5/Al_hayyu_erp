<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExpenseTransaction extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'expense_id',
        'hajj_umrah',        
        'year',              
        'amount',
        'payment_type',
        'reference_no',
        'proof',
        'date',
        'description',
        'currency',
        'exchange_rate',
    ];

    public function expense()
    {
        return $this->belongsTo(Expense::class);
    }

    public function agent()
    {
        return $this->belongsTo(AccountUser::class, 'agent_id');
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function bank()
    {
        return $this->belongsTo(Bank::class, 'bank_id');
    }

    public function hajjSeason()
    {
        return $this->belongsTo(HajjSeason::class, 'hajj_season_id');
    }
}
