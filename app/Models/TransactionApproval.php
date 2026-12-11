<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransactionApproval extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_id',
        'email',
        'approved',
    ];

    public function transaction()
    {
        return $this->belongsTo(AgentTransaction::class, 'transaction_id');
    }
}
