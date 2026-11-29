<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invite extends Model
{
    protected $fillable = ['house_id', 'room_id', 'code', 'move_in', 'expires_at', 'used_at'];

    protected $casts = [
        'move_in' => 'date',
        'expires_at' => 'datetime',
        'used_at' => 'datetime',
    ];

    public function house(): BelongsTo
    {
        return $this->belongsTo(House::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Space::class, 'room_id');
    }
}