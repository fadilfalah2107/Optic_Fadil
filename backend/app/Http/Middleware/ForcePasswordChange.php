<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ForcePasswordChange
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && $request->user()->must_change_password) {
            return response()->json([
                'message' => 'Password harus diganti sebelum melanjutkan.',
                'must_change_password' => true,
            ], 403);
        }

        return $next($request);
    }
}
