<?php

/*
|--------------------------------------------------------------------------
| Datos de la farmacia
|--------------------------------------------------------------------------
|
| Se usan en el encabezado del sistema, en los comprobantes y en los PDF.
| Los valores se leen del archivo .env.
|
*/

return [

    'nombre' => env('FARMACIA_NOMBRE', 'Farmacia Las Torres'),

    'rut' => env('FARMACIA_RUT', ''),

    'direccion' => env('FARMACIA_DIRECCION', ''),

    'telefono' => env('FARMACIA_TELEFONO', ''),

    'email' => env('FARMACIA_EMAIL', ''),

    /*
    |--------------------------------------------------------------------------
    | Respaldos de la base de datos (RF-024)
    |--------------------------------------------------------------------------
    |
    | Ruta del ejecutable mysqldump, carpeta donde quedan los respaldos y hora
    | del respaldo automatico diario.
    |
    */

    'mysqldump' => env('MYSQLDUMP_PATH', 'mysqldump'),

    'respaldo_ruta' => env('RESPALDO_RUTA') ?: storage_path('app/respaldos'),

    'respaldo_hora' => env('RESPALDO_HORA', '21:00'),

];
