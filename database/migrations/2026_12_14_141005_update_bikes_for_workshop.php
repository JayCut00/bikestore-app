<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Turns the bikes table from shop stock into customer bikes for the workshop:
 * every bike belongs to a customer, sales fields go, workshop fields are added.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Stock bikes (no owner) don't exist in the workshop.
        DB::table('bikes')->whereNull('customer_id')->delete();

        // Map old types onto Jonas's list (§3.1): mountain -> MTB, gravel -> road.
        DB::table('bikes')->where('type', 'mountain')->update(['type' => 'mtb']);
        DB::table('bikes')->where('type', 'gravel')->update(['type' => 'road']);

        Schema::table('bikes', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
        });

        Schema::table('bikes', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable(false)->change();
            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete();

            $table->string('model')->nullable()->change();
            $table->unsignedTinyInteger('frame_size')->nullable()->change();
            $table->dropColumn(['year', 'price']);

            $table->string('wheel_size', 10)->nullable()->after('color');
            $table->string('frame_number', 50)->nullable()->after('wheel_size');
            $table->string('motor_system', 100)->nullable()->after('frame_number');
            $table->string('battery_type', 100)->nullable()->after('motor_system');
            $table->text('notes')->nullable()->after('battery_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bikes', function (Blueprint $table) {
            $table->dropColumn(['wheel_size', 'frame_number', 'motor_system', 'battery_type', 'notes']);
            $table->unsignedSmallInteger('year')->default(2024);
            $table->decimal('price', 8, 2)->default(0);
            $table->dropForeign(['customer_id']);
        });

        Schema::table('bikes', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->change();
            $table->foreign('customer_id')->references('id')->on('customers')->nullOnDelete();
        });
    }
};
