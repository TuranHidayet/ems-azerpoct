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
        Schema::create('order_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique(); // dashboard, mobile_app, api, excel
            $table->timestamps();
        });

        // orders cədvəlinə yeni sütun
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('source_id')->nullable()->after('id');

            $table->foreign('source_id')
                ->references('id')
                ->on('order_sources')
                ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['source_id']);
            $table->dropColumn('source_id');
        });

        Schema::dropIfExists('order_sources');
    }
};
