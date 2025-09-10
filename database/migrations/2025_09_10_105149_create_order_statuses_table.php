<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    // public function up(): void
    // {
    //     if (!Schema::hasTable('order_statuses')) {
    //     Schema::create('order_statuses', function (Blueprint $table) {
    //         $table->id();
    //         $table->string('key')->unique();
    //         $table->string('title');
    //         $table->timestamps();
    //     });
    // }

    //     Schema::table('orders', function (Blueprint $table) {
    //         $table->foreignId('status_id')->after('id')->constrained('order_statuses');
    //     });
    // }

    // /**
    //  * Reverse the migrations.
    //  */
    // public function down(): void
    // {
    //     Schema::table('orders', function (Blueprint $table) {
    //         $table->dropConstrainedForeignId('status_id');
    //     });
    //     Schema::dropIfExists('order_statuses');
    // }
};
