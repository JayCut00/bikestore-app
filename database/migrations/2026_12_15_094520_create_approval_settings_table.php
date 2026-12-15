<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row with the owner's own limits; without a row the defaults in the model apply.
     */
    public function up(): void
    {
        Schema::create('approval_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('part_limit_cents');
            $table->unsignedInteger('total_limit_cents');
            $table->boolean('review_apprentice');
            $table->boolean('review_motor_or_battery');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_settings');
    }
};
