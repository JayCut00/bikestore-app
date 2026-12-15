<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The work the customer agreed to: at drop-off, plus approved extra work.
     * agreed_price_cents never changes, so a later reduction stays visible next to it.
     */
    public function up(): void
    {
        Schema::create('ticket_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            // Empty for work agreed at drop-off.
            $table->foreignId('approval_request_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type');
            $table->string('name', 80);
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->boolean('is_hourly')->default(false);
            // Line totals in cents incl. VAT; negative for a credited diagnosis.
            $table->integer('agreed_price_cents');
            $table->integer('price_cents');
            $table->timestamp('removed_at')->nullable();
            $table->foreignId('adjusted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        DB::table('approval_request_items')
            ->join('approval_requests', 'approval_requests.id', '=', 'approval_request_items.approval_request_id')
            ->where('approval_requests.status', 'approved')
            ->orderBy('approval_request_items.id')
            ->get(['approval_request_items.*', 'approval_requests.ticket_id'])
            ->each(fn (object $item) => DB::table('ticket_items')->insert([
                'ticket_id' => $item->ticket_id,
                'approval_request_id' => $item->approval_request_id,
                'service_id' => $item->service_id,
                'type' => $item->type,
                'name' => $item->name,
                'quantity' => $item->quantity,
                'is_hourly' => $item->is_hourly,
                'agreed_price_cents' => $item->price_cents,
                'price_cents' => $item->price_cents,
                'created_at' => now(),
                'updated_at' => now(),
            ]));
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_items');
    }
};
