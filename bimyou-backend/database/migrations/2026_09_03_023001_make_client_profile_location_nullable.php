<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Registration creates a client_profiles row before address is collected.
     */
    public function up(): void
    {
        Schema::table('client_profiles', function (Blueprint $table) {
            $table->string('default_address')->nullable()->change();
            $table->decimal('default_lat', 10, 7)->nullable()->change();
            $table->decimal('default_lng', 10, 7)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('client_profiles', function (Blueprint $table) {
            $table->string('default_address')->nullable(false)->change();
            $table->decimal('default_lat', 10, 7)->nullable(false)->change();
            $table->decimal('default_lng', 10, 7)->nullable(false)->change();
        });
    }
};
