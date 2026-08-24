<?php

namespace App\Http\Middleware;

use App\Models\AdminAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $roles = $roles ?: [AdminAccess::ROLE_SUPERADMIN];

        if (!$request->user() || !$request->user()->hasAdminRole($roles)) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}
