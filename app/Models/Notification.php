<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $table = 'notifications';

    protected $fillable = [
        'title',
        'text',
        'type',
        'send_status',
        'arrive_status',
        'is_deleted',
        'start_at'
    ];

    protected $casts = [
        'type'          => 'integer',
        'send_status'   => 'integer',
        'arrive_status' => 'integer',
        'is_deleted'    => 'boolean',
        'start_at'      => 'datetime',
    ];

    public function users()
    {
        return $this->belongsToMany(
            User::class,
            'notification_user'
        )
            ->withPivot(['status', 'arrive_status'])
            ->withTimestamps();
    }
}
