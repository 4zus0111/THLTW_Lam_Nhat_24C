<?php

namespace App\Support;

use App\Models\Order;

class OrderCodeGenerator
{
    private const ALPHABET = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    public static function generate(): string
    {
        $prefix = 'ORD-'.now()->format('ymd').'-';
        $maxIndex = strlen(self::ALPHABET) - 1;

        do {
            $suffix = '';
            for ($i = 0; $i < 5; $i++) {
                $suffix .= self::ALPHABET[random_int(0, $maxIndex)];
            }

            $code = $prefix.$suffix;
        } while (Order::query()->where('code', $code)->exists());

        return $code;
    }
}
