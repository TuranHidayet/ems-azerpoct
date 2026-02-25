<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'promo_code')) {
                $table->dropColumn('promo_code');
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('promocode_id')
                ->nullable()
                ->after('id')
                ->constrained('promocodes')
                ->nullOnDelete();

            $table->decimal('discount_amount', 10, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('promo_code')->nullable();

            $table->dropForeign(['promocode_id']);
            $table->dropColumn('promocode_id');
            $table->dropColumn('discount_amount');
        });
    }
};
