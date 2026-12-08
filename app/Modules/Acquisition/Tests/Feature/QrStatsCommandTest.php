<?php

use App\Modules\Acquisition\Models\QrVisit;
use App\Modules\Acquisition\Support\QrTarget;

it('prints the last 30 days by default', function () {
    QrVisit::factory()->count(2)->create(['source' => 'naklejka', 'platform' => 'ios', 'target' => QrTarget::Store, 'created_at' => now()->subDays(29)]);
    QrVisit::factory()->create(['source' => 'naklejka', 'platform' => 'ios', 'target' => QrTarget::Store, 'in_app' => true, 'created_at' => now()->subDays(2)]);
    QrVisit::factory()->create(['source' => 'ulotka', 'platform' => 'android', 'target' => QrTarget::Landing, 'created_at' => now()->subDays(31)]);

    $this->artisan('qr:stats')
        ->expectsTable(['Source', 'Platform', 'Target', 'In-app', 'Visits'], [
            ['naklejka', 'ios', 'store', 'no', 2],
            ['naklejka', 'ios', 'store', 'yes', 1],
        ])
        ->expectsOutputToContain('Total: 3 visits in the last 30 days')
        ->assertSuccessful();
});

it('narrows the window with --days', function () {
    QrVisit::factory()->create(['source' => 'naklejka', 'platform' => 'ios', 'target' => QrTarget::Store, 'created_at' => now()->subDays(3)]);
    QrVisit::factory()->create(['source' => 'tiktok', 'platform' => 'android', 'target' => QrTarget::Store, 'created_at' => now()->subHours(5)]);

    $this->artisan('qr:stats', ['--days' => 1])
        ->expectsTable(['Source', 'Platform', 'Target', 'In-app', 'Visits'], [['tiktok', 'android', 'store', 'no', 1]])
        ->assertSuccessful();
});

it('says so when there is nothing to show', function () {
    $this->artisan('qr:stats', ['--days' => 7])
        ->expectsOutput('No QR visits in the last 7 days.')
        ->assertSuccessful();
});

it('rejects a days value that is not a positive number', function (string $days) {
    $this->artisan('qr:stats', ['--days' => $days])
        ->expectsOutput('--days must be a positive whole number.')
        ->assertExitCode(2);
})->with(['0', '-3', 'abc', '1.5']);
