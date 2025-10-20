<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExtraServiceTranslation extends Model
{
    protected $fillable = [
        'extra_service_id',
        'locale',
        'name',
        'description',
    ];

    public function extraService()
    {
        return $this->belongsTo(ExtraService::class);
    }
}
