<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // public function up(): void
    // {
    //     Schema::table('orders', function (Blueprint $table) {
    //         // Əvvəlki enum status sütununu silirik
    //         $table->dropColumn('status');

    //         // Yeni status_id sütunu
    //         $table->foreignId('status_id')->default(1)->constrained('order_statuses');
    //     });

    //     // Mövcud sifarişlərin statusunu order_statuses ilə uyğunlaşdırmaq (opsiyonel)
    //     $statusMap = DB::table('order_statuses')->pluck('id', 'key')->toArray();

    //     foreach ($statusMap as $key => $id) {
    //         DB::table('orders')
    //             ->where('status', $key)
    //             ->update(['status_id' => $id]);
    //     }
    // }

    // public function down(): void
    // {
    //     Schema::table('orders', function (Blueprint $table) {
    //         $table->enum('status', [
    //             'new',
    //             'pending',
    //             'assigned',
    //             'on_the_way_to_pickup',
    //             'picked_up',
    //             'on_the_way_to_delivery',
    //             'delivered',
    //             'failed_delivery',
    //             'at_sorting_center',  
    //             'returned_to_sender',    
    //             'cancelled',
    //             'completed',
    //         ])->default('new');

    //         $table->dropForeign(['status_id']);
    //         $table->dropColumn('status_id');
    //     });
    // }
};
