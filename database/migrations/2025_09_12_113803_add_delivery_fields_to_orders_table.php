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
         Schema::table('orders', function (Blueprint $table) {
            $table->string('qaime_number')->nullable()->after('extra_services');
            $table->date('delivery_date')->nullable()->after('qaime_number');
            $table->time('delivery_time')->nullable()->after('delivery_date');
            $table->string('received_by')->nullable()->after('delivery_time');
            $table->text('delivery_note')->nullable()->after('received_by');
            $table->foreignId('courier_id')->nullable()->constrained('users')->after('delivery_note');
            $table->string('promo_code')->nullable()->after('courier_id');
            $table->string('invoice_image')->nullable()->after('promo_code');
            $table->boolean('sms_notification')->default(false)->after('invoice_image');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'qaime_number',
                'delivery_date',
                'delivery_time',
                'received_by',
                'delivery_note',
                'courier_id',
                'promo_code',
                'invoice_image',
                'sms_notification',
            ]);
        });
    }
};
