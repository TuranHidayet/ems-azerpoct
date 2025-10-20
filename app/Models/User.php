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
        'type',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'phone_verified_at' => 'datetime',
        'is_deleted' => 'boolean',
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
            // Type boşdursa default "individual" olsun
            if (!$user->type) {
                $user->type = 'individual';
            }

            // Prefix
            $prefix = $user->type === 'corporate' ? 'CORP' : 'IND';

            // Eyni prefix-lə mövcud user_code-ları tapıb ən böyüyünü çıxarırıq
            $lastCode = User::where('user_code', 'like', $prefix . '-%')
                ->orderBy('id', 'desc')
                ->value('user_code');

            if ($lastCode) {
                // Məsələn: IND-0000012 → 12-ni çıxarırıq
                $number = (int)substr($lastCode, strlen($prefix) + 1);
                $nextNumber = $number + 1;
            } else {
                $nextNumber = 1;
            }

            $user->user_code = $prefix . '-' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
        });
    }


    public function invoices()
    {
        return $this->hasManyThrough(
            Invoice::class,
            Order::class,
            'user_id',
            'order_id',
            'id',
            'id'
        );
    }
    public function scopeAdmins($query)
    {
        return $query->whereHas('role', function ($q) {
            $q->where('name', 'admin');
        });
    }

    public function scopeCouriers($query)
    {
        return $query->whereHas('role', function ($q) {
            $q->where('name', 'courier');
        });
    }

    public function scopeIndividuals(Builder $query)
    {
        return $query->where('type', 'individual');
    }

    public function scopeCorporates(Builder $query)
    {
        return $query->where('type', 'corporate');
    }
}
