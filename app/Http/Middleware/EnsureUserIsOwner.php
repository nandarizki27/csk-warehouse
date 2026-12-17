<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hanya Owner (branch_name NULL & is_active = 1) yang boleh mengakses sistem gudang.
 * Akun kasir cabang otomatis di-logout dan ditolak.
 */
class EnsureUserIsOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isOwner()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Akun ini tidak memiliki akses ke sistem gudang.',
            ]);
        }

        return $next($request);
    }
}
