<?php

namespace App\Modules\Acquisition\Support;

/**
 * One cell of the QR stats: how many visits a source brought from a platform to
 * a target, split by whether they came from an app's built-in browser. Plain value object — produced and printed inside Acquisition.
 */
final readonly class QrStatsRow
{
    public function __construct(
        public string $source,
        public string $platform,
        public string $target,
        public bool $inApp,
        public int $visits,
    ) {}
}
