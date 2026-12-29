<?php

namespace App\Enums;

enum PromotionType: string
{
    case Percent = 'percent';
    case Fixed = 'fixed';

    public function label(): string
    {
        return match ($this) {
            self::Percent => 'Phần trăm',
            self::Fixed => 'Số tiền cố định',
        };
    }
}
