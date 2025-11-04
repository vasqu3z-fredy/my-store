<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
class ManagerMiddleware
{
    /**
     * Para permirtir ingresar permisosn solo si tiene rol Manager en tabla users.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        //verificar que el usuario este autenticado (debe pasar por el JWTaUTH)
        if (!$request->has('role')) {
            return response()->json([
                'success' => false,
                'message' => 'Unautorization invalid'
               

            ], 401);

        }

        //VERIFICAIR QUE EL USUARIO TENGO EL ROL DE MANAGER
        if (!$request->input('role') !== "manager") {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden Manager role Required',
                'data'=>$request->all()
            ], 403);
        }
        return $next($request);

    }
}
