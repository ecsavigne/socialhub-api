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
        $api_contracted = ($input['api_contracted']) ?? 0;
        $with = (isset($input['with'])) ? json_decode($input['with']) : ['company'];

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
            //$Contacts = CompaniesBlings::with(['status', 'origin', 'latestAttendant.attendant.user'])
            $companiesApi = $this->with($with)
            ->where('company_id', $input['company_id'])
            ->where(function($query) use ($filter){
                if ($filter) {
                    $query->where('id', 'like', "%$filter%");
                    $query->orWhere('name', 'like', "%$filter%");
                    $query->orWhere('api_token', 'like', "%$filter%");
                    $query->orWhere('whatsapp', 'like', "%$filter%");
                    $query->orWhere('api_tunnel', 'like', "%$filter%");                  
                }})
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
            ->paginate(10);
            
        return $companiesApi;
    }

    public function model() {
        return CompanyApi::class;
    }
}

