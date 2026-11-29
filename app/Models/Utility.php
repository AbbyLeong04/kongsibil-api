<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Utility extends Model
{
    protected $fillable = ['house_id', 'month', 'tnb', 'water', 'wifi'];

    protected $casts = [
        'tnb' => 'float',
        'water' => 'float',
        'wifi' => 'float',
    ];
}