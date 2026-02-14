<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class EnsureDecisionSession
{
    /**
     * @param  \Closure(\Illuminate\Http\Request): \Symfony\Component\HttpFoundation\Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $sessionId = $request->cookie('rda_sid');
        $shouldSet = false;

        if (!is_string($sessionId) || $sessionId === '' || !Str::isUuid($sessionId)) {
            $sessionId = Str::uuid()->toString();
            $shouldSet = true;
        }

        $request->attributes->set('rda_sid', $sessionId);

        $response = $next($request);

        if ($shouldSet) {
            $minutes = 60 * 24 * 30;
            $secure = $request->isSecure();
            $cookie = cookie('rda_sid', $sessionId, $minutes, null, null, $secure, true, false, 'lax');
            $response->headers->setCookie($cookie);
        }

        return $response;
    }
}
