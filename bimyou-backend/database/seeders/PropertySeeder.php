<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\PropertyAmenity;
use App\Enums\PropertyInquiryType;
use App\Enums\PropertyListingType;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\Property;
use App\Models\PropertyInquiry;
use App\Models\User;
use Illuminate\Database\Seeder;

class PropertySeeder extends Seeder
{
    /**
     * Demo listings owned by an approved professional. Amounts are in the platform
     * currency (EUR by default) and in minor units. No photos are seeded: listings show
     * a placeholder until a professional uploads some. Safe to run again.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new \RuntimeException('PropertySeeder creates demo listings and must never run in production.');
        }

        $owner = User::query()
            ->where('role', UserRole::Tradesperson->value)
            ->whereHas('tradespersonProfile', fn ($q) => $q->where('verification_status', VerificationStatus::Approved->value))
            ->orderBy('id')
            ->first();

        if ($owner === null) {
            return;
        }

        $listings = [
            ['Appartement lumineux 3 chambres, Maârif', PropertyListingType::Sale, PropertyType::Apartment, 13500000, 'Casablanca', 'Maârif', 120, null, 3, 2, 4, 2016, [PropertyAmenity::Elevator, PropertyAmenity::Parking, PropertyAmenity::Balcony], true, PropertyStatus::Published,
                'Appartement de 120 m² au 4e étage avec ascenseur, séjour double, cuisine équipée et deux salles de bain. Proche des commerces, du tramway et des écoles.'],
            ['Villa avec piscine, quartier Californie', PropertyListingType::Sale, PropertyType::Villa, 65000000, 'Casablanca', 'Californie', 350, 600, 5, 4, null, 2012, [PropertyAmenity::Pool, PropertyAmenity::Garden, PropertyAmenity::Security, PropertyAmenity::Parking], false, PropertyStatus::Published,
                'Villa de standing sur 600 m² de terrain avec piscine et jardin paysager. Cinq chambres, grand salon, cuisine américaine et garage pour deux voitures.'],
            ['Studio meublé à louer, Agdal', PropertyListingType::Rent, PropertyType::Apartment, 40000, 'Rabat', 'Agdal', 38, null, 1, 1, 2, 2019, [PropertyAmenity::Furnished, PropertyAmenity::AirConditioning, PropertyAmenity::Elevator], false, PropertyStatus::Published,
                'Studio entièrement meublé et équipé, idéal pour étudiant ou jeune actif. Charges comprises, à deux pas du tramway et des universités.'],
            ['Terrain constructible, route d\'Essaouira', PropertyListingType::Sale, PropertyType::Land, 19000000, 'Marrakech', 'Route d\'Essaouira', null, 1200, null, null, null, null, [], false, PropertyStatus::Published,
                'Terrain plat et viabilisé de 1 200 m², titre foncier individuel. Zone résidentielle en développement, accès direct à la route principale.'],
            ['Local commercial en centre-ville', PropertyListingType::Rent, PropertyType::Shop, 85000, 'Tangier', 'Centre-ville', 80, null, null, 1, 0, 2008, [PropertyAmenity::Security], false, PropertyStatus::Published,
                'Local commercial de 80 m² en rez-de-chaussée sur axe passant, grande vitrine et réserve. Libre immédiatement.'],
            ['Riad rénové dans la médina', PropertyListingType::Sale, PropertyType::Riad, 36000000, 'Fes', 'Médina', 240, null, 5, 4, null, 1920, [PropertyAmenity::Terrace, PropertyAmenity::Furnished], true, PropertyStatus::Published,
                'Riad traditionnel entièrement rénové avec patio, fontaine et grande terrasse panoramique. Convient à une maison d\'hôtes ou à une résidence.'],
            ['Appartement vue mer, Agadir', PropertyListingType::Sale, PropertyType::Apartment, 21000000, 'Agadir', 'Marina', 110, null, 3, 2, 6, 2021, [PropertyAmenity::SeaView, PropertyAmenity::Pool, PropertyAmenity::Parking], false, PropertyStatus::Pending,
                'Appartement neuf avec vue mer dans une résidence sécurisée avec piscine. En attente de validation.'],
        ];

        foreach ($listings as [$title, $listing, $type, $price, $city, $district, $surface, $land, $beds, $baths, $floor, $year, $amenities, $featured, $status, $description]) {
            if (Property::query()->where('title', $title)->exists()) {
                continue;
            }

            Property::query()->create([
                'user_id' => $owner->id,
                'title' => $title,
                'description' => $description,
                'listing_type' => $listing,
                'property_type' => $type,
                'status' => $status,
                'price_minor' => $price,
                'city' => $city,
                'district' => $district,
                'surface_m2' => $surface,
                'land_area_m2' => $land,
                'bedrooms' => $beds,
                'bathrooms' => $baths,
                'floor' => $floor,
                'year_built' => $year,
                'amenities' => array_map(fn (PropertyAmenity $a) => $a->value, $amenities),
                'is_featured' => $featured,
                'published_at' => $status === PropertyStatus::Published ? now() : null,
            ]);
        }

        $first = Property::query()->where('user_id', $owner->id)->where('status', PropertyStatus::Published->value)->orderBy('id')->first();

        if ($first !== null && ! PropertyInquiry::query()->where('property_id', $first->id)->exists()) {
            PropertyInquiry::query()->create([
                'property_id' => $first->id,
                'type' => PropertyInquiryType::Visit,
                'name' => 'Sara Alaoui',
                'email' => 'sara@example.com',
                'phone' => '+212 600 000 000',
                'message' => 'Bonjour, serait-il possible de visiter cet appartement ce week-end ?',
                'preferred_at' => now()->addDays(4)->setTime(11, 0),
            ]);
        }
    }
}
