<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $fillable = [
        'title',
        'text',
        'type',
        'send_status',
        'arrive_status',
        'is_deleted',
        'start_at'
    ];

    public function users()
    {
        return $this->belongsToMany(
            User::class,
            'notification_user'
        )->withPivot(['status', 'arrive_status'])
            ->withTimestamps();
    }
}
