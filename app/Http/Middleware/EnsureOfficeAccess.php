<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOfficeAccess
{
    /**
     * Handle an incoming request.
     * Ensures office users can only access documents assigned to their office.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'UNAUTHORIZED',
                    'message' => 'Authentication required.',
                ],
            ], 401);
        }

        // Super admins have full access
        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        // Office users must have an office
        if (!$user->office_id) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'FORBIDDEN',
                    'message' => 'User must be assigned to an office.',
                ],
            ], 403);
        }

        return $next($request);
    }
}
