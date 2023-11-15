<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\LoginRequest;
use App\Repositories\Users\UsersRepository as Repository;


class TokenController extends Controller
{



    public function __construct(Repository $repository)
    {
        $this->repository = $repository;
    }


    public function login(LoginRequest $request)
    {
        $user = $this->repository->findByEmail($request->email)->first();
        $data['message'] = 'Email ou senha inválidos';

        if(! isset($user))
        {
            return response()->json($data);
        }

        if($user->checkPassword($request->password))
        {
            $data['user'] = $user;
            $data['token'] = $user->generateApiToken();
            $data['message'] = 'Ok';
            return response()->json($data);
        }

        return response()->json($data);
    }




    public function register(RegisterRequest $request)
    {
        $user = $this->repository->create($request->all());
        $data['user'] = $user;
        $data['token'] = $user->generateApiToken();
        $data['message'] = 'Ok';

        return response()->json($data);

    }





}
