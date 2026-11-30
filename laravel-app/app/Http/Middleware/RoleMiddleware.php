<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        if (! $request->user() || $request->user()->role !== $role) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        // Peserta yang statusnya dibatalkan/ditolak setelah login langsung dikeluarkan.
        if ($role === 'peserta' && $request->user()->peserta?->status !== 'terverifikasi') {
            auth()->logout();
            $request->session()->invalidate();
            return redirect()->route('login')->withErrors(['email' => 'Akun Anda tidak aktif. Hubungi admin UPT PPL.']);
        }

        return $next($request);
    }
}
