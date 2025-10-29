<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('permission_links', function (Blueprint $table) {
            $table->string('front_link')->nullable()->after('url')->comment('Frontend üçün uyğun link (məs. /admin/orders)');
        });
    }

    public function down(): void
    {
        Schema::table('permission_links', function (Blueprint $table) {
            $table->dropColumn('front_link');
        });
    }
};
