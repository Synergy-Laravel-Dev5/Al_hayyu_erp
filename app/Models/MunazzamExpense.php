<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MunazzamExpense extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'munazzam_expenses';

    protected $fillable = [
        'user_id',
        'account_id',
        'hajj_season_id',
        'currency',
        'amount',
        'roe',
        'reference_no',
        'transaction_date',
        'expense_type',
        'reason',
        'image',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'amount' => 'decimal:2',
        'roe' => 'decimal:4',
    ];

    public function user()
    {
        return $this->belongsTo(AccountUser::class, 'user_id');
    }

    public function bank()
    {
        return $this->belongsTo(Bank::class, 'account_id');
    }

       public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function hajjSeason()
    {
        return $this->belongsTo(HajjSeason::class, 'hajj_season_id');
    }
}
