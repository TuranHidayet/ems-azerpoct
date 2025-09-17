<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class CustomerProfile extends Model
{
    protected $fillable = ['user_id', 'address', 'phone'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    protected static function booted()
    {
        static::created(function ($profile) {
            Log::info('Yeni Customer profili yaradıldı', [
                'user_id' => $profile->user_id
            ]);
        });
    }
}
