<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Append-only log of every step in an approval; the owner needs it for liability.
     */
    public function up(): void
    {
        Schema::create('approval_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_request_id')->constrained()->restrictOnDelete();
            $table->string('event');
            // Name as it was at that moment; no foreign key, so the log outlives staff accounts.
            $table->string('actor_name');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->json('proposal');
            $table->text('safety_warning')->nullable();
            $table->dateTime('created_at');
        });

        // The model already refuses changes; on SQLite the database itself refuses them too.
        if (DB::getDriverName() === 'sqlite') {
            foreach (['UPDATE', 'DELETE'] as $operation) {
                $name = 'approval_logs_no_'.strtolower($operation);
                DB::unprepared("CREATE TRIGGER {$name} BEFORE {$operation} ON approval_logs BEGIN SELECT RAISE(ABORT, 'approval_logs is append-only'); END");
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_logs');
    }
};
