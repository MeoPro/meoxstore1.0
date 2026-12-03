<?php

namespace App\Http\Middleware;

use App\Support\BobuxTerminology;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NormalizeBobuxTerminology
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        if (! str_starts_with(strtolower((string) $response->headers->get('Content-Type')), 'text/html')) {
            return $response;
        }

        $content = $response->getContent();

        if ($content === false) {
            return $response;
        }

        $convertedContent = BobuxTerminology::replaceRobuxWithBobux($content);

        if ($convertedContent !== $content) {
            $response->setContent($convertedContent);
            $response->headers->remove('Content-Length');
            $response->headers->remove('ETag');
        }

        return $response;
    }
}
