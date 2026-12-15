<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every status a ticket reached, for the customer's timeline. Of older tickets only the
     * creation and pickup times are known; changed_at stays empty for anything else.
     */
    public function up(): void
    {
        Schema::create('ticket_status_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->string('status');
            $table->dateTime('changed_at')->nullable();
        });

        DB::table('tickets')->orderBy('id')->each(function (object $ticket): void {
            DB::table('ticket_status_changes')->insert(['ticket_id' => $ticket->id, 'status' => 'angenommen', 'changed_at' => $ticket->created_at]);
            if ($ticket->status !== 'angenommen') {
                DB::table('ticket_status_changes')->insert(['ticket_id' => $ticket->id, 'status' => $ticket->status, 'changed_at' => $ticket->closed_at]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_status_changes');
    }
};
