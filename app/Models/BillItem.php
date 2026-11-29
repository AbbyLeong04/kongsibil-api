<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BillItem extends Model
{
    protected $fillable = ['category', 'label', 'amount'];

    protected $casts = ['amount' => 'float'];
}