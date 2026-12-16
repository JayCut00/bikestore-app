<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Undone changes stay in the history of the ticket page instead of being deleted.
     */
    public function up(): void
    {
        Schema::table('ticket_status_changes', function (Blueprint $table) {
            $table->dateTime('undone_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ticket_status_changes', function (Blueprint $table) {
            $table->dropColumn('undone_at');
        });
    }
};
