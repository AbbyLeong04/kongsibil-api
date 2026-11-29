<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bill extends Model
{
    protected $fillable = ['house_id', 'tenancy_id', 'month', 'due_date', 'total', 'status', 'paid_at'];

    protected $casts = [
        'due_date' => 'date',
        'total' => 'float',
        'paid_at' => 'datetime',
    ];

    public function house(): BelongsTo
    {
        return $this->belongsTo(House::class);
    }

    public function tenancy(): BelongsTo
    {
        return $this->belongsTo(Tenancy::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(BillItem::class);
    }
}