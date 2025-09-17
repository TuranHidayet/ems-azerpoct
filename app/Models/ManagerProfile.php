<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class ManagerProfile extends Model
{
    protected $fillable = ['user_id', 'department'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    protected static function booted()
    {
        static::created(function ($profile) {
            Log::info('Yeni Manager profili yaradıldı', [
                'user_id' => $profile->user_id
            ]);
        });
    }
}
