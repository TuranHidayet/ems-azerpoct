<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentStatus extends Model
{
    protected $fillable = ['key'];

    public function translations()
    {
        return $this->hasMany(PaymentStatusTranslation::class);
    }

    public function translate($locale = null)
    {
        $locale = $locale ?? app()->getLocale();

        return $this->translations()
            ->where('locale', $locale)
            ->first()
            ?? $this->translations()->where('locale', 'az')->first();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
