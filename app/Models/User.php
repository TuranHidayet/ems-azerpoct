<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Builder;
use App\Models\PermissionLink;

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
        'voen',
        'contract_number',
        'contract_date',
        'device_token',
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

    public function passwordLogs()
    {
        return $this->hasMany(UserPasswordLog::class);
    }

    public function getLatestPasswordAttribute()
    {
        return $this->passwordLogs()->latest()->value('password');
    }

    public function links()
    {
        if (!$this->role) {
            return collect();
        }

        $permissionIds = $this->role->permissions()->pluck('permissions.id');

        return PermissionLink::whereIn('permission_id', $permissionIds)
            ->whereNotNull('url')
            ->whereNotNull('front_link')
            ->get();
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($user) {

            // Əgər courier deyilsə, type yoxla
            $courierRoleId = Role::where('name', 'courier')->value('id');

            if ($user->role_id !== $courierRoleId && !$user->type) {
                throw new \Exception('User type must be defined before creating user');
            }

            // user_code yalnız corporate və individual üçün
            if (in_array($user->type, ['corporate', 'individual'])) {
                $prefix = $user->type === 'corporate' ? 'CORP' : 'IND';

                $lastCode = User::where('user_code', 'like', $prefix . '-%')
                    ->orderBy('id', 'desc')
                    ->value('user_code');

                $nextNumber = $lastCode
                    ? ((int)substr($lastCode, strlen($prefix) + 1) + 1)
                    : 1;

                $user->user_code = $prefix . '-' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
            }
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

    public function scopeDispatchers($query)
    {
        return $query->whereHas('role', function ($q) {
            $q->where('name', 'dispatcher');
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

    public function courierDetail()
    {
        return $this->hasOne(CourierDetail::class);
    }

    public function bankAccounts()
    {
        return $this->hasMany(UserBankAccount::class);
    }

    public function apiKeys()
    {
        return $this->hasMany(ApiKey::class);
    }

    public function bankAccount()
    {
        return $this->hasOne(UserBankAccount::class, 'user_id');
    }

    public function devices()
    {
        return $this->hasMany(UserDevice::class);
    }

    public function notifications()
    {
        return $this->belongsToMany(
            Notification::class,
            'notification_user'
        )->withPivot(['status', 'arrive_status'])
            ->withTimestamps();
    }
}


