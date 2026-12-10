<?php

namespace App\Modules\Acquisition\Support;

/**
 * The `s` parameter of a QR link, made safe to count. Sources are ours to name
 * (naklejka, ulotka, ig-bio, ...), so anything outside the agreed shape is
 * recorded as one bucket instead of letting arbitrary text into the stats.
 */
final readonly class QrSource
{
    /** No `s` at all: the bare link, e.g. typed by hand. */
    public const string MISSING = 'brak';

    /** An `s` that is not a source we could have printed. */
    public const string INVALID = 'nieznane';

    /** Campaign name in store links when `s` is missing or invalid. */
    public const string DIRECT = 'direct';

    public static function normalize(mixed $raw): string
    {
        if ($raw === null || $raw === '') {
            return self::MISSING;
        }

        return self::isValid($raw) ? $raw : self::INVALID;
    }

    /**
     * The source as a campaign name for the store consoles. Unlike normalize(),
     * a missing and an invalid `s` fall into one bucket ($fallback): the
     * consoles only need to tell campaigns apart. The 40-character cap of the
     * shape also keeps it within App Store Connect's limit for `ct`.
     */
    public static function campaign(mixed $raw, string $fallback = self::DIRECT): string
    {
        return self::isValid($raw) ? $raw : $fallback;
    }

    /** @phpstan-assert-if-true string $raw */
    private static function isValid(mixed $raw): bool
    {
        return is_string($raw) && preg_match('/\A[a-z0-9-]{1,40}\z/', $raw) === 1;
    }
}
