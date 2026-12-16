<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * DemoReadOnly — the demo account may look around but may not change
 * anything. Blocks POST/PUT/PATCH/DELETE for demo@brightline.example,
 * allows all GET requests, and always allows login/logout so the demo
 * user can sign in and out.
 *
 * Applied by class name in routes/web.php, so no bootstrap/app.php
 * alias registration is needed.
 */
class DemoReadOnly
{
    public const DEMO_EMAIL = 'demo@brightline.example';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->email === self::DEMO_EMAIL) {
            $isWriteMethod = in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true);
            $isAuthRoute = $request->routeIs('login', 'login.store', 'logout')
                || $request->is('login', 'logout');

            if ($isWriteMethod && ! $isAuthRoute) {
                return redirect()->back()
                    ->with('error', 'The demo account is read-only. Sign in as an admin to make changes.');
            }
        }

        return $next($request);
    }
}
