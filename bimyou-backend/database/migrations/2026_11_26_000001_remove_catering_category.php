<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    /**
     * BIMYON is about tradespeople and real estate, not food: the catering
     * category (and its four specialisms) is removed.
     *
     * Nothing that someone uses is ever deleted: if a booking, a professional's
     * service or an offer still points at the category or one of its
     * specialisms, the category is left in place and a warning is logged.
     * The two plan descriptions that mentioned catering are reworded only when
     * they still hold the exact original text.
     */
    public function up(): void
    {
        $parent = DB::table('service_categories')->where('slug', 'catering-food-services')->first();

        if ($parent !== null) {
            $ids = DB::table('service_categories')
                ->where('id', $parent->id)
                ->orWhere('parent_id', $parent->id)
                ->pluck('id')
                ->all();

            $inUse = DB::table('bookings')->whereIn('category_id', $ids)->exists()
                || DB::table('tradesperson_services')->whereIn('category_id', $ids)->exists()
                || DB::table('offers')->whereIn('category_id', $ids)->exists();

            if ($inUse) {
                Log::warning('The catering category is still used by bookings, services or offers and was kept.');
            } else {
                DB::table('service_categories')->where('parent_id', $parent->id)->delete();
                DB::table('service_categories')->where('id', $parent->id)->delete();
            }
        }

        DB::table('plans')
            ->where('description', 'For homeowners who book services and catering.')
            ->update(['description' => 'For homeowners who book services.']);

        DB::table('plans')
            ->where('description', 'For tradespeople, caterers and chefs who want new clients.')
            ->update(['description' => 'For tradespeople who want new clients.']);
    }

    public function down(): void
    {
        // Removed data is not recreated.
    }
};
