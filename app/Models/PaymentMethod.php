<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentMethod extends Model
{
    protected $fillable = ['key', 'is_deleted'];


    protected $casts = [
        'is_deleted' => 'boolean',
    ];
    public function translations()
    {
        return $this->hasMany(PaymentMethodTranslation::class);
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
        return $this->hasMany(Order::class);
    }
}
