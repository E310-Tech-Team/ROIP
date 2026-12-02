<?php

namespace App\Support;

use App\Models\RccgRegion;
use Illuminate\Support\Str;

/**
 * Per-region signed nomination links: /nominate?region=<slug>&k=<key>.
 *
 * The key is the first 16 hex chars of an HMAC of the region id. Rotating
 * NOMINATION_LINK_SECRET (or APP_KEY, the fallback) invalidates every link.
 */
final class NominationLink
{
    private const KEY_LENGTH = 16;

    public static function key(RccgRegion $region): string
    {
        return substr(hash_hmac('sha256', 'nominate:'.$region->id, self::secret()), 0, self::KEY_LENGTH);
    }

    public static function isValid(RccgRegion $region, mixed $key): bool
    {
        return is_string($key) && hash_equals(self::key($region), $key);
    }

    /** Absolute link built from APP_URL. */
    public static function url(RccgRegion $region): string
    {
        return rtrim((string) config('app.url'), '/').'/nominate?'.http_build_query([
            'region' => Str::slug($region->name),
            'k' => self::key($region),
        ]);
    }

    private static function secret(): string
    {
        $secret = (string) config('services.nomination.link_secret');

        return $secret !== '' ? $secret : (string) config('app.key');
    }
}
