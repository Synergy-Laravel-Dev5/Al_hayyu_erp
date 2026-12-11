<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VendorWallet extends Model
{
    use HasFactory;

    protected $table = 'vendor_wallets';

    protected $fillable = [
        'agent_id',
        'type_id',
        'vendor_id',
        'to_account_id',
        'amount',
        'currency',
        'roe',
        'transaction_date',
        'reason',
        'reference_no',
        'pop',
        'hajj_season_id',
    ];

    public function hajjSeason()
    {
        return $this->belongsTo(HajjSeason::class, 'hajj_season_id');
    }

    public function vendorType()
    {
        return $this->belongsTo(VendorType::class, 'type_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(AccountUser::class, 'agent_id', 'id');
    }

    public function agent()
    {
        return $this->belongsTo(AccountUser::class, 'agent_id', 'id');
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class, 'vendor_id', 'id');
    }

    public function vendors()
    {
        return $this->belongsTo(Vendor::class, 'vendor_id', 'id');
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'to_account_id', 'id');
    }
}
