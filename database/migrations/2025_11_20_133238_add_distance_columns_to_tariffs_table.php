<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('tariffs', function (Blueprint $table) {
            $table->decimal('distance_min', 8, 2)->nullable();
            $table->decimal('distance_max', 8, 2)->nullable();
        });
    }

    public function down()
    {
        Schema::table('tariffs', function (Blueprint $table) {
            $table->dropColumn(['distance_min', 'distance_max']);
        });
    }
};
