<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Pemakaian di rute: ->middleware('role:owner') atau 'role:owner,karyawan'.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            return response()->json(
                ['message' => 'Anda tidak berhak mengakses sumber daya ini.'],
                403,
            );
        }

        return $next($request);
    }
}
