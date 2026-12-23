<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Dipasang SETELAH auth.token: hanya akun dengan role admin yang boleh membuka halaman /admin/*.
// (Node sudah menolak data admin untuk non-admin, ini mencegah pelanggan membuka halamannya.)
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (session('user_role') !== 'admin') {
            return redirect()->route('user.home')->with('error', 'Halaman ini khusus admin.');
        }

        return $next($request);
    }
}