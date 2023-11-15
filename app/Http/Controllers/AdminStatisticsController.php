<?php

namespace App\Http\Controllers;

use App\Models\Api;
use App\Models\CompaniesBlings;
use App\Models\Company;
use App\Models\CompanyApi;
use App\Models\Sales;
use Illuminate\Http\Request;

class AdminStatisticsController extends Controller {
    public function companiesApisIntegrationsStatistics(Request $request) {
        return CompanyApi::selectRaw('company_id, count(*) as cnt')->groupBy('company_id')->get();
    }

    public function companiesApisMessagesStatistics(Request $request) {
        $input = $request->all();
        $status_id = $input['status_id'] ?? 0;
        $created_at = isset($input['created']) ? json_decode($input['created']) : 0;
        $updated_at = isset($input['updated']) ? json_decode($input['updated']) : 0;
        
        $Companies = Company::all();
        $sales = new Api();
        $resp = [];
        foreach ($Companies as $Company) {
            $sales::setGlobalTable($Company->id);
            $resp["$Company->id"] = $sales
                ->selectRaw('count(*) as cnt')
                ->where(function($query) use ($status_id) {
                    if ($status_id) {
                        $query->where('status_id', $status_id);
                    }})
                ->where(function($query) use ($created_at){
                    if ($created_at) {
                        $query->whereBetween('created_at', $created_at);
                    }})
                ->where(function($query) use ($updated_at){
                    if ($updated_at) {
                        $query->whereBetween('updated_at', $updated_at);
                    }})
                ->get()
                [0]->cnt;
        }
        return $resp;
    }

    public function modulesnewIsOnline(Request $request) {
        return response("true", 200);
    }
}
