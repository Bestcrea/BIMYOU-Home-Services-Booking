<?php

declare(strict_types=1);

namespace App\Enums;

enum PropertyAmenity: string
{
    case Parking = 'parking';
    case Elevator = 'elevator';
    case Terrace = 'terrace';
    case Balcony = 'balcony';
    case Garden = 'garden';
    case Pool = 'pool';
    case Security = 'security';
    case AirConditioning = 'air_conditioning';
    case Heating = 'heating';
    case SeaView = 'sea_view';
    case Furnished = 'furnished';
    case Cellar = 'cellar';

    public function label(): string
    {
        return match ($this) {
            self::Parking => 'Parking',
            self::Elevator => 'Elevator',
            self::Terrace => 'Terrace',
            self::Balcony => 'Balcony',
            self::Garden => 'Garden',
            self::Pool => 'Swimming pool',
            self::Security => 'Security',
            self::AirConditioning => 'Air conditioning',
            self::Heating => 'Heating',
            self::SeaView => 'Sea view',
            self::Furnished => 'Furnished',
            self::Cellar => 'Cellar',
        };
    }
}
