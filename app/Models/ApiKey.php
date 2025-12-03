<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiKey extends Model
{
    protected $fillable = ['user_id', 'api_key', 'label'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

