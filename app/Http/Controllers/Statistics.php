<?php

namespace App\Http\Controllers;

use App\Models\CompaniesBlings;
use App\Models\Company;
use App\Models\CompanyApi;
use Illuminate\Http\Request;

class Statistics extends Controller
{
    public function index(Request $request)
    {
        $input = $request->all();
        $resp = [];
        $company = Company::find($input['company_id']);
        if ($company) {
            $companyApis = CompanyApi
                ::whereCompanyId($input['company_id'])
                ->get()
                ->each(function ($item) use ($input) {
                    $item->statistics = $item->apisStatistics($input['start_date'], $input['end_date']);
                });
            $resp = [
                'company' => $company,
                'companies_apis' => $companyApis
            ];
            return response()->json($resp, 200);
        } else {
            return null;
        }
    }
}
