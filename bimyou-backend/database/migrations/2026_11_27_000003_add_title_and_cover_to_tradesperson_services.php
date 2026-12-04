<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A service offered by a professional now has its own title and cover image,
 * shown in the "Services" section of the website. Additive and nullable:
 * existing services are left untouched (they fall back to the category name).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tradesperson_services', function (Blueprint $table) {
            if (! Schema::hasColumn('tradesperson_services', 'title')) {
                $table->string('title', 120)->nullable()->after('category_id');
            }

            if (! Schema::hasColumn('tradesperson_services', 'cover_path')) {
                $table->string('cover_path')->nullable()->after('description');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tradesperson_services', function (Blueprint $table) {
            foreach (['title', 'cover_path'] as $column) {
                if (Schema::hasColumn('tradesperson_services', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
