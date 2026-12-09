<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Todos los dias, pasada la medianoche, marca los lotes vencidos (RF-011)
Schedule::command('lotes:vencer')->dailyAt('00:05');

// Todos los dias, al cierre de la jornada, respalda la base de datos (RF-024)
Schedule::command('respaldo:crear')->dailyAt(config('farmacia.respaldo_hora'));
