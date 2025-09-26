<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLogsTable extends Migration
{
    public function up()
    {
        Schema::create('logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('uuid')->unique();
            $table->string('type')->index();
            $table->string('level')->nullable()->index();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('username')->nullable();
            $table->string('action')->index();
            $table->string('model')->nullable()->index();
            $table->string('model_id')->nullable()->index();
            $table->string('ip')->nullable();
            $table->string('user_agent')->nullable();
            $table->string('route')->nullable();
            $table->string('url')->nullable();
            $table->json('payload')->nullable();
            $table->json('changes')->nullable();
            $table->string('tags')->nullable();
            $table->timestamps();
        });

        Schema::table('logs', function (Blueprint $table) {
            $table->index(['user_id', 'action', 'created_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('logs');
    }
}
