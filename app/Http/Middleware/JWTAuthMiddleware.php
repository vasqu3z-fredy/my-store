<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Exception;
class JWTAuthMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */

    protected $jwtService;

    //constructor to inject JWTService
    public function __construct(\App\Services\JWTService $jwtService)
    {
        $this->jwtService = $jwtService;
    }


    public function handle(Request $request, Closure $next): Response
    {
        //obtener el token del header Authorization
        $authHeader = $request->header('Authorization');
        if (!$authHeader || !str_starts_with( $authHeader, 'Bearer ')) {
            return response()->json([
                'status' => 'error_not_authorized',
                'message' => 'Authorization token not found'
            ], 401);
        }
        
        //extraer y validar el token
        $token= substr($authHeader, strlen('Bearer '));  ;
        
        try{
            //decodificar el token
            $decoded = $this->jwtService->decodeAccessToken($token);
            
            //verificar que el token sea de tipo access_token
            if($decoded['type'] !== 'access_token'){
                return response()->json([
                    'status' => 'error_invalid_token_type',
                    'message' => 'Invalid token type'
                ], 401);
            }
            //agregar los datos del usuario
            $request->merge([
                'auth_user_id' => $decoded['user_id'],
                'email' => $decoded['email'],
                'role' => $decoded['role'],
            ]);

            return $next($request);
            
        }catch(Exception $e){
            return response()->json([
                'status' => 'error_invalid_token',
                'message' => 'Invalid token: '.$e->getMessage()
            ], 401);
        }

    }


}
