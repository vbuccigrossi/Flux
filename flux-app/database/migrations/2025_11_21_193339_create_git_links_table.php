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
        Schema::create('git_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->onDelete('cascade');
            $table->enum('type', ['pr', 'commit']);
            $table->enum('provider', ['github', 'gitlab', 'bitbucket'])->default('github');
            $table->string('external_id'); // PR number or commit SHA
            $table->string('url');
            $table->json('metadata')->nullable(); // status, title, author, etc.
            $table->timestamps();

            // Indexes
            $table->index('ticket_id');
            $table->index(['provider', 'external_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('git_links');
    }
};
