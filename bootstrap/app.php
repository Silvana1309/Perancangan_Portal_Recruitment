<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\EnsurePortal;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\SecurityHeaders;
use Symfony\Component\HttpFoundation\Request as SymfonyRequest;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'portal' => EnsurePortal::class,
        ]);
        $middleware->prependToPriorityList(AuthenticatesRequests::class, EnsurePortal::class);
        // The dev servers only listen on localhost, so any proxy in front (e.g. a Cloudflare Tunnel) is ours.
        // Only the client IP and HTTPS scheme are taken from it: a forwarded host is client-controlled
        // and would let visitors rewrite generated links and bypass the portal split.
        $middleware->trustProxies(at: '*', headers: SymfonyRequest::HEADER_X_FORWARDED_FOR | SymfonyRequest::HEADER_X_FORWARDED_PROTO);
        $middleware->web(append: SecurityHeaders::class);
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('hrd', 'hrd/*') ? route('hrd.login') : route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()->isHrd() ? route('hrd.dashboard') : route('applications.index'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // A stale form (e.g. another tab logged in or registered) should not end on a bare 419 page.
        $exceptions->render(function (HttpExceptionInterface $exception, Request $request) {
            if ($exception->getStatusCode() !== 419 || $request->expectsJson()) {
                return null;
            }

            return redirect()->back()
                ->withInput($request->except(['_token', 'password', 'password_confirmation', 'resume']))
                ->withErrors(['email' => 'Halaman sudah kedaluwarsa. Silakan coba lagi.']);
        });
    })->create();
