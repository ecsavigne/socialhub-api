<?php

namespace App\Jobs;

use App\Repositories\JoseTestRepository;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class CopyRowJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $connectionOrigin;
    public $connectionDestination;
    public $table;
    public $row;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($connectionOrigin, $connectionDestination, $table, $row, $queue)
    {
        $this->connectionOrigin = $connectionOrigin;
        $this->connectionDestination = $connectionDestination;
        $this->table = $table;
        $this->row = $row;
        $this->queue = $queue;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        (new JoseTestRepository(app()))->saveRow($this->connectionOrigin, $this->connectionDestination, $this->table, $this->row);
    }
}
