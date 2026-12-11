<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MunazzamExpenseHead extends Model
{
    use HasFactory;

    protected $table = 'munazzam_expense_heads';
    protected $fillable = ['name'];
}
