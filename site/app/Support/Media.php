<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class Media
{
    /** The disk uploads go to: config('kasawo.media_disk'), "public" locally or "neon" (Object Storage). */
    public static function disk(): string
    {
        return (string) config('kasawo.media_disk', 'public');
    }

    /** Seeded images live in public/images; uploads live on the media disk. */
    public static function url(?string $path): string
    {
        if (! $path) {
            return asset('images/market.jpg');
        }
        if (str_starts_with($path, 'http') || str_starts_with($path, 'images/')) {
            return str_starts_with($path, 'http') ? $path : asset($path);
        }

        return Storage::disk(self::disk())->url($path);
    }

    public static function ugx(?int $amount): string
    {
        return 'UGX '.number_format((int) $amount);
    }
}
