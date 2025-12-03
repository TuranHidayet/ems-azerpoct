<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('courier_details', function (Blueprint $table) {
            $table->string('password_plain')->nullable()->after('plate_number');
        });
    }

    public function down()
    {
        Schema::table('courier_details', function (Blueprint $table) {
            $table->dropColumn('password_plain');
        });
    }
};
