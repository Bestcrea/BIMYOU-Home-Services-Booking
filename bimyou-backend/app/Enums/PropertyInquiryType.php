<?php

declare(strict_types=1);

namespace App\Enums;

enum PropertyInquiryType: string
{
    case Message = 'message';
    case Visit = 'visit';

    public function label(): string
    {
        return match ($this) {
            self::Message => 'Message',
            self::Visit => 'Visit request',
        };
    }
}
