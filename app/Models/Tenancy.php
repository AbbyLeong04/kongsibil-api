<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenancy extends Model
{
    protected $fillable = ['room_id', 'tenant_id', 'move_in', 'move_out'];

    protected $casts = [
        'move_in' => 'date',
        'move_out' => 'date',
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(Space::class, 'room_id');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tenant_id');
    }

    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class);
    }
}