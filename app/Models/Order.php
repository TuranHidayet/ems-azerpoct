<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Enums\OrderStatus;
use App\Models\OrderStatusLog;
use App\Casts\OrderStatusCast;

class Order extends Model
{
    protected $fillable = [
        'source',
        'customer_type',

        // sender
        'sender_name',
        'sender_phone',
        'sender_address',
        'sender_email',

        // receiver
        'receiver_name',
        'receiver_phone',
        'receiver_address',
        'receiver_email',

        // shipment
        'delivery_type',
        'package_type',
        'weight',
        'dimensions',

        // payment
        'payment_method',
        'is_paid',
        'price',

        // extras
        'instructions',
        'extra_services',

        // status
        'status',
    ];

    /**
     * @var OrderStatus|null
     */
    public $status;

    protected $casts = [
        'extra_services' => 'array',
        'is_paid' => 'boolean',
        'price' => 'decimal:2',
        'status' => OrderStatus::class,
    ];

    public function setStatus(OrderStatus $status): void
    {
        $oldStatus = $this->status;
        $this->status = $status;
        $this->save();

        OrderStatusLog::create([
            'order_id' => $this->id,
            'changed_by' => auth()->id(),
            'old_status' => $oldStatus->value ?? null,
            'new_status' => $status->value,
        ]);
    }
}
