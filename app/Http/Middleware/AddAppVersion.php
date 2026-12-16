<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tells the Vue app which frontend build is live, so an open page can notice it is outdated.
 */
class AddAppVersion
{
    public const HEADER = 'X-App-Version';

    /**
     * There is no version while the Vite dev server runs or a build is being written.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($version = Vite::manifestHash()) {
            $response->headers->set(self::HEADER, $version);
        }

        return $response;
    }
}
