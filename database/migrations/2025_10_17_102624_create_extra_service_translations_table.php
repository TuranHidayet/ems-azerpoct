<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('extra_service_translations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('extra_service_id');
            $table->string('locale', 5); 
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->foreign('extra_service_id')
                ->references('id')
                ->on('extra_services')
                ->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('extra_service_translations');
    }
};
