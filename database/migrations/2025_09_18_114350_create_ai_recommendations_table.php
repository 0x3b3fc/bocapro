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
        Schema::create('ai_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('cascade');
            $table->string('session_id')->nullable(); // For guest users
            $table->json('recommendations_json'); // Store AI recommended product IDs and scores
            $table->string('context')->nullable(); // Context like 'homepage', 'product_page', etc.
            $table->json('input_data')->nullable(); // Store the data sent to AI for debugging
            $table->timestamp('expires_at'); // Cache expiration
            $table->timestamps();

            $table->index(['user_id', 'context', 'expires_at']);
            $table->index(['session_id', 'context', 'expires_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_recommendations');
    }
};
