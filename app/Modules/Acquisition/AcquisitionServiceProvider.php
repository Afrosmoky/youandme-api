<?php

namespace App\Modules\Acquisition;

use App\Modules\Acquisition\Console\Commands\QrStatsCommand;
use Illuminate\Support\ServiceProvider;

/**
 * Acquisition counts where new people come from: today, scans of the printed
 * QR codes (/get?s=<source>). Anonymous counters only — no IP, no User-Agent,
 * no cookies — so there is nothing personal to protect or erase.
 *
 * A leaf, like Progress and Premium: it knows no other module and registers no
 * routes. The /get redirect is a web route of the app layer (it reads the
 * User-Agent and the store config) and calls in here only to record the visit.
 */
class AcquisitionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->commands([
            QrStatsCommand::class,
        ]);
    }
}
