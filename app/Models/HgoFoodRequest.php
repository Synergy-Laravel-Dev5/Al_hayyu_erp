<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HgoFoodRequest extends Model
{
    use HasFactory;

    protected $table = 'hgo_food_requests';

    protected $fillable = [
        'user_id',
        'meal_type',
        'meal_date',
        'location',
        'company_name',
        'license_no',
        'rate_with_tax',
        'rate_without_tax',
        'hotel_name',
        'start_date',
        'end_date',
        'no_of_people',
        'remarks',
        'attachment',
        'is_seen',
    ];

    public function user()
    {
        return $this->belongsTo(AccountUser::class, 'user_id');
    }
}
