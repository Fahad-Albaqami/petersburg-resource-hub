<?php

declare(strict_types=1);

namespace App\Data;

enum Category: string
{
    case Food = 'food';
    case Housing = 'housing';
    case Health = 'health';
    case Money = 'money';
    case Work = 'work';
    case Volunteer = 'volunteer';

    public function label(): string
    {
        return match ($this) {
            self::Food => 'Food',
            self::Housing => 'Housing',
            self::Health => 'Health',
            self::Money => 'Money and bills',
            self::Work => 'Jobs',
            self::Volunteer => 'Volunteer',
        };
    }
}
