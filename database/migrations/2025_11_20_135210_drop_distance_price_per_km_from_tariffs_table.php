<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('tariffs', function (Blueprint $table) {
            $table->dropColumn('distance_price_per_km');
        });
    }

    public function down()
    {
        Schema::table('tariffs', function (Blueprint $table) {
            $table->decimal('distance_price_per_km', 8, 2)->nullable();
        });
    }
};
