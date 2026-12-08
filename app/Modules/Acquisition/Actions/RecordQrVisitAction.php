<?php

namespace App\Modules\Acquisition\Actions;

use App\Modules\Acquisition\Models\QrVisit;
use App\Modules\Acquisition\Support\QrSource;
use App\Modules\Acquisition\Support\QrTarget;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Count one QR visit. The single write path into qr_visits.
 *
 * The source arrives raw (straight from the query string) and is normalized
 * here, so the rule for what may enter the stats lives in one place. The
 * platform arrives as a plain value ('ios' | 'android' | 'other'): reading it
 * from the User-Agent is the caller's HTTP concern, and taking its enum would
 * make this leaf depend on the app layer. $inApp says whether the scan came
 * from an app's built-in browser, which is also the caller's reading of the
 * User-Agent.
 *
 * Throws on a database error. Whether that may break the request is the
 * caller's call — for the redirect it must not.
 */
final class RecordQrVisitAction
{
    use AsAction;

    public function handle(mixed $rawSource, string $platform, QrTarget $target, bool $inApp = false): QrVisit
    {
        return QrVisit::create([
            'source' => QrSource::normalize($rawSource),
            'platform' => $platform,
            'target' => $target,
            'in_app' => $inApp,
        ]);
    }
}
