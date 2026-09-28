<?php

namespace App\Http\Controllers;

use App\Models\CompanyProducts;
use App\Models\Company;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;

class CompanyProductsController extends Controller
{
    public function index()
    {
        $User = auth()->guard('api')->user();
        $resp = CompanyProducts::where('company_id', $User->company_id)->first();
        return $resp->toJson();
    }

    public function createCompanyProducts(Request $request)
    {
        $input = $request->all();
        $resp = CompanyProducts::create($input);
        return $resp->toJson();
    }

    public function deleteCompanyProducts(Request $request)
    {
        $input = $request->all();
        $resp = CompanyProducts::where('company_id', $input['company_id'])->delete();
        return $resp;
    }

    public function getProductStatistics($id) {
        $User = auth()->guard('api')->user();
        Log::debug("MONITORING-LOG CompanyProductsController-getProductStatistics -> user $User->id -> company $User->company_id");
        $company = Company::find($id);
        $ammount = $company->ammountMessagesSendedOnMonth();
        $companyProducts = CompanyProducts::whereCompanyId($company->id)->first();
        Log::debug("MONITORING-LOG CompanyProductsController-getProductStatistics -> companyProducts", [$companyProducts]);
        $plan = $companyProducts->quantity;
        return response()->json(['data' => [
                'quantity' => $plan,
                'consumed' => $ammount
            ]], 200);
    }
}
