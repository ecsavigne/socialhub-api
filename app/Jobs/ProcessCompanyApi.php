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

class ProcessCompanyApi implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $companyApi;

    /** Alineado al cron process_companies (cada 3 minutos). */
    public int $uniqueFor = 180;

    public function __construct(CompanyApi $companyApi, $queue)
    {
        $this->companyApi = $companyApi;
        $this->connection = 'redis';
        $this->queue = $queue;
    }

    public function uniqueId(): string
    {
        return 'process_company_api_' . $this->companyApi->id;
    }

    public function handle()
    {
        (new ApiBusiness())->processCompanyApi($this->companyApi);
    }
}
