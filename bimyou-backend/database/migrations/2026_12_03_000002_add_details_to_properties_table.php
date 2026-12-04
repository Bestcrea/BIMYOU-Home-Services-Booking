<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Details of buildings (living area, rooms, floors, parking, condition)
     * and of land (use, frontage, road access, urban planning information),
     * plus the availability date. Every column is optional: which ones apply
     * depends on the property type.
     */
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->unsignedInteger('living_area_m2')->nullable()->after('land_area_m2');
            $table->unsignedSmallInteger('living_rooms')->nullable()->after('bathrooms');
            $table->unsignedSmallInteger('floors_total')->nullable()->after('floor');
            $table->unsignedSmallInteger('parking_spaces')->nullable()->after('floors_total');
            $table->string('condition', 20)->nullable()->after('year_built');
            $table->date('available_from')->nullable()->after('condition');
            $table->string('land_use', 20)->nullable()->after('available_from');
            $table->unsignedInteger('frontage_m')->nullable()->after('land_use');
            $table->boolean('road_access')->nullable()->after('frontage_m');
            $table->text('urban_info')->nullable()->after('road_access');
            $table->index('district');
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropIndex(['district']);
            $table->dropColumn([
                'living_area_m2', 'living_rooms', 'floors_total', 'parking_spaces', 'condition',
                'available_from', 'land_use', 'frontage_m', 'road_access', 'urban_info',
            ]);
        });
    }
};
