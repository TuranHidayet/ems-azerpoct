<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('password_reset_tokens', function (Blueprint $table) {

            $table->dropPrimary();

            $table->bigIncrements('id')->first();

            $table->string('email')->nullable()->change();

            if (!Schema::hasColumn('password_reset_tokens', 'phone')) {
                $table->string('phone')->nullable()->after('email');
            } else {
                $table->string('phone')->nullable()->change();
            }

            // 5. unique index-lər
            $table->unique('email');
            $table->unique('phone');
        });
    }

    public function down(): void
    {
        Schema::table('password_reset_tokens', function (Blueprint $table) {

            $table->dropUnique(['email']);
            $table->dropUnique(['phone']);

            $table->dropColumn('id');

            $table->string('email')->nullable(false)->change();

            $table->primary('email');
        });
    }
};
