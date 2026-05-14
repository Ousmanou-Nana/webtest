<?php


namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsTeacher
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isTeacher()) {
            return response()->json(['message' => 'Accès refusé. Réservé aux enseignants.'], 403);
        }

        return $next($request);
    }
}
