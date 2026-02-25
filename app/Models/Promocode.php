<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Promocode extends Model
{
    protected $fillable = [
        'code',
        'type',
        'value',
        'minimum_order',
        'usage_limit',
        'used_count',
        'active'
    ];

    public function isValid(): bool
    {
        if (!$this->active) return false;
        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) return false;
        return true;
    }

    public function calculateDiscount(float $total): float
    {
        if ($this->type === 'percentage') {
            return $total * ($this->value / 100);
        }

        return min($this->value, $total);
    }
}

