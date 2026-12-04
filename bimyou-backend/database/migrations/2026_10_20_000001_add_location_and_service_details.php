<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Single app with a client / professional choice at signup: both profiles
     * now keep a city, and every service a professional offers has its own
     * description, address and city.
     */
    public function up(): void
    {
        Schema::table('client_profiles', function (Blueprint $table) {
            $table->string('default_city', 120)->nullable()->after('default_address');
        });

        Schema::table('tradesperson_profiles', function (Blueprint $table) {
            $table->string('address', 500)->nullable()->after('bio');
            $table->string('city', 120)->nullable()->after('address');
        });

        Schema::table('tradesperson_services', function (Blueprint $table) {
            $table->text('description')->nullable()->after('base_price');
            $table->string('address', 500)->nullable()->after('description');
            $table->string('city', 120)->nullable()->after('address');
        });
    }

    public function down(): void
    {
        Schema::table('tradesperson_services', function (Blueprint $table) {
            $table->dropColumn(['description', 'address', 'city']);
        });

        Schema::table('tradesperson_profiles', function (Blueprint $table) {
            $table->dropColumn(['address', 'city']);
        });

        Schema::table('client_profiles', function (Blueprint $table) {
            $table->dropColumn('default_city');
        });
    }
};
