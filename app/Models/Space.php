<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Space extends Model
{
    protected $fillable = ['name', 'type', 'x', 'y', 'w', 'h', 'price'];

    // 数据库里是 decimal，取出来会变成字串 "5.5"。转成 float，JSON 才是数字 5.5
    protected $casts = [
        'x' => 'float',
        'y' => 'float',
        'w' => 'float',
        'h' => 'float',
        'price' => 'float',
    ];

    public function house(): BelongsTo
    {
        return $this->belongsTo(House::class);
    }

    /** 厕所 / 公共空间：由哪些房间共用 */
    public function sharedBy(): BelongsToMany
    {
        return $this->belongsToMany(Space::class, 'space_shares', 'space_id', 'room_id');
    }

    /** 房间：用到哪些共用空间（明天算账单时用） */
    public function sharedSpaces(): BelongsToMany
    {
        return $this->belongsToMany(Space::class, 'space_shares', 'room_id', 'space_id');
    }

    /** 房间：现在住在这里的租约（还没搬走的） */
    public function currentTenancy(): HasOne
    {
        return $this->hasOne(Tenancy::class, 'room_id')->whereNull('move_out');
    }
}