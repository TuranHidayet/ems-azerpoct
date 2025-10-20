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
        Schema::create('payment_status_translations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('payment_status_id');
            $table->string('locale', 5); // az, en, ru
            $table->string('name');
            $table->timestamps();

            $table->foreign('payment_status_id')
                ->references('id')
                ->on('payment_statuses')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_status_translations');
    }
};
