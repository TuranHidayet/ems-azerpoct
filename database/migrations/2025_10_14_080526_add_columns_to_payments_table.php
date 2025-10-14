<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('merchant_order_id')->nullable()->after('order_id');
            $table->string('currency', 10)->default('AZN')->after('amount');
            $table->json('meta')->nullable()->after('transaction_id');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('merchant_order_id');
            $table->dropColumn('currency');
            $table->dropColumn('meta');
        });
    }
};
