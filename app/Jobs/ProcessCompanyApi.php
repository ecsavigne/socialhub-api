<?php

namespace App\Jobs;

use App\Business\ApiBusiness;
use App\Models\CompanyApi;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessCompanyApi implements ShouldQueue
{
   use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
   
   public $companyApi;
   public $apiMessage;

   /**
    * Create a new job instance.
    *
    * @return void
    */
   public function __construct(CompanyApi $companyApi, $queue)
   {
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
      (new ApiBusiness())->processCompanyApi($this->companyApi);
   }
}
