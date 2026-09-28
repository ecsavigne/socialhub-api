<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;

class RestartHorizonCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'horizon:restart-clean';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Limpia Redis y reinicia todos los servicios de Horizon de todos los proyectos';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('Iniciando limpieza de Redis y reinicio de todos los proyectos de Horizon...');
        
        try {
            // Limpiar Redis
            $this->info('Limpiando base de datos Redis...');
            Redis::flushdb();
            $this->info('✓ Redis limpiado exitosamente');
            
            // Definir los proyectos de Horizon a reiniciar
            $horizonProjects = [
                // 'horizonShippings' => 'horizonShippings:*',
                'horizonApi' => 'horizonApi:*',
                // 'horizonTiny' => 'horizonTiny:*',
                // 'horizonTray' => 'horizonTray:*'
            ];
            
            $this->info('Reiniciando todos los servicios de Horizon...');
            $allSuccess = true;
            
            foreach ($horizonProjects as $projectName => $supervisorPattern) {
                $this->info("Reiniciando {$projectName}...");
                $output = [];
                $returnCode = 0;
                
                exec("sudo supervisorctl restart {$supervisorPattern} 2>&1", $output, $returnCode);
                
                if ($returnCode === 0) {
                    $this->info("✓ {$projectName} reiniciado exitosamente");
                    Log::info("Horizon project restart completed successfully", [
                        'project' => $projectName,
                        'timestamp' => now(),
                        'output' => implode("\n", $output)
                    ]);
                } else {
                    $this->error("✗ Error al reiniciar {$projectName}");
                    $this->error("Output: " . implode("\n", $output));
                    Log::error("Horizon project restart failed", [
                        'project' => $projectName,
                        'timestamp' => now(),
                        'return_code' => $returnCode,
                        'output' => implode("\n", $output)
                    ]);
                    $allSuccess = false;
                }
                
                // Pequeña pausa entre reinicios
                sleep(1);
            }
            
            if ($allSuccess) {
                $this->info('✓ Todos los proyectos de Horizon reiniciados exitosamente');
                Log::info('All Horizon projects restart completed successfully', [
                    'timestamp' => now(),
                    'projects' => array_keys($horizonProjects)
                ]);
            } else {
                $this->error('✗ Algunos proyectos de Horizon fallaron al reiniciarse');
                return 1;
            }
            
            $this->info('Proceso completado exitosamente');
            return 0;
            
        } catch (\Exception $e) {
            $this->error('Error durante la ejecución: ' . $e->getMessage());
            Log::error('Horizon restart command failed', [
                'timestamp' => now(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return 1;
        }
    }
}
