<?php

declare(strict_types=1);

namespace App\Enums;

enum DocumentType: string
{
    case IdCard = 'id_card';
    case Certificate = 'certificate';
    case Insurance = 'insurance';
}
