<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phone and walk-in customers: email or phone is enough (validated in the form request),
 * and the address is optional.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('street')->nullable()->change();
            $table->string('postal_code', 10)->nullable()->change();
            $table->string('city')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('email')->nullable(false)->change();
            $table->string('street')->nullable(false)->change();
            $table->string('postal_code', 10)->nullable(false)->change();
            $table->string('city')->nullable(false)->change();
        });
    }
};
