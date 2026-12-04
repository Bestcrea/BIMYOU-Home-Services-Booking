<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A service has its own contact numbers, an availability note and a gallery
     * of photos (the first one is the cover shown on the cards).
     */
    public function up(): void
    {
        Schema::table('tradesperson_services', function (Blueprint $table) {
            $table->string('phone', 40)->nullable()->after('city');
            $table->string('whatsapp', 40)->nullable()->after('phone');
            $table->string('availability', 255)->nullable()->after('whatsapp');
        });

        Schema::create('service_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained('tradesperson_services')->cascadeOnDelete();
            $table->string('path');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['service_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_images');

        Schema::table('tradesperson_services', function (Blueprint $table) {
            $table->dropColumn(['phone', 'whatsapp', 'availability']);
        });
    }
};
