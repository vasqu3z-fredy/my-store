<?php
namespace App\Services;
use ErrorException;
use Exception;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;


class JWTService {
    private string $secreteKey;
    private string $refreshSecreteKey;
    private string $algorithm='HS256';

    public function __construct()
    {
        $this->secreteKey = config('app.key');
        $this->refreshSecreteKey = config('app.key').'_refresh';
    }

    public function generateAccessToken(array  $payload, int $expiresIn = 3600) : string
    {
        $issuedAt = time();
        $expirationTime = $issuedAt + $expiresIn;

        $tokenPayload = array_merge($payload, [
            'iat' => $issuedAt,
            'exp' => $expirationTime,
            'type' => 'access_token'
        ]);

        return JWT::encode($tokenPayload, $this->secreteKey, $this->algorithm);        
    }
    

    public function generateRefreshToken (array $payload, int $expiresIn = 604800) : string
    {
        $issuedAt = time();
        $expirationTime = $issuedAt + $expiresIn;

        $tokenPayload = array_merge($payload, [
            'iat' => $issuedAt,
            'exp' => $expirationTime,
            'type' => 'refresh_token'
        ]);

        return JWT::encode($tokenPayload, $this->refreshSecreteKey, $this->algorithm);        
    }
    //gerear ambos tipos de token
    public function generateTokenPair(array $payload){
        return [
            'access_token' => $this->generateAccessToken($payload),
            'refresh_token' => $this->generateRefreshToken($payload)
        ];
    }
    //decodificar access token
    public function decodeAccessToken(string $token){
        try{
            $decoded = JWT::decode($token, new Key($this->secreteKey, $this->algorithm));
            return (array) $decoded;
        } catch (Exception $e) {
            throw new Exception('Invalid access token: ' . $e->getMessage());
        }
    }

    //decodificar refresh token
    public function decodeRefreshToken(string $token){
        try{
            $decoded = JWT::decode($token, new Key($this->refreshSecreteKey, $this->algorithm));
            return (array) $decoded;
        } catch (Exception $e) {
            throw new Exception('Invalid refresh token: ' . $e->getMessage());
        }
    }
    
}   