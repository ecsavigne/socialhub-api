<?php

namespace App\Repositories\CompanyApi;
use App\Models\Company;
use App\Models\CompanyApi;
use App\Repositories\Api\ApiRepository;
use App\Repositories\Watchdog\WatchdogRepository;
use Prettus\Repository\Eloquent\BaseRepository;

class CompanyApiRepository extends BaseRepository
{
    public function getCompaniesApi($input)
    {
        $filter = ($input['filter']) ?? "";
        $with = (isset($input['with'])) ? json_decode($input['with']) : ['company'];
        
        $orderBy = $input['orderBy'] ?? 'id';
        $orderMode = $input['orderMode'] ?? 'desc';
        $perPage = $input['perPage'] ?? 20;

        $id = $input['id'] ?? 0;
        $company_id = $input['company_id'] ?? 0;

        $api_contracted = ($input['api_contracted']) ?? 0;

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

        $companiesApi = $this->model()
            ::with($with)
            ->where(function($query) use ($filter){
                if ($filter) {
                    $query->Where('name', 'like', "%$filter%");
                    $query->orWhere('api_token', 'like', "%$filter%");
                    $query->orWhere('whatsapp', 'like', "%$filter%");
                }})
            ->where(function($query) use ($id){
                if($id) {
                    $query->where('id', $id);
                }
            })
            ->where(function($query) use ($company_id){
                if($company_id) {
                    $query->where('company_id', $company_id);
                }
            })
            ->where(function($query) use ($api_contracted){
                if ($api_contracted) {
                  $query->where('api_contracted', $api_contracted);
                }})
            ->where(function($query) use ($betweenCreated, $dates){
                if ($betweenCreated) {
                  $query->whereBetween('created_at', [$dates['created']['begin'], $dates['created']['end']]);
                }})
            ->where(function($query) use ($betweenUpdated, $dates){
                if ($betweenUpdated) {
                  $query->whereBetween('updated_at', [$dates['updated']['begin'], $dates['updated']['end']]);
                }})
            ->orderBy($orderBy, $orderMode)
            ->Paginate($perPage);
            
        return $companiesApi;
    }

    public function model() {
        return CompanyApi::class;
    }
}

