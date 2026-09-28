<?php

namespace App\Business;

use App\Http\Controllers\StatusController;
use App\Jobs\ProcessApiMessage;
use App\Jobs\ProcessCompanyApi;
use App\Jobs\SendWhatsappMessage;
use App\Models\Api;
use App\Models\Company;
use App\Models\CompanyApi;
use App\Models\CompanyProducts;
use App\Services\Http\HttpServiceBusiness;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ApiBusiness
{
    /** Segundos entre despachos de mensajes de la misma integración (sustituye sleep en worker). */
    public const MESSAGE_DISPATCH_INTERVAL_SECONDS = 20;

    public function processCompanies() {
        $this->releaseStuckProcessingMessages();

        Log::debug('ApiBusiness-processCompanies: cycle started at ' . Carbon::now()->format('Y-m-d H:i:s'));

        $Companies = Company
            ::with('companyApis')
            ->whereHas('companyApis', function ($query) {
                $query
                    ->where('api_contracted', true)
                    ->whereNull('deleted_at');
            })->get()
            ->unique('id');

        foreach ($Companies as $company) {
            if ($this->isPossibleByPlan($company)) {
                Log::debug("Company $company->id has " . $company->companyApis->count() . " companyApis integrated");
                foreach ($company->companyApis as $companyApi) {
                    Log::debug("Company $companyApi->company_id has dispatched the ProcessCompanyApi for $companyApi->id");
                    ProcessCompanyApi::dispatch($companyApi, 'process_company_api');
                }
            } else {
                Log::debug("ApiBusiness-processCompanies: Company $company->id cannot send messages because is not possible by plan");
            }
        }
    }

    public function processCompanyApi(CompanyApi $companyApi) {
        $apiMessages = $companyApi
            ->apis()
            ->whereStatusId(StatusController::API_RECEIVED)
            ->where('updated_at', '>', Carbon::now()->subDays(3))
            ->oldest('updated_at')
            ->take(6)
            ->get();

        $count = $apiMessages->count();
        $messageIds = $apiMessages->pluck('id')->implode(',');
        Log::debug("ApiBusiness-processCompanyApi: Company $companyApi->company_id has taked $count messages for companyApi-id $companyApi->id to be sended. ids=[$messageIds]");

        if (!$count) {
            return;
        }

        $isConnected = (new HttpServiceBusiness())->isConnected($companyApi);
        if (!$isConnected) {
            Log::debug("ApiBusiness-processCompanyApi: Company $companyApi->company_id, CompanyApi $companyApi->id has the whatsapp $companyApi->whatsapp unconnected");
            return;
        }

        foreach ($apiMessages as $index => $apiMessage) {
            if (!$this->claimMessageForProcessing($companyApi, $apiMessage->id)) {
                Log::debug("ApiBusiness-processCompanyApi: skip message $apiMessage->id (already claimed or not RECEIVED)");
                continue;
            }

            $delaySeconds = $index * self::MESSAGE_DISPATCH_INTERVAL_SECONDS;
            Log::debug("ApiBusiness-processCompanyApi: Company $companyApi->company_id integration_id $companyApi->id has dispatched the message $apiMessage->id delay={$delaySeconds}s");

            ProcessApiMessage::dispatch($companyApi, (object) $apiMessage->toArray(), 'process_api_message')
                ->delay(now()->addSeconds($delaySeconds));
        }
    }

    public function processApiMessage(CompanyApi $companyApi, object $Api) {
        try {
            $api = $companyApi->apis()->with('contact')->where('id', $Api->id)->first();

            if (!$api || (int) $api->status_id !== StatusController::API_PROCESSING) {
                Log::debug("ApiBusiness-processApiMessage: skip api {$Api->id}, status=" . ($api->status_id ?? 'missing'));
                return false;
            }

            $isGroup = $api->contact->is_group == true;

            SendWhatsappMessage::dispatch($companyApi, $Api->id, $isGroup, 'send_whatsapp_message');

            return true;
        } catch (\Throwable $tr) {
            Log::debug('Exception in processApiMessage: ' . (string) $tr);
            $this->revertMessageToReceived($Api->id, $companyApi->id);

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

    protected function claimMessageForProcessing(CompanyApi $companyApi, int $apiMessageId): bool
    {
        return Api::query()
            ->where('id', $apiMessageId)
            ->where('integration_id', $companyApi->id)
            ->where('status_id', StatusController::API_RECEIVED)
            ->update(['status_id' => StatusController::API_PROCESSING]) === 1;
    }

    protected function revertMessageToReceived(int $apiMessageId, int $companyApiId): void
    {
        Api::query()
            ->where('id', $apiMessageId)
            ->where('integration_id', $companyApiId)
            ->where('status_id', StatusController::API_PROCESSING)
            ->update(['status_id' => StatusController::API_RECEIVED]);
    }

    protected function releaseStuckProcessingMessages(): void
    {
        $released = Api::query()
            ->where('status_id', StatusController::API_PROCESSING)
            ->where('updated_at', '<', Carbon::now()->subHour())
            ->update(['status_id' => StatusController::API_RECEIVED]);

        if ($released > 0) {
            Log::info("ApiBusiness: released $released stuck API_PROCESSING messages back to RECEIVED");
        }
    }
}
