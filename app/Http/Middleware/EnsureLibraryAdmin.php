<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;

class EnsureLibraryAdmin
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->user() || ! $request->user()->isAdmin()) {
            if ($request->expectsJson()) {
                return ApiResponse::forbidden('Admin access required.');
            }
            return redirect()->route('admin.login')->withErrors(['email' => 'Admin access required.']);
        }

        return $next($request);
    }
}
