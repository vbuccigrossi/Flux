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
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->onDelete('cascade');
            $table->foreignId('board_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('column_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('parent_id')->nullable()->constrained('tickets')->onDelete('cascade');

            $table->string('title');
            $table->text('description')->nullable();
            $table->enum('type', ['epic', 'story', 'task', 'bug'])->default('task');
            $table->string('status')->default('to_do');
            $table->enum('priority', ['low', 'medium', 'high', 'urgent'])->default('medium');

            $table->foreignId('assignee_id')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('reporter_id')->constrained('users')->onDelete('cascade');

            $table->decimal('estimate', 8, 2)->nullable();
            $table->foreignId('cycle_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('roadmap_item_id')->nullable()->constrained()->onDelete('set null');
            $table->date('due_date')->nullable();
            $table->integer('sequence')->default(0);
            $table->string('external_ref')->nullable();

            $table->timestamps();

            // Indexes for common queries
            $table->index(['project_id', 'status']);
            $table->index(['assignee_id', 'status']);
            $table->index('reporter_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
