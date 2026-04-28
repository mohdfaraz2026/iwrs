<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminLoggedIn
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return redirect(admin_route_path('login'));
        }

        return $next($request);
    }
}
