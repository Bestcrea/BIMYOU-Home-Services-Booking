<?php

declare(strict_types=1);

namespace App\Enums;

enum UserRole: string
{
    case Client = 'client';
    case Tradesperson = 'tradesperson';
    case Agent = 'agent';
    case Admin = 'admin';

    /**
     * The roles a person can hold on the same account (never admin).
     *
     * @return list<self>
     */
    public static function workRoles(): array
    {
        return [self::Client, self::Tradesperson, self::Agent];
    }
}
