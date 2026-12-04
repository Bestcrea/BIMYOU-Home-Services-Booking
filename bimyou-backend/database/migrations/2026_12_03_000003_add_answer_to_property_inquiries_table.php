<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A visit request is answered by the agent: accepted (with the confirmed
     * date and time) or declined (with a note). The client follows its status.
     */
    public function up(): void
    {
        Schema::table('property_inquiries', function (Blueprint $table) {
            $table->timestamp('scheduled_at')->nullable()->after('preferred_at');
            $table->string('response_note', 500)->nullable()->after('scheduled_at');
            $table->timestamp('responded_at')->nullable()->after('read_at');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('property_inquiries', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
            $table->dropColumn(['scheduled_at', 'response_note', 'responded_at']);
        });
    }
};
