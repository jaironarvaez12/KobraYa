<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureUsuarioActivo
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->activo !== 'NO') {
            return $next($request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $mensaje = 'Usuario suspendido. Contacta al administrador de tu empresa.';

        return $request->expectsJson()
            ? response()->json(['message' => $mensaje], 403)
            : redirect()->route('login')->with('message', $mensaje);
    }
}
