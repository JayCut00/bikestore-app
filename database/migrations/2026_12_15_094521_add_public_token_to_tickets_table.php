<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Secret part of the customer's personal link; existing tickets get one too.
     */
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->string('public_token', 40)->nullable()->unique();
        });

        DB::table('tickets')->select('id')->orderBy('id')->each(function (object $ticket): void {
            DB::table('tickets')->where('id', $ticket->id)->update(['public_token' => Str::random(40)]);
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropUnique(['public_token']);
            $table->dropColumn('public_token');
        });
    }
};
