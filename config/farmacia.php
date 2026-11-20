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

];
