<?php

use App\Modules\Acquisition\Models\QrVisit;
use App\Modules\Acquisition\Queries\GetQrStatsQuery;
use App\Modules\Acquisition\Support\QrStatsRow;
use App\Modules\Acquisition\Support\QrTarget;
use Carbon\CarbonImmutable;

it('counts visits per source, platform and target inside the window', function () {
    $now = CarbonImmutable::parse('2026-11-09 12:00:00', 'UTC');

    QrVisit::factory()->count(3)->create(['source' => 'naklejka', 'platform' => 'ios', 'target' => QrTarget::Store, 'created_at' => $now->subDay()]);
    QrVisit::factory()->create(['source' => 'naklejka', 'platform' => 'android', 'target' => QrTarget::Landing, 'created_at' => $now->subDays(2)]);
    QrVisit::factory()->count(2)->create(['source' => 'ig-bio', 'platform' => 'other', 'target' => QrTarget::Landing, 'created_at' => $now->subDays(6)]);
    // Outside the window.
    QrVisit::factory()->create(['source' => 'naklejka', 'platform' => 'ios', 'target' => QrTarget::Store, 'created_at' => $now->subDays(8)]);

    $rows = GetQrStatsQuery::run($now->subDays(7));

    expect(array_map(fn (QrStatsRow $r) => [$r->source, $r->platform, $r->target, $r->visits], $rows))->toBe([
        ['ig-bio', 'other', 'landing', 2],
        ['naklejka', 'android', 'landing', 1],
        ['naklejka', 'ios', 'store', 3],
    ]);
});

it('returns nothing when there were no visits', function () {
    expect(GetQrStatsQuery::run(CarbonImmutable::now()->subDays(30)))->toBe([]);
});
