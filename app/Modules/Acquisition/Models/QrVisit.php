<?php

namespace App\Modules\Acquisition\Models;

use App\Modules\Acquisition\Support\QrTarget;
use Database\Factories\QrVisitFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One scan of a QR link. Append-only: a row is never updated, so there is no
 * updated_at, and no ulid — nothing outside the stats command ever addresses a
 * single visit.
 */
class QrVisit extends Model
{
    /** @use HasFactory<QrVisitFactory> */
    use HasFactory;

    public const null UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'source',
        'platform',
        'target',
        'in_app',
    ];

    /**
     * Mirrors the column default: create() does not read DB defaults back.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'in_app' => false,
    ];

    /** @var array<string, string> */
    protected $casts = [
        'target' => QrTarget::class,
        'in_app' => 'boolean',
        'created_at' => 'immutable_datetime',
    ];

    protected static function newFactory(): QrVisitFactory
    {
        return QrVisitFactory::new();
    }
}
