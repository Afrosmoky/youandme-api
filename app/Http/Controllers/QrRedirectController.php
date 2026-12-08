<?php

namespace App\Http\Controllers;

use App\Modules\Acquisition\Actions\RecordQrVisitAction;
use App\Modules\Acquisition\Support\QrTarget;
use App\Support\DevicePlatform;
use App\Support\InAppBrowser;
use App\Support\LinkPreviewBot;
use App\Support\StoreAppLink;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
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
 * Two kinds of visitors get a page (200) instead of the redirect:
 * - link-preview bots get the landing page's share card, so a /get link pasted
 *   into a chat looks like jaity.app; they are not counted;
 * - a phone in a social app's built-in browser (Instagram, Messenger...) whose
 *   store is live gets a page with one button that opens the store app, since
 *   an https store link tends to open only the store's web page in there. It is
 *   counted like a redirect, marked in_app. Without a live store it is
 *   redirected to the landing page like everyone else.
 * HEAD always gets the plain redirect and is never counted.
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

        $target = is_string($storeUrl) && $storeUrl !== '' ? QrTarget::Store : QrTarget::Landing;
        $url = $target === QrTarget::Store ? $storeUrl : self::LANDING_URL;
        $inApp = $target === QrTarget::Store && InAppBrowser::matches($userAgent);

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

        if ($inApp && ! $isHead) {
            // $target is Store, so $storeUrl is a non-empty string.
            return $this->page(view('get.in-app', [
                'platform' => $platform,
                'storeHref' => $platform === DevicePlatform::Ios
                    ? StoreAppLink::ios($url)
                    : StoreAppLink::android($url),
            ]));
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
