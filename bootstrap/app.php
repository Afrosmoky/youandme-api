<?php

use App\Http\Middleware\AwardReferralOnFirstOpen;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // jaity.app sits behind Cloudflare. Believe the client address and the
        // scheme it forwards, but only from its ranges (config/trustedproxy.php
        // — read by the middleware itself, since config is not loaded yet at this
        // point), so $request->ip() is the client and per-IP throttles are per
        // client. NOT X-Forwarded-Host/Port: a client can send those through
        // Cloudflare, and the links in our mails (verification, password reset)
        // are built from the request's host — trusting them would let anyone
        // point a victim's reset link at their own server. Cloudflare keeps the
        // original Host header, so nothing is lost.
        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_FOR
            | Request::HEADER_X_FORWARDED_PROTO);

        // And refuse any Host other than APP_URL's domain (and its subdomains),
        // which also covers requests sent straight to the server's IP, past
        // Cloudflare. Laravel skips this check in the local environment and in
        // tests, so neither needs the real domain.
        $middleware->trustHosts();

        // Stateless API: never redirect unauthenticated requests to a login
        // page (there is none). Without this, the auth middleware eagerly calls
        // route('login') while building the AuthenticationException and 500s
        // before it can be rendered. Returning null lets it surface as a 401
        // (rendered as JSON for api/*, see withExceptions).
        $middleware->redirectGuestsTo(fn () => null);

        // On a user's first authenticated request, mark the account opened and
        // pay any pending referrer. Appended to the api group so it wraps every
        // api route and runs after auth:sanctum resolves the user; it short-
        // circuits (no DB work) once first_opened_at is set.
        $middleware->api(append: [AwardReferralOnFirstOpen::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Always render JSON for the API. Without this, an unauthenticated
        // non-JSON request to an auth:sanctum route tries to redirect to a
        // (nonexistent) `login` route and 500s instead of returning 401.
        $exceptions->shouldRenderJsonWhen(function ($request, Throwable $e) {
            return $request->expectsJson() || str_starts_with($request->path(), 'api/');
        });
    })->create();
