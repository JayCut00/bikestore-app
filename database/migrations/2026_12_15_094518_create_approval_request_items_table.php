<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Names and prices are copied from the price list, so later price changes never alter a proposal.
     */
    public function up(): void
    {
        Schema::create('approval_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type');
            $table->string('name', 80);
            $table->unsignedSmallInteger('quantity')->default(1);
            // True when the quantity counts started quarters of an hour instead of pieces.
            $table->boolean('is_hourly')->default(false);
            // Total of this line in cents incl. VAT; negative for a credited diagnosis.
            $table->integer('price_cents');
            $table->boolean('safety_critical')->default(false);
            $table->boolean('concerns_motor_or_battery')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_request_items');
    }
};
