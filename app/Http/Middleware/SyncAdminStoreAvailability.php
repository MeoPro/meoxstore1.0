<?php

namespace App\Http\Middleware;

use App\Services\StoreAvailability;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SyncAdminStoreAvailability
{
    public function __construct(private StoreAvailability $storeAvailability) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->is_admin) {
            $this->storeAvailability->markAdminOnline();
        }

        return $next($request);
    }
}
