<?php

namespace App\Http\Controllers;

use App\Modules\Acquisition\Actions\RecordQrVisitAction;
use App\Modules\Acquisition\Support\QrTarget;
use App\Support\DevicePlatform;
use App\Support\InAppBrowser;
use App\Support\LinkPreviewBot;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

use function Illuminate\Support\defer;

/**
 * GET /get?s=<source> — the address printed in every QR code. Sends a phone
 * straight to its store listing and everything else (a desktop, a platform
 * whose listing is not live yet, or a social app's built-in browser) to the
 * download section of the landing page.
 *
 * The printed code never changes; where it leads is config (config/store.php),
 * which is why the redirect is a 302: a 301 would be remembered by browsers and
 * the switch to the store at launch would never reach people who scanned before.
 * no-store keeps any cache in between from doing the same.
 *
 * A social app's built-in browser (Instagram, Messenger...) goes to the landing
 * page even on a phone whose store is live, and the visit is marked in_app.
 * In there a redirect to the store, or an itms-apps:// link (tested live:
 * Messenger on iOS ignores it), may not reach the store app; the landing
 * page's https store badges do.
 *
 * Link-preview bots get a page (200) with the landing page's share card
 * instead of the redirect, so a /get link pasted into a chat looks like
 * jaity.app; they are not counted. HEAD always gets the plain redirect and is
 * never counted.
 *
 * The visit is counted after the response has been sent (defer), and a failed
 * insert is only logged: the person holding the phone must get the redirect
 * whatever happens to the statistics.
 */
final class QrRedirectController extends Controller
{
    public const string LANDING_URL = '/#pobierz';

    public function __invoke(Request $request): Response
    {
        $userAgent = $request->userAgent();
        $isHead = $request->isMethod('HEAD');

        if (! $isHead && LinkPreviewBot::matches($userAgent)) {
            return $this->page(view('get.preview'));
        }

        $platform = DevicePlatform::fromUserAgent($userAgent);

        $storeUrl = match ($platform) {
            DevicePlatform::Ios => config('store.ios_url'),
            DevicePlatform::Android => config('store.android_url'),
            DevicePlatform::Other => null,
        };

        $inApp = InAppBrowser::matches($userAgent);
        $target = ! $inApp && is_string($storeUrl) && $storeUrl !== '' ? QrTarget::Store : QrTarget::Landing;
        $url = $target === QrTarget::Store ? $storeUrl : self::LANDING_URL;

        if (! $isHead) {
            $source = $request->query('s');

            defer(function () use ($source, $platform, $target, $inApp): void {
                try {
                    RecordQrVisitAction::run($source, $platform->value, $target, $inApp);
                } catch (Throwable $e) {
                    Log::warning('QR visit not recorded', [
                        'exception' => $e->getMessage(),
                        'platform' => $platform->value,
                        'target' => $target->value,
                        'in_app' => $inApp,
                    ]);
                }
            });
        }

        return redirect()->away($url, 302)->header('Cache-Control', 'no-store');
    }

    private function page(View $view): Response
    {
        return response($view->render(), 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'no-store',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
