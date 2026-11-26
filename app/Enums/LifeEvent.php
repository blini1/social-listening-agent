<?php

namespace App\Enums;

enum LifeEvent: string
{
    case Baby = 'baby';
    case Home = 'home';
    case Loss = 'loss';
    case Business = 'business';

    public function label(): string
    {
        return match ($this) {
            self::Baby => 'New baby',
            self::Home => 'Buying a house',
            self::Loss => 'Loss of a parent',
            self::Business => 'Starting a business',
        };
    }
}
