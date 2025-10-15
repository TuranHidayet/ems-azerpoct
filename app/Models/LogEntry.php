<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class LogEntry extends Model
{
    protected $table = 'logs';
    protected $fillable = [
        'uuid',
        'type',
        'level',
        'user_id',
        'username',
        'action',
        'model',
        'model_id',
        'description',
        'ip',
        'user_agent',
        'route',
        'url',
        'payload',
        'changes',
        'tags'
    ];

    protected $casts = [
        'payload' => 'array',
        'changes' => 'array',
    ];

    protected static function booted()
    {
        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
