<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function getToken()
    {
        $response = Http::asForm()->post('http://localhost:8000/oauth/token', [
            'grant_type' => 'client_credentials',
            'client_id' => '1',
            'client_secret' => 'Qz9Tqb3QHGCIkc0WA4hmYGTX6rVwlPHOpfwaMxoj',
            'scope' => '*',
        ]);
        
        return $response->json()['access_token'];
    }

    public function prepareToLogin(Request $request)
    {
        try {
            $userId = $request->input('user_id');
            $user = User::find($userId);
            $clientRepository = app('Laravel\Passport\ClientRepository');
            $userClient = $clientRepository->create($userId, $user->name, env('PRINCIPAL_API_URL'));

            $client = new \GuzzleHttp\Client();
            $response = $client->request('POST', env('API_URL').'/apiLogin', [
                'form_params' => [
                    'client_id' => $userClient->id,
                    'client_secret' => $userClient->secret
                ]
            ]);
            $response = json_decode($response->getBody()->getContents());
            return response()->json([
                'api_user_data' => $user,
                'api_access_token' => $response->access_token
            ], 200);
        } catch (\Throwable $th) {
            dd($th);
            //throw $th;
        }
    }

    public function apiLogin(Request $request)
    {
        $response = Http::asForm()->post(env('APP_URL').'/oauth/token', [
            'grant_type' => 'client_credentials',
            'client_id' => $request->input('client_id'),
            'client_secret' => $request->input('client_secret'),
            'scope' => '*'
        ]);
        $response = $response->getBody()->getContents();
        return $response;
    }
}