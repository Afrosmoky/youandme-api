<?php

namespace App\Modules\Acquisition\Console\Commands;

use App\Modules\Acquisition\Queries\GetQrStatsQuery;
use App\Modules\Acquisition\Support\QrStatsRow;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * qr:stats — which sticker or channel brings people, and on which phones. The
 * only reader of qr_visits; no admin panel by design (plan-kod-qr 3.4).
 *
 * The window is a trailing number of days counted back from now in UTC: for a
 * comparison of sources a few hours of timezone offset do not matter.
 */
class QrStatsCommand extends Command
{
    protected $signature = 'qr:stats {--days=30 : How many days back to count}';

    protected $description = 'Show QR code visits per source, platform, target and in-app browser.';

    public function handle(): int
    {
        $days = filter_var($this->option('days'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($days === false) {
            $this->error('--days must be a positive whole number.');

            return self::INVALID;
        }

        $since = CarbonImmutable::now()->subDays($days);
        $rows = GetQrStatsQuery::run($since);

        if ($rows === []) {
            $this->info("No QR visits in the last {$days} days.");

            return self::SUCCESS;
        }

        $this->table(
            ['Source', 'Platform', 'Target', 'In-app', 'Visits'],
            array_map(fn (QrStatsRow $row): array => [$row->source, $row->platform, $row->target, $row->inApp ? 'yes' : 'no', $row->visits], $rows),
        );

        $total = array_sum(array_map(fn (QrStatsRow $row): int => $row->visits, $rows));
        $this->info("Total: {$total} visits in the last {$days} days (since {$since->toIso8601ZuluString()}).");

        return self::SUCCESS;
    }
}
