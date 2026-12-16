<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Who made the change, for the history on the ticket page. Unknown for changes made before this.
     */
    public function up(): void
    {
        Schema::table('ticket_status_changes', function (Blueprint $table) {
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ticket_status_changes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('changed_by');
        });
    }
};
