<?php

namespace App\Support;

/**
 * Crawlers that fetch a link only to draw its preview card when someone pastes
 * it into a chat or a post. They follow the QR link like a visitor would, but
 * nobody scanned anything, so they must not be counted.
 *
 * iMessage previews identify as "facebookexternalhit ... Facebot Twitterbot",
 * so they are covered by the same list.
 */
final readonly class LinkPreviewBot
{
    /** @var list<string> */
    private const array SIGNATURES = [
        'facebookexternalhit',
        'Facebot',
        'Twitterbot',
        'WhatsApp',
        'Slackbot',
        'TelegramBot',
        'Discordbot',
        'LinkedInBot',
        'Applebot',
    ];

    public static function matches(?string $userAgent): bool
    {
        if ($userAgent === null || $userAgent === '') {
            return false;
        }

        foreach (self::SIGNATURES as $signature) {
            if (stripos($userAgent, $signature) !== false) {
                return true;
            }
        }

        return false;
    }
}
