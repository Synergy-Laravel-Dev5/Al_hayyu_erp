<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HgoTransportRequest extends Model
{
    use HasFactory;

    protected $table = 'hgo_transport_requests';

    protected $fillable = [
        'user_id',
        'transport_type',
        'location',
        'company_name',
        'license_no',
        'owner_name',
        'rate_with_tax',
        'rate_without_tax',
        'route',
        'travel_date',
        'pickup_time',
        'pickup_location',
        'dropoff_location',
        'no_of_passengers',
        'shirka_phone',
        'remarks',
        'attachment',
        'is_seen',
    ];

    public function user()
    {
        return $this->belongsTo(AccountUser::class, 'user_id');
    }
}
