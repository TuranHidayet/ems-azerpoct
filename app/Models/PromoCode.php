<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class PromoCode extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'discount_amount',
        'usage_limit',
        'expires_at',
        'applies_to',
        'is_active'
    ];

    protected $dates = ['expires_at'];

    public function isValid()
    {
        if(!$this->is_active) return false;

        if($this->expires_at && $this->expires_at->lt(Carbon::now())) return false;

        if($this->usage_limit !== null && $this->usage_limit <= 0) return false;

        return true;
    }
}
