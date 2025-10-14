<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentStatus extends Model
{
    protected $fillable = ['name', 'key'];

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
