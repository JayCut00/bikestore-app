<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The workshop's price list. Prices are labour in cents, including 19 % VAT.
     */
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('category', 60);
            $table->string('name', 80)->unique();
            $table->string('description')->nullable();
            $table->unsignedInteger('price_cents');
            $table->string('price_type');
            // Price of every unit after the first (e.g. spokes: 15 € for the first, 5 € for each next one).
            $table->unsignedInteger('additional_unit_price_cents')->nullable();
            // Hint for the mechanic once more than this many units are chosen.
            $table->unsignedSmallInteger('hint_above_quantity')->nullable();
            $table->string('quantity_hint')->nullable();
            $table->boolean('parts_included')->default(false);
            $table->string('safety_relevance');
            $table->boolean('credited_on_repair')->default(false);
            $table->boolean('concerns_motor_or_battery')->default(false);
            $table->string('remark')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
