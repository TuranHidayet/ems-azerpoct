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
        Schema::table('orders', function (Blueprint $table) {
             $table->enum('status', [
                'new',
                'pending',
                'assigned',
                'on_the_way_to_pickup',
                'picked_up',
                'on_the_way_to_delivery',
                'delivered',
                'failed_delivery',
                'at_sorting_center',  
                'returned_to_sender',    
                'cancelled',
                'completed',             
            ])->default('new')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->enum('status', [
                'new',
                'pending',
                'assigned',
                'on_the_way_to_pickup',
                'picked_up',
                'on_the_way_to_delivery',
                'delivered',
                'failed_delivery',
                'sorting_center',
                'returned',
                'cancelled'
            ])->default('new')->change();
        });
    }
};
