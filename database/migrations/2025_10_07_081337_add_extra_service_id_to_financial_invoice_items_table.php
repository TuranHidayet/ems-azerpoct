<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('financial_invoice_items', function (Blueprint $table) {
            $table->foreignId('extra_service_id')
                ->nullable()
                ->after('order_id')
                ->constrained('extra_services')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('financial_invoice_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('extra_service_id');
        });
    }
};
