<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the app closed until someone has replaced the password they were given.
 */
class EnsurePasswordIsChanged
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($request->user()->must_change_password, 403, 'Bitte zuerst das Passwort ändern.');

        return $next($request);
    }
}
