<?php

namespace App\Traits;

use Illuminate\Support\Str;

trait HasSlug
{
    /**
     * Build a slug that is unique among all rows, including soft-deleted ones.
     */
    public static function uniqueSlug(string $source): string
    {
        $baseSlug = Str::limit(Str::slug($source), 240, '') ?: 'san-pham';
        $slug = $baseSlug;
        $suffix = 2;

        while (static::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$suffix++;
        }

        return $slug;
    }
}
