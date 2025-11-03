<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExtraService extends Model
{
    protected $fillable = [
        'key',
        'price',
    ];

    public function translations()
    {
        return $this->hasMany(ExtraServiceTranslation::class);
    }

    public function getNameAttribute()
    {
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

    public function orders()
    {
        return $this->belongsToMany(Order::class, 'order_extra_service');
    }
}
