<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FrontendLink extends Model
{
    use HasFactory;

    protected $fillable = [
        'permission_id',
        'link',
        'platform',
        'description',
    ];

    public function permission()
    {
        return $this->belongsTo(Permission::class);
    }
}
