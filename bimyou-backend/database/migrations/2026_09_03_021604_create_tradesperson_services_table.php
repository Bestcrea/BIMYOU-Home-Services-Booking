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
        Schema::create('tradesperson_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tradesperson_id')->constrained('tradesperson_profiles')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('service_categories')->cascadeOnDelete();
            $table->string('price_type');
            $table->unsignedInteger('base_price');
            $table->timestamps();

            $table->unique(['tradesperson_id', 'category_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tradesperson_services');
    }
};
