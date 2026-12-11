<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Vendor extends Model
{
    use HasFactory;

    protected $table = 'vendors';
    protected $fillable = ['name', 'type_id'];

    public function type()
    {
        return $this->belongsTo(VendorType::class, 'type_id', 'id');
    }

    public function vendorWallets()
    {
        return $this->hasMany(VendorWallet::class, 'vendor_id');
    }
}
