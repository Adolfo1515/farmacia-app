<?php

namespace App\Console\Commands;

use App\Support\Inventario;
use Illuminate\Console\Command;

class VencerLotes extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'lotes:vencer';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Marca como vencidos los lotes cuya fecha de vencimiento ya paso (RF-011)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $cantidad = Inventario::marcarVencidos();

        $this->info('Lotes marcados como vencidos: ' . $cantidad);

        return self::SUCCESS;
    }
}
