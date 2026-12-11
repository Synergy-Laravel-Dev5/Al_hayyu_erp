<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyDirector extends Model
{
    protected $fillable = [
        'company_id',
        'name',
        'cnic',
        'cnic_expiry',
        'cnic_front',
        'cnic_back',
        'shares_percent',
        'photo',
        'detail',
    ];

    protected $casts = [
        'cnic_expiry' => 'date',
    ];

    protected static function booted()
    {
        static::saving(function ($director) {
            if (!empty($director->cnic)) {
                $director->cnic = formatCnic($director->cnic);
            }
        });
    }

    public function getCnicAttribute($value)
    {
        return formatCnic($value);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}
