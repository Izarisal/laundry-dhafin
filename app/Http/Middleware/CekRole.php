<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pembatasan hak akses berdasarkan kolom `role` pada tabel users.
 * Pemakaian di route: ->middleware('role:admin') atau 'role:admin,pelanggan'
 */
class CekRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        // Role tidak cocok: arahkan ke halaman milik role-nya sendiri (bukan 403 kosong).
        if (! in_array($user->role, $roles, true)) {
            return redirect()->route($user->homeRoute())
                ->with('error', 'Halaman itu bukan untuk akun Anda, jadi kami arahkan ke halaman Anda.');
        }

        return $next($request);
    }
}
