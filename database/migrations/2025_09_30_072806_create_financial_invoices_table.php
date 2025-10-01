<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('financial_invoices', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('client_id'); 
            $table->string('client_name'); 

            $table->string('invoice_number')->unique(); 

            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();

            $table->date('due_date')->nullable();
            $table->string('status')->default('unpaid');
            $table->string('payment_method')->nullable(); 
            $table->string('currency')->default('AZN');

            $table->decimal('total_without_vat', 12, 2)->default(0);
            $table->decimal('total_vat', 12, 2)->default(0);
            $table->decimal('total_with_vat', 12, 2)->default(0);

            $table->unsignedBigInteger('created_by')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['client_id', 'status']);
            $table->index(['period_start', 'period_end']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_invoices');
    }
};
