<?php

namespace App\Modules\Acquisition\Queries;

use App\Modules\Acquisition\Models\QrVisit;
use App\Modules\Acquisition\Support\QrStatsRow;
use Carbon\CarbonImmutable;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * QR visits since a given instant, counted per source × platform × target.
 * Ordered by source, so all rows of one sticker or channel sit together.
 */
final class GetQrStatsQuery
{
    use AsAction;

    /**
     * @return list<QrStatsRow>
     */
    public function handle(CarbonImmutable $since): array
    {
        return QrVisit::query()
            ->toBase()
            ->where('created_at', '>=', $since)
            ->selectRaw('source, platform, target, count(*) as visits')
            ->groupBy('source', 'platform', 'target')
            ->orderBy('source')
            ->orderBy('platform')
            ->orderBy('target')
            ->get()
            ->map(fn (object $row): QrStatsRow => new QrStatsRow(
                source: (string) $row->source,
                platform: (string) $row->platform,
                target: (string) $row->target,
                visits: (int) $row->visits,
            ))
            ->values()
            ->all();
    }
}
