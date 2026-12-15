<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Extra work proposed on a ticket, for the customer (and sometimes first the owner) to approve.
     */
    public function up(): void
    {
        Schema::create('approval_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->restrictOnDelete();
            $table->string('status');
            $table->text('reason');
            $table->foreignId('proposed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('review_reasons');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('review_note')->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('decided_at')->nullable();
            // Where the ticket goes back to once the customer has decided.
            $table->string('status_before')->nullable();
            $table->foreignId('custom_status_before_id')->nullable()->constrained('custom_statuses')->nullOnDelete();
            $table->timestamps();

            $table->index(['ticket_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_requests');
    }
};
