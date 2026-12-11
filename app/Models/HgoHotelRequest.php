<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HgoHotelRequest extends Model
{
    use HasFactory;

    protected $table = 'hgo_hotel_requests';

    protected $fillable = [
        'user_id',
        'hotel_name',
        'location',
        'tasree_number',
        'level',
        'hotel_category',
        'owner_name',
        'hotel_address',
        'rate_with_tax',
        'rate_without_tax',
        'no_of_hujjaj',
        'check_in_date',
        'check_in_time',
        'check_out_date',
        'check_out_time',
        'no_of_rooms',
        'remarks',
        'attachment',
        'is_seen',
    ];

    public function user()
    {
        return $this->belongsTo(AccountUser::class, 'user_id');
    }
}
