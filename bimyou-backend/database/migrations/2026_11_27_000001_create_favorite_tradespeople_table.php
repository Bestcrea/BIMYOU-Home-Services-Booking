<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Professionals a client has saved as favourites. Additive only.
     */
    public function up(): void
    {
        Schema::create('favorite_tradespeople', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('tradesperson_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['client_id', 'tradesperson_id']);
            $table->index('tradesperson_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorite_tradespeople');
    }
};
