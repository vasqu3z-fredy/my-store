<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiKeyMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        //Forzar que todas las peticiones espereny retorna un JSON
        $request->headers->set('Accept','application/json');
        $apiKey = $request->header('X-API-Key');
        //obtener la apikey del archivo .env
        $valiApiKey= config('app.api_key');

        if (!$apiKey || $apiKey !== $valiApiKey) {
            return response()->json([
                'error' => 'Unauthorized',
                'message' => 'Invalid or mising API KEY'], 401);    
        }
        //SI TODO ESTA BIEN PASA A LA API
        return $next($request);
    }
}
