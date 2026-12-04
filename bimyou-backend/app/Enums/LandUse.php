<?php

declare(strict_types=1);

namespace App\Enums;

enum LandUse: string
{
    case Constructible = 'constructible';
    case Agricultural = 'agricultural';
    case Industrial = 'industrial';
    case Other = 'other';
}
