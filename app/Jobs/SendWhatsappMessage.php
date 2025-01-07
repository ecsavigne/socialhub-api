<?php

namespace App\Jobs;

use App\Http\Controllers\StatusController;
use App\Models\CompanyApi;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Services\Whatsapp\MessageService;
use Exception;
use Illuminate\Support\Facades\Log;

class SendWhatsappMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $companyApi;
    public $api_id;
    public $isGroup;
    public $tries = 1;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(CompanyApi $companyApi, int $api_id, ?bool $isGroup = false, string $queue = 'api_messages')
    {
        $this->companyApi = $companyApi;
        $this->api_id = $api_id;
        $this->isGroup = $isGroup;
        $this->connection = 'redis';
        $this->queue = $queue;
        $this->delay = 1;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {   
        if (!$this->isGroup) {
            (new MessageService())->send($this->companyApi, $this->api_id);
        } else {
            (new MessageService())->sendToGroup($this->companyApi, $this->api_id);
        }
    }

    // General fault handling
    public function failed(Exception $exception)
    {
        $apiMessage = $this->companyApi->apis()->find($this->api_id);
        $apiMessage->update(['status_id' => StatusController::API_FAIL]);
        Log::error("SendWhatsappMessage-Job failed Company: $this->companyApi api_id: $this->api_id ". $exception->getMessage());
    }
}
