<?php

namespace App\Http\Controllers;

use App\Models\CompanyProducts;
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
}
