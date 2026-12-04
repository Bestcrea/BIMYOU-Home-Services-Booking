<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('audience', 20)->index();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('description', 500)->nullable();
            // Minor units. NULL = no fixed price (shown as the price note or "On request").
            $table->unsignedBigInteger('price_minor')->nullable();
            $table->string('price_note')->nullable();
            $table->string('billing_period', 20)->nullable();
            $table->json('features')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
