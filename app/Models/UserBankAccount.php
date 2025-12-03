<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserBankAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'currency',
        'bank_name',
        'bank_name',
        'bank_email',
        'bank_phone',
        'bank_address',
        'branch_code',
        'bank_voen',
        'swift_code',
        'correspondent_account',
        'beneficiary_name',
        'beneficiary_account',
        'beneficiary_voen',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
