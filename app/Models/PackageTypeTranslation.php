<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PackageTypeTranslation extends Model
{
    protected $fillable = [
        'package_type_id',
        'locale',
        'name',
        'description',
    ];

    public function packageType()
    {
        return $this->belongsTo(PackageType::class);
    }
}
