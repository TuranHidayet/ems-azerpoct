<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryType extends Model
{
    protected $fillable = [
        'is_active',
    ];

    public function translations()
    {
        return $this->hasMany(DeliveryTypeTranslation::class);
    }

    public function getNameAttribute()
    {
        // burda misal üçün 'az' dilini qaytarır
        return $this->translations->where('locale', 'az')->first()?->name ?? null;
    }
    public function translate($locale = null)
    {
        $locale = $locale ?? app()->getLocale();

        return $this->translations()
            ->where('locale', $locale)
            ->first()
            ?? $this->translations()->where('locale', 'az')->first();
    }
}
