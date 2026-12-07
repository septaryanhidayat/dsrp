<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Akses tidak diizinkan.'], 403)
                : abort(403, 'Akun tidak aktif atau belum terautentikasi.');
        }

        if ($roles !== [] && ! in_array($user->role, $roles, true)) {
            if (in_array('pembina', $roles, true) && $user->isPembina()) {
                return $next($request);
            }

            return $request->expectsJson()
                ? response()->json(['message' => 'Peran akun Anda tidak memiliki izin untuk aksi ini.'], 403)
                : abort(403, 'Anda tidak memiliki hak akses ke halaman ini.');
        }

        return $next($request);
    }
}
