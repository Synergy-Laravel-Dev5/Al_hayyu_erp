<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AccountClientPayment extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'account_client_payments';

    protected $fillable = [
        'account_id',
        'client_id',
        'application_no',
        'receipt_no',
        'package_amount',
        'deposit_amount',
        'balance',
        'balance_percentage',
        'deposit_date',
        'cnic',
        'hgomis_app_no',
        'passport_no',
        'payment_method',
        'payment_plan',
        'mora_percentage',
        'mora_guarantee',
    ];

    protected $casts = [
        'deposit_date' => 'date',
        'package_amount' => 'decimal:2',
        'deposit_amount' => 'decimal:2',
        'balance' => 'decimal:2',
        'balance_percentage' => 'decimal:2',
        'mora_percentage' => 'decimal:2',
        'mora_guarantee' => 'decimal:2',
    ];

    protected static function booted()
    {
        static::saving(function ($payment) {
            if (!empty($payment->cnic)) {
                $payment->cnic = formatCnic($payment->cnic);
            }
        });
    }

    public function getCnicAttribute($value)
    {
        return formatCnic($value);
    }

    public function client()
    {
        return $this->belongsTo(AccountClient::class, 'client_id');
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }
}
