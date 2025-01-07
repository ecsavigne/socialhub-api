<?php

namespace App\Jobs;

use App\Business\ApiBusiness;
use App\Models\Api;
use App\Models\CompanyApi;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Models\Contact;
use Illuminate\Support\Facades\Redis;

class ProcessApiMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    
    public $companyApi;
    public $apiMessage;

    protected $jobId;
    public $uniqueFor = 3600; // 1 hour
    /**
     * Create a new job instance.
     *
     * @return void
     */

     public function uniqueId()
     {
         return $this->jobId; 
     }
 
     public function uniqueJob()
     {
         $id = $this->uniqueId();
         $key = "jobs:unique:{$id}";
 
         return Redis::set($key, true, 'EX', $this->uniqueFor, 'NX');
     }
 
     public function deleteUniqueJob()
     {
         $id = $this->uniqueId();
         $key = "jobs:unique:{$id}";
 
         Redis::del($key);
     }
 
     public function __destruct()
     {
         $this->deleteUniqueJob();
     }
 
    public function __construct(CompanyApi $companyApi, Object $apiMessage, $queue)
    {
       $this->jobId = "{$companyApi->company_id}_{$apiMessage->id}";

    //    if (!$this->uniqueJob()) {
    //        throw new \Exception('Job already exists');
    //    } 
       $this->apiMessage = $apiMessage;
       $this->companyApi = $companyApi;

      $this->connection = 'redis';
      $this->queue = $queue;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
      if (!$this->uniqueJob()) {
        Log::debug("Tried to dispatch a duplicate job ProcessApiMessage: Company: $this->companyApi, apiMessageId: ", [$this->apiMessage->id]);
        return;
     }

      (new ApiBusiness())->processApiMessage($this->companyApi, $this->apiMessage);
    }
}
