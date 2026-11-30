<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->must_change_password) {
            return redirect()->route('password.edit')
                ->with('warning', 'Silakan ganti kata sandi awal Anda sebelum melanjutkan.');
        }

        return $next($request);
    }
}
