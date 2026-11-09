<?php

namespace App\Modules\Acquisition\Support;

/**
 * Where a QR visit was sent: straight to the platform's store listing, or to the
 * download section of the landing page (desktop, unknown device, or a store
 * listing that is not live yet).
 */
enum QrTarget: string
{
    case Store = 'store';
    case Landing = 'landing';
}
