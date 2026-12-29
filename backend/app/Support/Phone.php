<?php

namespace App\Support;

class Phone
{
    public const PATTERN = '/^(0|\+84)(3|5|7|8|9)\d{8}$/';

    /**
     * Turn "+84 912 345 678" into "0912345678". Anything else is left for validation to reject.
     */
    public static function normalize(string $phone): string
    {
        $compact = preg_replace('/[\s.\-]/', '', $phone);

        return preg_replace('/^\+84/', '0', $compact);
    }
}
