<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;


class WebHookService
{
    private const WELCOME_WEBHOOK_URL = 'https://eax.app.n8n.cloud/webhook/laravel-mailing';
    public function sendWelcomeEmail (array $userData):bool {
        try{
           $payload = [
                'type' => 'welcome_new_user',
                'user' => [
                    'name' => $userData['name'],
                    'lastname' => $userData['lastname'],
                    'email' => $userData['email']
                ]    
           ];
           $response = Http::timeout(10)->withHeaders([
               'Content-Type' => 'application/json',
               'API-KEY'=>'tCVAzPWoRfjxYe6weuhV82h7aEuiNa2r'
           ])->post(self::WELCOME_WEBHOOK_URL, $payload);
            if ($response->successful()){
                return true;
            }
            // return false when response is not successful
            return false;
        }
        catch(\Exception $e){
            \Illuminate\Support\Facades\Log::error('Error sending welcome email webhook: ' . $e->getMessage());
            return false;
        }
    }

    public function sendLogginSession(array $sessionData):bool {
       try{
           $payload = [
                'type' => 'login_session',
                'user' =>[
                    'name' => $sessionData['user']['name'],
                    'lastname' => $sessionData['user']['lastname'],
                    'email' => $sessionData['user']['email']
                ],
                'geolocation' => [
                    'country' => $sessionData['geolocation']['country']??'Unknown',
                    'city' => $sessionData['geolocation']['city']??'Unknown',
                ],
           ];
           $response = Http::timeout(10)->withHeaders([
               'Content-Type' => 'application/json',
               'API-KEY'=>'tCVAzPWoRfjxYe6weuhV82h7aEuiNa2r'
           ])->post('https://eax.app.n8n.cloud/webhook/laravel-mailing', $payload);
            if ($response->successful()){
                return true;
            }
            // return false when response is not successful
            return false;
        }
        catch(\Exception $e){
            \Illuminate\Support\Facades\Log::error('Error sending login session webhook: ' . $e->getMessage());
            return false;
        }
        return true;
    }   
}