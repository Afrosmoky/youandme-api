<?php

namespace App\Support;

/**
 * The phone platform behind a request, as far as the User-Agent tells. Only what
 * the QR redirect needs: which store to send the visitor to. Also the value
 * stored in qr_visits.platform.
 *
 * Known blind spot: iPadOS 13+ asks for desktop sites by default and sends a
 * desktop Safari ("Macintosh") User-Agent. Such an iPad is read as Other and
 * lands on the download section, which offers both store buttons. Guessing iPad
 * from "Macintosh" would send real Macs to the App Store, so we don't.
 */
enum DevicePlatform: string
{
    case Ios = 'ios';
    case Android = 'android';
    case Other = 'other';

    public static function fromUserAgent(?string $userAgent): self
    {
        if ($userAgent === null || $userAgent === '') {
            return self::Other;
        }

        if (preg_match('/\b(iPhone|iPad|iPod)\b/', $userAgent) === 1) {
            return self::Ios;
        }

        if (stripos($userAgent, 'Android') !== false) {
            return self::Android;
        }

        return self::Other;
    }
}
