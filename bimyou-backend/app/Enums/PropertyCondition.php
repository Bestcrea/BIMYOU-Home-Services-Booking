<?php

declare(strict_types=1);

namespace App\Enums;

enum PropertyCondition: string
{
    case New = 'new';
    case Good = 'good';
    case ToRenovate = 'to_renovate';
    case UnderConstruction = 'under_construction';
}
