<?php

namespace App\Repositories\Users;
use App\Models\User;
use Prettus\Repository\Eloquent\BaseRepository;

class UserRepository extends BaseRepository
{
    public function getCompanies($input)
    {
        $filter = ($input['filter']) ?? "";
        $with = (isset($input['with'])) ? json_decode($input['with']) : [];

        $company_id = ($input['company_id']) ?? null;

        $betweenCreated = isset($input['created']) ? json_decode($input['created']) : null;
        $betweenUpdated = isset($input['updated']) ? json_decode($input['updated']) : null;
        $dates = [
            'created' => [
                'begin' => $betweenCreated[0] ?? now()->startOfYear(),
                'end' => $betweenCreated[1] ?? now()->endOfYear(),
            ],
            'updated' => [
                'begin' => $betweenUpdated[0] ?? now()->startOfYear(),
                'end' => $betweenUpdated[1] ?? now()->endOfYear(),
            ]
        ];

        $users = $this->with($with)
            ->where(function($query) use ($company_id){
                if ($company_id) {
                    $query->where('company_id', $company_id);
                }
            })
            ->where(function($query) use ($filter){
                if ($filter) {
                    $query->orWhere('whatsapp', 'like', "%$filter%");
                    $query->orWhere('api_tunnel', 'like', "%$filter%");
                }})
            ->where(function($query) use ($betweenCreated, $dates){
                if ($betweenCreated) {
                    $query->whereBetween('created_at', [$dates['created']['begin'], $dates['created']['end']]);
                }})
            ->where(function($query) use ($betweenUpdated, $dates){
                if ($betweenUpdated) {
                    $query->whereBetween('updated_at', [$dates['updated']['begin'], $dates['updated']['end']]);
                }})
            ->paginate(10);

        return $users;
    }

    public function createUserFromManager($input)
    {
        $user = $this->create($input);
        return $user;
    }

    public function model()
    {
        return User::class;
    }
}
