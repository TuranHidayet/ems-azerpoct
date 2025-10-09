<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::table('delivery_types', function (Blueprint $table) {
            $table->dropColumn('key');
        });

        Schema::table('package_types', function (Blueprint $table) {
            $table->dropColumn('key');
        });

        Schema::table('payment_methods', function (Blueprint $table) {
            $table->dropColumn('key');
        });
    }

    public function down(): void
    {
        Schema::table('delivery_types', function (Blueprint $table) {
            $table->string('key')->unique()->after('name');
        });

        Schema::table('package_types', function (Blueprint $table) {
            $table->string('key')->unique()->after('name');
        });

        Schema::table('payment_methods', function (Blueprint $table) {
            $table->string('key')->unique()->after('name');
        });
    }
};
