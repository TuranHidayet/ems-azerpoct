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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->enum('source', ['dashboard', 'mobile_app', 'api', 'excel']);

            // Müştəri tipi
            $table->enum('customer_type', ['individual', 'corporate']);

            // Göndərici məlumatları
            $table->string('sender_name');
            $table->string('sender_phone');
            $table->string('sender_address');
            $table->string('sender_email')->nullable(); // yalnız corporate üçün

            // Alıcı məlumatları
            $table->string('receiver_name');
            $table->string('receiver_phone');
            $table->string('receiver_address');
            $table->string('receiver_email')->nullable();

            // Göndəriş məlumatları
            $table->enum('delivery_type', ['urgent', 'same_day', 'scheduled']);
            $table->enum('package_type', ['document', 'parcel', 'heavy']);
            $table->decimal('weight', 8, 2)->nullable();
            $table->string('dimensions')->nullable(); // uzunluq x en x hündürlük

            // Ödəniş məlumatları
            $table->enum('payment_method', ['cash', 'card', 'invoice']);
            $table->boolean('is_paid')->default(false);
            $table->decimal('price', 10, 2)->default(0);

            // Əlavə qeydlər
            $table->text('instructions')->nullable();
            $table->json('extra_services')->nullable(); // sığorta, paketləmə və s.

            // Status
            $table->enum('status', [
                'new',
                'pending',
                'assigned',
                'on_the_way_to_pickup',
                'picked_up',
                'on_the_way_to_delivery',
                'delivered',
                'failed_delivery',
                'sorting_center',
                'returned',
                'cancelled'
            ])->default('new');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
