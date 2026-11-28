<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

        /** 房主拥有的房屋 */
    public function houses(): HasMany
    {
        return $this->hasMany(House::class, 'owner_id');
    }

    /** 住户现在的租约 */
    public function currentTenancy(): HasOne
    {
        return $this->hasOne(Tenancy::class, 'tenant_id')->whereNull('move_out');
    }

    /** 房主：自己的房屋；住户：现在住的房屋；都没有就是 null */
    public function currentHouseId(): ?int
    {
        if ($this->role === 'owner') {
            return $this->houses()->value('id');
        }

        return $this->currentTenancy?->room?->house_id;
    }

    public function owns(House $house): bool
    {
        return (int) $house->owner_id === (int) $this->id;
    }
}
