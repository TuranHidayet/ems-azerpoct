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
            // Sender üçün
            $table->string('sender_building')->nullable()->after('sender_address');
            $table->string('sender_floor')->nullable()->after('sender_building');
            $table->string('sender_apartment')->nullable()->after('sender_floor');

            // Receiver üçün
            $table->string('receiver_building')->nullable()->after('receiver_address');
            $table->string('receiver_floor')->nullable()->after('receiver_building');
            $table->string('receiver_apartment')->nullable()->after('receiver_floor');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            //
        });
    }
};
