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

    public static function normalize(mixed $raw): string
    {
        if ($raw === null || $raw === '') {
            return self::MISSING;
        }

        if (! is_string($raw) || preg_match('/\A[a-z0-9-]{1,40}\z/', $raw) !== 1) {
            return self::INVALID;
        }

        return $raw;
    }
}
