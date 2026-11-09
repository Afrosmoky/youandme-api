<?php

/*
| Proxies whose X-Forwarded-* headers we believe: Cloudflare's edge, which sits in
| front of jaity.app. Without this, $request->ip() is the Cloudflare node, so
| every per-IP limit (login, register, /get) is shared by everyone routed
| through the same node. Read by Laravel's TrustProxies middleware; the trusted
| header set is in bootstrap/app.php.
|
| Only these ranges are trusted, never '*': nginx has no real_ip and the origin
| is not firewalled to Cloudflare, so a request that reaches the server
| directly must not be able to choose its own IP with a forged header.
|
| Source: https://www.cloudflare.com/ips/ (ips-v4, ips-v6), checked 2026-11-09.
| Cloudflare changes these rarely; recheck when touching this file, and on any
| report of per-IP limits misbehaving.
*/

return [

    'proxies' => [
        // IPv4
        '173.245.48.0/20',
        '103.21.244.0/22',
        '103.22.200.0/22',
        '103.31.4.0/22',
        '141.101.64.0/18',
        '108.162.192.0/18',
        '190.93.240.0/20',
        '188.114.96.0/20',
        '197.234.240.0/22',
        '198.41.128.0/17',
        '162.158.0.0/15',
        '104.16.0.0/13',
        '104.24.0.0/14',
        '172.64.0.0/13',
        '131.0.72.0/22',

        // IPv6
        '2400:cb00::/32',
        '2606:4700::/32',
        '2803:f800::/32',
        '2405:b500::/32',
        '2405:8100::/32',
        '2a06:98c0::/29',
        '2c0f:f248::/32',
    ],

];
