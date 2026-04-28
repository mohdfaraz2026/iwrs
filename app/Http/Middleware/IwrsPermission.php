<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class IwrsPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        if (! iwrs_can($permission)) {
            abort(403, 'You do not have permission to access this IWRS module.');
        }

        return $next($request);
    }
}
