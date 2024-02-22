<?php

namespace App\Business;

use App\Http\Controllers\StatusController;
use App\Jobs\ProcessApiMessage;
use App\Jobs\ProcessCompanyApi;
use App\Jobs\ProcessCompanyNextObjects;
use App\Jobs\SendWhatsappMessage;
use App\Models\Api;
use App\Models\Company;
use App\Models\Contact;
use App\Models\CompanyApi;
use Illuminate\Database\Eloquent\Collection;
use App\Jobs\SendWhatsAppMsg;
use App\Jobs\TestJob;
use App\Models\CompanyProducts;
use App\Services\Http\HttpServiceBusiness;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ApiBusiness
{
    public function processCompanies() {
        Log::debug("\n\n\n\n\n\n------------------------------------".Carbon::now()->format('Y-m-d H:i:s'). "-------------------------------------");
        $Companies = Company
            ::with('companyApis')
            ->whereHas('companyApis', function ($query) {
                $query
                    ->where('api_contracted', true)
                    ->whereNull('deleted_at');
            })->get();
        
        foreach($Companies as $company) {
            if ($this->isPossibleByPlan($company)) {
                Log::debug("Company $company->id has " . $company->companyApis->count() . " companyApis integrated");
                foreach ($company->companyApis as $companyApi) {
                    Log::debug("Company $companyApi->company_id has dispatched the ProcessCompanyApi for $companyApi->id");
                    ProcessCompanyApi::dispatch($companyApi, "process_company_api");
                    // $this->processCompanyApi($companyApi);
                }
            } else {
                Log::debug("ApiBusiness-processCompanies: Company $company->id cannot send messages because is not possible by plan");
            }
        }
    }
    
    public function processCompanyApi(CompanyApi $companyApi) {
        // 1. take 6 messages from company table
        $apiMessages = $companyApi
            ->apis()
            ->whereStatusId(StatusController::API_RECEIVED)
            ->where('updated_at', '>', Carbon::now()->subDays(3))
            ->oldest('updated_at')
            ->take(6)
            ->get();
            
        // 2. paralelize message processing
        $count = $apiMessages->count();
        Log::debug("ApiBusiness-processCompanyApi: Company $companyApi->company_id has taked $count messages for companyApi-id $companyApi->id to be sended", [$apiMessages]);
        if ($count) {
            $isConnected = (new HttpServiceBusiness())->isConnected($companyApi);
            if ($isConnected) {
                foreach($apiMessages as $apiMessage) {
                    Log::debug("ApiBusiness-processCompanyApi: Company $companyApi->company_id has dispatched the message $apiMessage->id");
                    ProcessApiMessage::dispatch($companyApi, (Object) $apiMessage->toArray(), "process_api_message");
                    sleep(5);
                }
            } else {
                Log::debug("ApiBusiness-processCompanyApi: Company $companyApi->company_id, CompanyApi $companyApi->id has the whatsapp $companyApi->whatsapp unconnected");
            }
        }
    }

    public function processApiMessage(CompanyApi $companyApi, Object $Api) {
        try {
            $api = $companyApi->apis()->with('contact')->where('id', $Api->id)->first();
            $isGroup = $api->contact->is_group == true;

            SendWhatsappMessage::dispatch($companyApi, $Api->id, $isGroup, 'send_whatsapp_message');
            return true;
        } catch (\Throwable $tr) {
            Log::debug("Exception in processApiMessage: " . (string)$tr);
            return false;
        }
    }

    public function isPossibleByPlan($company): bool {
        $ammount = $company->ammountMessagesSendedOnMonth();
        $plan = CompanyProducts::whereCompanyId($company->id)->first();
        
        if (!$plan) {
            return false;
        }

        $planQuantity = $plan->quantity;
        return $ammount < $planQuantity;
    }
}
