<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = auth()->user();

        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        if (!in_array($user->role->value, $roles)) {
            return response()->json(['success' => false, 'message' => 'Insufficient permissions'], 403);
        }

        return $next($request);
    }
}
