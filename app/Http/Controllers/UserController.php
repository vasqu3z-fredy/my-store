<?php
 
namespace App\Http\Controllers;
 
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\User as UserModel;
use Illuminate\Support\Facades\Hash;
use App\Services\JWTService;
 
class UserController extends Controller
{
    public function register(Request $request){
        // Validar los datos de entrada
        $validator = Validator::make($request->all(),[
            'name' => 'required|string|max:100|min:3',
            'lastname' => 'required|string|max:100|min:3',
            'email' => 'required|email|max:100|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role'=>'sometimes|in:manager,user'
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
 
            //Generar token jwt
            $tokenPayload= [
                'user_id'=>$user->id,
                'email'=>$user->email,
                'role'=>$user->role
            ];

            $tokens=$jwtService->generateTokenPair($tokenPayload);

            return response()->json([
                'status' => 'success',
                'message' => 'Login successful',
                'data' => $tokens
            ], 200);

        } catch (\Exception $e){
            return response()->json([
                'status' => 'database_error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}