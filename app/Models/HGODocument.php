<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HGODocument extends Model
{
    use HasFactory;

    protected $table = 'h_g_o_documents';

    protected $fillable = [
        'user_id',
        'hajj_year',
        'hajj_season_id',
        'document_type',
        'file_path',
    ];

    public function user()
    {
        return $this->belongsTo(AccountUser::class, 'user_id');
    }
}
