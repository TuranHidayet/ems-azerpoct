<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class CourierProfile extends Model
{
    protected $fillable = ['user_id', 'vehicle_type', 'region']; 

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    protected static function booted()
    {
        static::created(function ($profile) {
            Log::info('Yeni Courier profili yaradıldı', [
                'user_id' => $profile->user_id
            ]);
        });
    }
}
