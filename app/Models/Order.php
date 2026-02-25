<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\OrderStatusLog;
use App\Models\OrderStatus;
use Illuminate\Database\Eloquent\Builder;

class Order extends Model
{
    const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'user_id',
        'source_id',

        // sender
        'company_name',
        'sender_name',
        'sender_phone',
        'sender_address',
        'sender_email',
        'sender_building',
        'sender_floor',
        'sender_apartment',

        // receiver
        'receiver_name',
        'receiver_phone',
        'receiver_address',
        'receiver_email',
        'receiver_building',
        'receiver_floor',
        'receiver_apartment',

        'sender_lat',
        'sender_lng',
        'receiver_lat',
        'receiver_lng',

        // shipment
        'delivery_type_id',
        'package_type_id',
        'weight',
        'dimensions',

        // payment
        'payment_method_id',
        'price',

        // extras
        'instructions',
        'extra_services',
        'status_id',

        'created_by',

        'picked_up_date',
        'picked_up_time',

        'delivery_date',
        'delivery_time',
        'received_by',
        'receiver_signature',
        'delivery_note',
        'courier_id',
        'promo_code',
        'invoice_number',
        'invoice_image',
        'sms_notification',
        'is_deleted',
        'distance_km',
        'status_id',
        'cancelled_at',
        'cancelled_by',
        'cancel_reason',
    ];


    protected $casts = [
        'extra_services' => 'array',
        'price' => 'decimal:2',
    ];

    public function scopeVisibleFor($query, $user)
    {
        if (!$user || !$user->role) {
            return $query;
        }

        return match ($user->role->name) {
            'user' => $query->where('user_id', $user->id),

            'corporate' => $query->where(function($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhere('created_by', $user->id);
            }),

            'courier' => $query->where('courier_id', $user->id),

            'admin', 'dispatcher' => $query,

            default => $query,
        };
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function statusLogs()
    {
        return $this->hasMany(OrderStatusLog::class);
    }

    public function status()
    {
        return $this->belongsTo(OrderStatus::class, 'status_id');
    }

    public function deliveryType()
    {
        return $this->belongsTo(DeliveryType::class);
    }

    public function packageType()
    {
        return $this->belongsTo(PackageType::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'order_id');
    }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function extraServices()
    {
        return $this->belongsToMany(ExtraService::class, 'order_extra_service');
    }

    public function source()
    {
        return $this->belongsTo(OrderSource::class, 'source_id');
    }

    public function courier()
    {
        return $this->belongsTo(User::class, 'courier_id');
    }

    public function invoice()
    {
        return $this->hasOne(Invoice::class, 'order_id');
    }

    public function paymentStatus()
    {
        return $this->belongsTo(PaymentStatus::class, 'payment_status_id');
    }


    protected static function booted()
    {
        static::addGlobalScope('not_deleted', function (Builder $builder) {
            $builder->where('is_deleted', 0);
        });
    }


    public function getTotalAmountAttribute()
    {
        $extraTotal = $this->extraServices->sum('price');
        return $this->price + $extraTotal;
    }

    public function getDisplayNameAttribute()
    {
        return $this->company_name ?? $this->sender_name;
    }

    public function rating()
    {
        return $this->hasOne(Rating::class, 'order_id');
    }
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function promocode()
    {
        return $this->belongsTo(Promocode::class);
    }
}
