<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();
        $isApi = $request->is('api/*') || $request->expectsJson();

        if (! $user) {
            if ($isApi) {
                return response()->json(['error' => 'Unauthorized'], 401);
            }

            return redirect()->route('login');
        }

        if ($user->role !== $role) {
            if ($isApi) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            return $user->isAdmin()
                ? redirect()->route('admin.dashboard')
                : redirect()->route('client.dashboard');
        }

        return $next($request);
    }
}
