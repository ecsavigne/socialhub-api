<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Repositories\Users\UserRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class UserController extends Controller
{
    private $userRepository;

    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        try {
            $input = $request->all();
            $users = $this->userRepository->getCompanies($input);

            return response($users, 200);
        } catch (\Throwable $th) {
            return response($th->getMessage(), 509);
        }
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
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
        try {
            $users = $request->all();
            foreach ($users[0] as $user) {
                $user_exist = User::where('email', $user['email'])->first();
                if ($user_exist && $user_exist->company_id != $user['company_id']) {
                    $user_exist->delete();
                    DB::statement('SET FOREIGN_KEY_CHECKS=0;');
                    $this->userRepository->create($user);
                    DB::statement('SET FOREIGN_KEY_CHECKS=1;');
                } else {
                    if (!$user_exist){
                        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
                        $this->userRepository->create($user);
                        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
                    }
                }
            }

            return response()->json('true', 200);
        } catch (\Throwable $th) {
            return response($th->getMessage(), 509);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Company  $company
     * @return \Illuminate\Http\Response
     */
    public function show(Request $request)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Company  $company
     * @return \Illuminate\Http\Response
     */
    public function edit(Request $request)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Company  $company
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $user = $this->userRepository->find($id);
        $user = $this->userRepository->update($request->all(), $id);
        return response()->json($user);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Company  $company
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $user = $this->userRepository->find($id);
        $this->userRepository->delete($id);

        return response('Usuário eliminado com sucesso', 200);
    }

    public function createUserFromManager(Request $request)
    {
        $input = $request->all();
        $user = $this->userRepository->createUserFromManager($input);
        
        return response()->json($user);
    }
}
