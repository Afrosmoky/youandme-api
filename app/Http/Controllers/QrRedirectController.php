<?php

namespace App\Http\Controllers;

use App\Modules\Acquisition\Actions\RecordQrVisitAction;
use App\Modules\Acquisition\Support\QrTarget;
use App\Support\DevicePlatform;
use App\Support\LinkPreviewBot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

use function Illuminate\Support\defer;

/**
 * GET /get?s=<source> — the address printed in every QR code. Sends a phone
 * straight to its store listing and everything else (a desktop, or a platform
 * whose listing is not live yet) to the download section of the landing page.
 *
 * The printed code never changes; where it leads is config (config/store.php),
 * which is why the redirect is a 302: a 301 would be remembered by browsers and
 * the switch to the store at launch would never reach people who scanned before.
 * no-store keeps any cache in between from doing the same.
 *
 * The visit is counted after the response has been sent (defer), and a failed
 * insert is only logged: the person holding the phone must get the redirect
 * whatever happens to the statistics.
 */
final class QrRedirectController extends Controller
{
    public const string LANDING_URL = '/#pobierz';

    public function __invoke(Request $request): RedirectResponse
    {
        $userAgent = $request->userAgent();
        $platform = DevicePlatform::fromUserAgent($userAgent);

        $storeUrl = match ($platform) {
            DevicePlatform::Ios => config('store.ios_url'),
            DevicePlatform::Android => config('store.android_url'),
            DevicePlatform::Other => null,
        };

        $target = is_string($storeUrl) && $storeUrl !== '' ? QrTarget::Store : QrTarget::Landing;
        $url = $target === QrTarget::Store ? $storeUrl : self::LANDING_URL;

        // HEAD is a link checker, not a person; preview bots only draw a card.
        if (! $request->isMethod('HEAD') && ! LinkPreviewBot::matches($userAgent)) {
            $source = $request->query('s');

            defer(function () use ($source, $platform, $target): void {
                try {
                    RecordQrVisitAction::run($source, $platform->value, $target);
                } catch (Throwable $e) {
                    Log::warning('QR visit not recorded', [
                        'exception' => $e->getMessage(),
                        'platform' => $platform->value,
                        'target' => $target->value,
                    ]);
                }
            });
        }

        return redirect()->away($url, 302)->header('Cache-Control', 'no-store');
    }
}
