<?php

namespace App\Http\Controllers;

use App\Models\Roles;
use App\Models\TemporaryTokens;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TemporaryTokensController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $token = Str::random(64);
        $temporaryToken = TemporaryTokens::create([
            'company_id' => $request->companyId,
            'api_token' => $token
        ]);

        return response()->json($temporaryToken, 200);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Roles  $roles
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Roles  $roles
     * @return \Illuminate\Http\Response
     */
    public function destroy()
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Roles  $roles
     * @return \Illuminate\Http\Response
     */
    public function checkToken(Request $request)
    {
        $checkToken = TemporaryTokens
            ::where([
                'api_token' => $request->token,
                'company_id' => $request->companyId])
            ->first();
        if ($checkToken) {
            $checkToken->delete();
            return response()->json(['message' => 'token válido'], 200);
        } else {
            return response()->json(['message' => 'token inválido'], 419);
        }
    }
}
