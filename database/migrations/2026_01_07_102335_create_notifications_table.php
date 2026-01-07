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
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();

            $table->string('title');
            $table->mediumText('text');

            $table->tinyInteger('type')->default(1);
            $table->tinyInteger('send_status')->default(0);
            $table->tinyInteger('arrive_status')->default(0);
            $table->tinyInteger('is_deleted')->default(0);

            $table->dateTime('start_at')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
