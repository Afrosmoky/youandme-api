<?php

use App\Modules\Acquisition\Actions\RecordQrVisitAction;
use App\Modules\Acquisition\Support\QrTarget;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('records a visit with the normalized source', function () {
    RecordQrVisitAction::run('ig-bio', 'ios', QrTarget::Store);
    RecordQrVisitAction::run(null, 'android', QrTarget::Landing);
    RecordQrVisitAction::run('<script>', 'other', QrTarget::Landing);

    $rows = DB::table('qr_visits')->orderBy('id')->get(['source', 'platform', 'target', 'created_at']);

    expect($rows->map(fn ($r) => [$r->source, $r->platform, $r->target])->all())->toBe([
        ['ig-bio', 'ios', 'store'],
        ['brak', 'android', 'landing'],
        ['nieznane', 'other', 'landing'],
    ]);
    expect($rows->every(fn ($r) => $r->created_at !== null))->toBeTrue();
});

it('stores nothing that identifies the visitor', function () {
    expect(DB::getSchemaBuilder()->getColumnListing('qr_visits'))
        ->toEqualCanonicalizing(['id', 'source', 'platform', 'target', 'in_app', 'created_at']);
});

it('records whether the visit came from an in-app browser, false by default', function () {
    RecordQrVisitAction::run('ig-bio', 'ios', QrTarget::Store, true);
    RecordQrVisitAction::run('naklejka', 'ios', QrTarget::Store);

    expect(DB::table('qr_visits')->orderBy('id')->pluck('in_app')->map(fn ($v) => (bool) $v)->all())->toBe([true, false]);
});

it('rejects a platform outside the known set at the database', function () {
    RecordQrVisitAction::run('naklejka', 'windows', QrTarget::Landing);
})->throws(QueryException::class);
