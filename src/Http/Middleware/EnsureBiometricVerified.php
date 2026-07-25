<?php

namespace Sandip\Biometric\Native\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Sandip\Biometric\Native\Facades\Biometrics;
use Symfony\Component\HttpFoundation\Response;

class EnsureBiometricVerified
{
    public function handle(Request $request, Closure $next, ?string $redirectRouteName = null): Response
    {
        if (! Biometrics::isUnlocked()) {
            return redirect($redirectRouteName ? route($redirectRouteName) : url('/'));
        }

        return $next($request);
    }
}
