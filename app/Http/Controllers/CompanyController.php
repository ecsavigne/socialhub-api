<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\CompanyApi;
use App\Models\User;
use App\Repositories\Company\CompanyRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CompanyController extends Controller
{
    /** @var  CompanyRepository */
    private $companyRepository;

    public function __construct(CompanyRepository $companyRepository)
    {
        $this->companyRepository = $companyRepository;        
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
            $companies = $this->companyRepository->getCompanies($input);

            return response($companies, 200);
        } catch (\Throwable $th) {
            return response($th->getMessage(), 509);
        }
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
            $input = $request->all();
            $company = Company::withTrashed()->whereId($input[0]['id'])->first();
            if (!$company) {
                $company = $this->companyRepository->create($input[0]);
                // $this->companyRepository->createWatchdogTable($input[0]['id']);
            } else {
                $company->restore();
                $company->update($input[0]);
            }

            // También en la rama de restore: la empresa puede existir sin tabla (creada por createCompanyInModule)
            $this->companyRepository->createApisTable($input[0]['id']);
    
            return response()->json($company, 200);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 509);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Company  $company
     * @return \Illuminate\Http\Response
     */
    public function show(Company $company)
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
        $input = $request->all();
        // Log::debug("MONITORING-LOG CompanyController-update -> company $id data: ", [$input]);
        $company = $this->companyRepository->find($id);
        $company = $this->companyRepository->update($input, $id);

        return response()->json($company, 200);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Company  $company
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $company = $this->companyRepository->find($id);
        $company->forceDelete();
        
        return response('Empresa deletada com sucesso', 200);
    }

    public function deleteFullCompany(Request $request)
    {
        try {
            $input = $request->all();
            $companyId = $input['companyId'];
            $this->companyRepository->deleteFullCompany($companyId);

            return response()->json('Empresa deletada com sucesso', 200);
        } catch (\Throwable $th) {
            return response($th->getMessage(), 509);
        }
    }

    public function archiveFullCompany(Request $request)
    {
        try {
            CompanyApi::whereCompanyId($request->company_id)->whereWhatsapp($request->whatsapp)->delete();
            if (!CompanyApi::whereCompanyId($request->company_id)->exists()) {
                Company::whereId($request->company_id)->delete();
            }
            return response()->json(['message' => 'Empresa desabilitada com sucesso'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => $th->getMessage()], 509);
        }
    }
}
