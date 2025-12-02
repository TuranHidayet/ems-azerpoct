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
        Schema::create('user_bank_accounts', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('user_id');
            $table->string('currency', 10);
            $table->string('bank_name')->nullable();
            $table->string('branch_code')->nullable();
            $table->string('bank_voen')->nullable();
            $table->string('swift_code')->nullable();
            $table->string('correspondent_account')->nullable();
            $table->string('beneficiary_name')->nullable();
            $table->string('beneficiary_account')->nullable();
            $table->string('beneficiary_voen')->nullable();

            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_bank_accounts');
    }
};
