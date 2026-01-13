<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('time_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->integer('minutes')->default(0); // Duration in minutes
            $table->text('description')->nullable();
            $table->date('date'); // The date the work was done
            $table->timestamp('started_at')->nullable(); // For active timers
            $table->boolean('is_running')->default(false); // Timer is active
            $table->timestamps();

            $table->index(['ticket_id', 'user_id']);
            $table->index(['user_id', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('time_entries');
    }
};
