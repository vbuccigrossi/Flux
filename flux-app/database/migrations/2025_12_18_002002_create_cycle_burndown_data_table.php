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
        Schema::create('cycle_burndown_data', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cycle_id')->constrained()->onDelete('cascade');
            $table->date('date');
            $table->decimal('remaining_points', 10, 2)->default(0);
            $table->decimal('completed_points', 10, 2)->default(0);
            $table->integer('remaining_tickets')->default(0);
            $table->integer('completed_tickets')->default(0);
            $table->timestamps();

            $table->unique(['cycle_id', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cycle_burndown_data');
    }
};
