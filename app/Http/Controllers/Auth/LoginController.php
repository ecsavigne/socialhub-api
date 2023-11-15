<?php

namespace App\Http\Controllers\Auth;

use App\Http\Resources\User\UserResource;
use App\Library\Master;
use App\Models\User;
// use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Exceptions\OAuthServerException;
use Laravel\Passport\Http\Controllers\AccessTokenController;
use Psr\Http\Message\ServerRequestInterface;

class LoginController extends AccessTokenController
{
    public function login(Request $request, ServerRequestInterface $server)
    {
        validator($request->all(), User::loginRules())->validate();
        $User = User
            // ::with('company', 'role', 'status')
            ::where('email', $request->input('email'))
            ->first();
        if ($User) {
            return response()->json([
                'api_user_data' => $User,
                'api_access_token' => $User->createToken('Token Name')->accessToken
            ], 200);
        } else {
            return response()->json([
                'error' => 'invalid_credentials',
                'message' => 'Credencias inválidas.',
                'errors' => [
                    'username' => ['Email incorreto'],
                    'password' => ['Senha incorreta']
                ]
            ], 401);
        }
    }

    public function logout(Request $request)
    {
        $accessToken = $request->user()->token();
        DB::table('oauth_refresh_tokens')
            ->where('access_token_id', $accessToken->id)
            ->delete();
        $accessToken->delete();
        return Master::successResponse();
    }

    public function userAccessToken($id)
    {
        $user = User::find($id);

        return response()->json([
            'api_access_token' => $user->createToken('Token Name')->accessToken
        ], 200);
    }
}
