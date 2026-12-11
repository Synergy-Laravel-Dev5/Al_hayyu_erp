<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Bank extends Model
{
    use HasFactory;

    protected $table = 'banks';

    protected $fillable = [
        'name',
        'account_no',
        'iban_no',
    ];

    public function transactions()
    {
        return $this->hasMany(AgentTransaction::class, 'bank_id');
    }
}
