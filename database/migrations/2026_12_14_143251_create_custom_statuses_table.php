<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sub-statuses the owner defines inside the fixed board columns (e.g. "Teile bestellt" under "teile").
     */
    public function up(): void
    {
        Schema::create('custom_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('label', 40);
            $table->string('status');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index(['status', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_statuses');
    }
};
