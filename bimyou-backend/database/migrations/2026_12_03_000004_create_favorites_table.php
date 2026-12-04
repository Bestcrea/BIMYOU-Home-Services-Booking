<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Favourites of a client: services, property listings and real-estate
     * agents (professionals keep their own table, favorite_tradespeople).
     */
    public function up(): void
    {
        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->unsignedBigInteger('target_id');
            $table->timestamps();

            $table->unique(['user_id', 'type', 'target_id']);
            $table->index(['type', 'target_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorites');
    }
};
