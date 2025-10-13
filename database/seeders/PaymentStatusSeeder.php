<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Seeder;

class PaymentStatusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('payment_statuses')->insert([
            ['name' => 'Gözləmədə', 'key' => 'pending'],
            ['name' => 'Ödənilib', 'key' => 'paid'],
            ['name' => 'Ləğv edilib', 'key' => 'cancelled'],
            ['name' => 'Uğursuz', 'key' => 'failed'],
        ]);
    }
}
