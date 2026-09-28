<?php

namespace App\Http\Controllers;

use App\Models\CompanyApi;
use App\Repositories\CompanyApi\CompanyApiRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CompanyApiController extends Controller
{
    private $companyApiRepository;

    public function __construct(CompanyApiRepository $companyApiRepository)
    {
        $this->companyApiRepository = $companyApiRepository;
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
            $companiesApi = $this->companyApiRepository->getCompaniesApi($input);

            return response()->json($companiesApi, 200);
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
            $companyApi = CompanyApi::withTrashed()->where('company_id', $request->company_id)->where('whatsapp', $request->whatsapp)->first();

            if (!$companyApi) {
                $companyApi = $this->companyApiRepository->create($input);
            } else {
                $companyApi->restore();
                $companyApi->update($input);
            }

            return response()->json($companyApi, 200);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 509);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\CompanyApi  $companyApi
     * @return \Illuminate\Http\Response
     */
    public function show(CompanyApi $companyApi)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\CompanyApi  $companyApi
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $input = $request->all();
        $companyApi = $this->companyApiRepository->find($id);
        $companyApi = $this->companyApiRepository->update($input, $id);
        Log::debug("MONITORING-LOG CompanyController-update -> company $companyApi->company_id delete integration: ", [$companyApi]);
        return response()->json($companyApi, 200);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\CompanyApi  $companyApi
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $company = $this->companyApiRepository->find($id);
        $company->forceDelete();
        Log::debug("MONITORING-LOG CompanyController-destroy -> company $company->company_id delete integration: ", [$company]);
        return response('Integração deletada com sucesso', 200);
    }

    public function updateIntegrationWhtasapp(Request $request)
    {
        $whatsapp = $request->newWhatsapp;
        $api_tunnel = $request->api_tunnel;
        Log::debug("MONITORING-LOG CompanyController-updateIntegrationWhtasapp -> company $request->companyId data: ", [$request->all()]);
        try {
            CompanyApi::where('whatsapp', $request->oldWhatsapp)->update([
                    'whatsapp' => $whatsapp,
                    'api_tunnel' => $api_tunnel
                ]);
            return response()->json('Whatsapp of Integrations successfully updated', 200);
        } catch (\Throwable $th) {
            Log::debug((string)$th);
            return response()->json('Failure when updating WhatsApp integration', 509);
        }

    }
}
