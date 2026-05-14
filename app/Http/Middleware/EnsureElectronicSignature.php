<?php

namespace App\Http\Middleware;

use App\Support\Part11\ElectronicSignature;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureElectronicSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->runningUnitTests() || $request->isMethodSafe() || ! Auth::check()) {
            return $next($request);
        }

        if ($request->is('logout') || $request->is(admin_prefix().'/logout')) {
            return $next($request);
        }

        ElectronicSignature::verify($request, Auth::user());

        return $next($request);
    }
}
