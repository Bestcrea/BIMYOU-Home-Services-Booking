<?php

declare(strict_types=1);

namespace App\Enums;

enum PropertyType: string
{
    case Apartment = 'apartment';
    case Villa = 'villa';
    case House = 'house';
    case Riad = 'riad';
    case Land = 'land';
    case Farm = 'farm';
    case Shop = 'shop';
    case Office = 'office';
    case Warehouse = 'warehouse';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Apartment => 'Apartment',
            self::Villa => 'Villa',
            self::House => 'House',
            self::Riad => 'Riad',
            self::Land => 'Land',
            self::Farm => 'Farm',
            self::Shop => 'Shop',
            self::Office => 'Office',
            self::Warehouse => 'Warehouse',
            self::Other => 'Other property',
        };
    }

    /**
     * Land and farms have no rooms: bedrooms, bathrooms and floor do not apply.
     */
    public function isLand(): bool
    {
        return ! $this->hasRooms();
    }

    public function hasRooms(): bool
    {
        return ! in_array($this, [self::Land, self::Farm], true);
    }
}
