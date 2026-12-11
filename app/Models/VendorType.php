<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VendorType extends Model
{
    use HasFactory;

    protected $table = 'vendor_types';
    protected $fillable = ['vendor_type', 'name'];

    public function vendors()
    {
        return $this->hasMany(Vendor::class, 'type_id');
    }

    public function vendorWallets()
    {
        return $this->hasMany(VendorWallet::class, 'type_id');
    }
}

