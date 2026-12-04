<?php

declare(strict_types=1);

namespace App\Enums;

enum PropertyInquiryStatus: string
{
    case New = 'new';
    case Read = 'read';
    case Archived = 'archived';
    case Accepted = 'accepted';
    case Declined = 'declined';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Read => 'Read',
            self::Archived => 'Archived',
            self::Accepted => 'Accepted',
            self::Declined => 'Declined',
        };
    }
}
