<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Closure;
class EnsureProfileIsComplete
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->profile_completed !== 1) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return $next($request);
    }
}
