<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('delivery_type_translations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('delivery_type_id');
            $table->string('locale', 5); 
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->foreign('delivery_type_id')
                ->references('id')
                ->on('delivery_types')
                ->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('delivery_type_translations');
    }
};
