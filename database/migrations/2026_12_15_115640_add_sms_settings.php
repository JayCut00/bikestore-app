<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->boolean('sms_opt_in')->default(false)->after('phone');
        });
        Schema::table('tickets', function (Blueprint $table) {
            // Set once per parts order, so the customer gets one delay message at most.
            $table->timestamp('parts_delay_sms_at')->nullable()->after('parts_eta');
        });
        Schema::table('approval_settings', function (Blueprint $table) {
            $table->boolean('sms_parts_delay')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('customers', fn (Blueprint $table) => $table->dropColumn('sms_opt_in'));
        Schema::table('tickets', fn (Blueprint $table) => $table->dropColumn('parts_delay_sms_at'));
        Schema::table('approval_settings', fn (Blueprint $table) => $table->dropColumn('sms_parts_delay'));
    }
};
