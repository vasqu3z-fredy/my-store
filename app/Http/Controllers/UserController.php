<?php
 
namespace App\Http\Controllers;
 
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\User as UserModel;
use Illuminate\Support\Facades\Hash;
use App\Services\JWTService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use App\Models\Session;
use App\Services\WebHookService;
       
 
class UserController extends Controller
{
   private function getGeolocation($ipAddress){
        try{
           $response = Http::timeout(5)->get("https://api.ipquery.io/{$ipAddress}");
 
           if($response->successful()){
            $data = $response->json();
            return [
                'country' => $data['location']['country'] ?? null,
                'city' => $data['location']['city'] ?? null,
                'latitude' => $data['location']['latitude'] ?? null,
                'longitude' => $data['location']['longitude'] ?? null
            ];
           }
        }
        catch(\Exception $e){
            Log::warning('Error al obtener la geolocalizacion: ' . $e->getMessage());
        }
 
        /* return [
            'country' => null,
            'city' => null,
            'latitude' => null,
            'longitude' => null
        ]; */
    } 

    public function register(Request $request){
        // Validar los datos de entrada
        $validator = Validator::make($request->all(),[
            'name' => 'required|string|max:100|min:3',
            'lastname' => 'required|string|max:100|min:3',
            'email' => 'required|email|max:100|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role'=>'sometimes|in:manager,user',
            'ip_public'=>'required|ip'
        ]);
 
        if ($validator->fails()){
            return response()->json([
                'status' => 'validation_error',
                'message' => $validator->errors()
            ], 422);
        }
 
        try{
            $user = UserModel::create([
                'name' => $request->name,
                'lastname' => $request->lastname,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => $request->role ?? 'user',
                'is_active' => true,
                'login_attempts' => 0,
            ]);
 
            //enviar webhook de bienvenida
            $webHookService = new WebHookService();
            $webHookService->sendWelcomeEmail([
                'type'=>'welcome_new_user',
                'user'=>[
                    'name' => $request->name,
                    'lastname' => $request->lastname,
                    'email' => $request->email
                ]

            ]);

            //retorno de exito 
            return response()->json([
                'status' => 'success',
                'message' => 'User created successfully',
                'data' => $user
            ], 201);
        } catch (\Exception $e){
            return response()->json([
                'status' => 'database_error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function login(Request $request, jwtService $jwtService){
        // Validar los datos de entrada
        $validator = Validator::make($request->all(),[
            'email' => 'required|email|max:100',
            'password' => 'required|string|min:8'
        ]);
 
        if ($validator->fails()){
            return response()->json([
                'status' => 'validation_error',
                'message' => $validator->errors()
            ], 422);
        }
 
        try{
            $user = UserModel::where('email', $request->email)->first();
 
            if (!$user || !Hash::check($request->password, $user->password)){
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invalid credentials'
                ], 401);
            }
         //verificar si el usuario está activo
            if (!$user->is_active){
                return response()->json([
                    'status' => 'error',
                    'message' => 'User account is inactive'
                ], 403);
            }
        //veriricar si la cuenta esta bloqueada por intentos fallidos
            if ($user->login_attempts >= 5){
                return response()->json([
                    'status' => 'error',
                    'message' => 'User account is locked due to too many failed login attempts'
                ], 403);
            }

            //verficar la contraseña
            if (!Hash::check($request->password, $user->password)){
                $user->increment('login_attempts');
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invalid credentials',
                    'attempts_remaining' => max (0,5 - $user->login_attempts)   
                ], 401);
            }


            // Reset login attempts on successful login
            $user->login_attempts = 0;
            $user->last_login = now();
            $user->save();
 
            //Registrar sesion con localizacion
            $ipAddress = $request->ip_public;
            $geoData = $this->getGeolocation($ipAddress);
            //Registrar en la base de datos la sesion en la tabla sessions (no implementado aqui)
            Session::create([
                'user_id' => $user->id,
                'ip_address' => $ipAddress,
                'country' => $geoData['country'] ?? null,
                'city' => $geoData['city'] ?? null,
                'latitude' => $geoData['latitude'] ?? null,
                'longitude' => $geoData['longitude'] ?? null,
                'login_at' => now()
            ]);

            //Generar token jwt
            $tokenPayload= [
                'user_id'=>$user->id,
                'email'=>$user->email,
                'role'=>$user->role
            ];

            $tokens=$jwtService->generateTokenPair($tokenPayload);

            //enviar webhook de session de login
            $webHookService = new WebHookService();
            $webHookService->sendLogginSession([
                'type'=>'login_session',
                'user'=>[
                    'name' => $user->name,
                    'lastname' => $user->lastname,
                    'email' => $user->email
                ],
                'geolocation'=>[
                    'country'=>$geoData['country'] ?? 'Unknown',
                    'city'=>$geoData['city'] ?? 'Unknown',
                ]
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Login successful',
                'data' => $tokens,
                'geodata' => $geoData
            ], 200);

        } catch (\Exception $e){
            return response()->json([
                'status' => 'database_error',
                'message' => $e->getMessage()
            ], 500);
        }
    }


    public function getUserById(Request $request, $id){
        try{
            //buscar el usuario por id
            $user = UserModel::with('sessions')->find($id);
            //se verifica que exista el usuario
            if (!$user){
                return response()->json([
                    'status' => 'error',
                    'message' => 'User not found'
                ], 404);
            }
            //retorno de la informacion del usuario
            return response()->json([
                'status' => 'success',
                'data' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'lastname' => $user->lastname,
                    'email' => $user->email,
                    'role' => $user->role,
                    'is_active' => $user->is_active,
                    'created_at' => $user->created_at,
                    'updated_at' => $user->updated_at,
                    'session'=>$user->sessions->map(function($session){
                        return [
                            'id'=>$session->id,
                            'ip_address'=>$session->ip_address,
                            'country'=>$session->country,
                            'city'=>$session->city,
                            'latitude'=>$session->latitude,
                            'longitude'=>$session->longitude,
                            'login_at'=>$session->login_at,
                            'logout_at'=>$session->logout_at
                        ];
                    })
                ]
            ], 200);
        } catch (\Exception $e){
            return response()->json([
                'status' => 'database_error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
