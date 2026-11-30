<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateTelegramBotService
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $serviceToken = config('services.telegram.service_token');
        $providedToken = $request->bearerToken();

        abort_unless(is_string($serviceToken) && $serviceToken !== '', 503, 'Telegram service authentication is not configured.');
        abort_unless(is_string($providedToken) && hash_equals($serviceToken, $providedToken), 401);

        return $next($request);
    }
}
