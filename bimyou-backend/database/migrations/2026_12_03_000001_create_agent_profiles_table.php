<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Profile of a real-estate agent. One per user: the same account can also
     * hold a client and/or a professional profile (the role in use is
     * users.role; the roles a person can switch to are the profiles they own).
     */
    public function up(): void
    {
        Schema::create('agent_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('agency_name', 160)->nullable();
            $table->string('whatsapp', 40)->nullable();
            $table->string('license_number', 80)->nullable();
            $table->text('bio')->nullable();
            $table->string('address', 500)->nullable();
            $table->string('city', 120)->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->unsignedTinyInteger('years_experience')->default(0);
            $table->string('verification_status')->default('pending');
            $table->decimal('rating_avg', 3, 2)->default(0);
            $table->timestamps();

            $table->index('verification_status');
            $table->index('city');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_profiles');
    }
};
