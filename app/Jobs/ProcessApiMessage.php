<?php

namespace App\Jobs;

use App\Business\ApiBusiness;
use App\Models\CompanyApi;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessApiMessage implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $companyApi;
    public $apiMessage;

    public int $uniqueFor = 3600;

    protected string $jobId;

    public function __construct(CompanyApi $companyApi, object $apiMessage, $queue)
    {
        $this->jobId = "{$companyApi->company_id}_{$apiMessage->id}";
        $this->apiMessage = $apiMessage;
        $this->companyApi = $companyApi;
        $this->connection = 'redis';
        $this->queue = $queue;
    }

    public function uniqueId(): string
    {
        return 'process_api_message_' . $this->jobId;
    }

    public function handle()
    {
        $this->companyApi = $this->companyApi instanceof CompanyApi
            ? CompanyApi::find($this->companyApi->id)
            : null;

        if (!$this->companyApi) {
            Log::error('ProcessApiMessage-Job: CompanyApi not found');
            return;
        }

        (new ApiBusiness())->processApiMessage($this->companyApi, $this->apiMessage);
    }
}
