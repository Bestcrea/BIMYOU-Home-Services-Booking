<?php

declare(strict_types=1);

namespace App\Enums;

enum PropertyStatus: string
{
    case Pending = 'pending';
    case Published = 'published';
    case Rejected = 'rejected';
    case Archived = 'archived';
    case Sold = 'sold';
    case Rented = 'rented';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending review',
            self::Published => 'Published',
            self::Rejected => 'Rejected',
            self::Archived => 'Archived',
            self::Sold => 'Sold',
            self::Rented => 'Rented',
        };
    }
}
