<?php

namespace App\Events;

use App\Models\PackageType;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PackageTypeUpdated
{
    use Dispatchable, SerializesModels;

    public $packageType;

    public function __construct(PackageType $packageType)
    {
        $this->packageType = $packageType;
    }
}
