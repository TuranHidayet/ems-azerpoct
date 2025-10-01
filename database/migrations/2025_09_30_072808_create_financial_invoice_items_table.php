<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('financial_invoice_items', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('financial_invoice_id');
            $table->unsignedBigInteger('order_id')->nullable(); 

            $table->string('service_type')->nullable();
            $table->text('description')->nullable();   

            $table->string('from_name')->nullable();
            $table->string('from_address')->nullable();
            $table->string('from_phone')->nullable();
            $table->string('from_email')->nullable();

            $table->string('to_name')->nullable();
            $table->string('to_address')->nullable();
            $table->string('to_phone')->nullable();
            $table->string('to_email')->nullable();

            $table->string('waybill_number')->nullable(); 
            $table->dateTime('pickup_at')->nullable();
            $table->dateTime('delivered_at')->nullable();

            $table->decimal('amount_without_vat', 12, 2)->default(0);
            $table->decimal('vat_amount', 12, 2)->default(0);
            $table->decimal('amount_with_vat', 12, 2)->default(0);

            $table->timestamps();

            $table->foreign('financial_invoice_id')
                ->references('id')->on('financial_invoices')
                ->cascadeOnDelete();

            $table->index(['financial_invoice_id', 'order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_invoice_items');
    }
};
