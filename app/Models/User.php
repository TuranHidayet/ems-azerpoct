<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Builder;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'address',
        'building',
        'floor',
        'apartment',
        'password',
        'role_id',
        'is_deleted',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'phone_verified_at' => 'datetime',
    ];

    public function orders()
    {
        return $this->hasMany(Order::class, 'user_id');
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'permission_role');
    }

    public function hasPermission($permissionName)
    {
        // Əgər user-in rolu varsa, permissions-ları yüklə, yoxsa boş kolleksiya
        $permissions = $this->role ? $this->role->permissions : collect();

        foreach ($permissions as $permission) {
            if ($permission->name === $permissionName) {
                return true;
            }
        }

        return false;
    }

    public function hasRole($role)
    {
        return $this->roles->pluck('name')->contains($role);
    }

    public function otps()
    {
        return $this->hasMany(UserOtp::class);
    }

    public function profile()
    {
        return $this->hasOne(Profile::class);
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($user) {
            $lastUser = self::whereNotNull('user_code')->orderBy('id', 'desc')->first();
            $lastCode = $lastUser?->user_code;
            $nextNumber = $lastCode && preg_match('/U(\d+)/', $lastCode, $matches) ? (int)$matches[1] + 1 : 1;
            $user->user_code = 'U' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
        });

        static::addGlobalScope('not_deleted', function (Builder $builder) {
            $builder->where('is_deleted', 0);
        });
    }

    public function invoices()
    {
        return $this->hasManyThrough(
            Invoice::class,   // son hədəf model
            Order::class,     // ara model
            'user_id',        // orders cədvəlində user_id sütunu
            'order_id',       // invoices cədvəlində order_id sütunu
            'id',             // users cədvəlində id sütunu
            'id'              // orders cədvəlində id sütunu
        );
    }
}
