<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 160);
            $table->string('slug')->unique();
            $table->text('description');
            $table->string('listing_type', 10);
            $table->string('property_type', 20);
            $table->string('status', 20)->default('pending');
            $table->string('rejection_reason', 500)->nullable();
            // Minor units (centimes).
            $table->unsignedBigInteger('price_minor');
            $table->string('city', 80);
            $table->string('district', 120)->nullable();
            $table->string('address', 255)->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->unsignedInteger('surface_m2')->nullable();
            $table->unsignedInteger('land_area_m2')->nullable();
            $table->unsignedSmallInteger('bedrooms')->nullable();
            $table->unsignedSmallInteger('bathrooms')->nullable();
            $table->smallInteger('floor')->nullable();
            $table->unsignedSmallInteger('year_built')->nullable();
            $table->json('amenities')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('views_count')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'listing_type']);
            $table->index(['status', 'published_at']);
            $table->index('city');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
