<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Student
{
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check() && auth()->user()->role === 'student') {
            return $next($request);
        }
        return $request->expectsJson() ? response()->json(['message' => 'Forbidden'], 403) : redirect(route('login'));
    }
}
