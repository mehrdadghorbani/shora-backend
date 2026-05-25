<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCouncil
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isCouncil()) {
            abort(403, 'دسترسی فقط برای شورا.');
        }

        return $next($request);
    }
}
