<?php

namespace App\Jobs;

use App\Business\ApiBusiness;
use App\Http\Controllers\StatusController;
use App\Models\CompanyApi;
use App\Services\Http\HttpServiceBusiness;
use App\Services\Whatsapp\MessageService;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendWhatsappMessage implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $companyApi;
    public $api_id;
    public $isGroup;
    public $tries = 1;

    public int $uniqueFor = 3600;

    public $checkConnection;

    public function __construct(CompanyApi $companyApi, int $api_id, ?bool $isGroup = false, string $queue = 'send_whatsapp_message', bool $checkConnection = false)
    {
        $this->companyApi = $companyApi;
        $this->api_id = $api_id;
        $this->isGroup = $isGroup;
        $this->checkConnection = $checkConnection;
        $this->connection = 'redis';
        $this->queue = $queue;
        $this->delay = 1;
    }

    public function uniqueId(): string
    {
        return 'send_whatsapp_' . $this->api_id;
    }

    public function handle()
    {
        try {
            $this->companyApi = $this->companyApi->fresh();
            if (!$this->companyApi) {
                Log::error("SendWhatsappMessage-Job: CompanyApi not found for api_id: {$this->api_id}");
                return;
            }
        } catch (\Throwable $e) {
            Log::error("SendWhatsappMessage-Job: Error refreshing CompanyApi for api_id: {$this->api_id}. Error: " . $e->getMessage());
            return;
        }

        $apiMessage = $this->companyApi->apis()->find($this->api_id);
        if (!$apiMessage || (int) $apiMessage->status_id !== StatusController::API_PROCESSING) {
            Log::debug("SendWhatsappMessage-Job: skip api_id {$this->api_id}, status=" . ($apiMessage->status_id ?? 'missing'));
            return;
        }

        // El envío directo no pasa por el isConnected del cron: si el número está caído, devolver a la cola normal
        if ($this->checkConnection && !(new HttpServiceBusiness())->isConnected($this->companyApi)) {
            Log::debug("SendWhatsappMessage-Job: whatsapp {$this->companyApi->whatsapp} unconnected, api_id {$this->api_id} back to queue");
            (new ApiBusiness())->revertMessageToReceived($this->companyApi, $this->api_id);
            return;
        }

        if (!$this->isGroup) {
            (new MessageService())->send($this->companyApi, $this->api_id);
        } else {
            (new MessageService())->sendToGroup($this->companyApi, $this->api_id);
        }
    }

    public function failed(Exception $exception)
    {
        try {
            $companyApi = $this->companyApi instanceof CompanyApi
                ? CompanyApi::find($this->companyApi->id)
                : null;

            if ($companyApi) {
                $companyApi->apis()
                    ->where('id', $this->api_id)
                    ->where('status_id', StatusController::API_PROCESSING)
                    ->update(['status_id' => StatusController::API_FAIL]);
            }

            Log::error('SendWhatsappMessage-Job failed Company: ' . ($companyApi ? $companyApi->company_id : 'unknown') . " api_id: {$this->api_id}. Error: " . $exception->getMessage());
        } catch (\Throwable $e) {
            Log::error('SendWhatsappMessage-Job failed handler error: ' . $e->getMessage() . '. Original error: ' . $exception->getMessage());
        }
    }
}
