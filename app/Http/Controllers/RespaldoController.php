<?php

namespace App\Http\Controllers;

use App\Models\Bitacora;
use Illuminate\Support\Facades\Artisan;

class RespaldoController extends Controller
{
    /**
     * Listado de respaldos de la base de datos (RF-024). Solo administrador.
     */
    public function index()
    {
        $ruta = config('farmacia.respaldo_ruta');
        $hora = config('farmacia.respaldo_hora');

        $archivos = glob(rtrim($ruta, '/\\') . DIRECTORY_SEPARATOR . 'respaldo_*.sql.gz');
        rsort($archivos);

        $respaldos = [];

        foreach ($archivos as $archivo) {
            $respaldos[] = [
                'nombre' => basename($archivo),
                'fecha' => date('d/m/Y H:i:s', filemtime($archivo)),
                'tamano' => number_format(filesize($archivo) / 1024, 1, ',', '.') . ' KB',
            ];
        }

        return view('respaldos.index', compact('respaldos', 'ruta', 'hora'));
    }

    /**
     * Genera un respaldo en el momento con el mismo comando que usa el Scheduler.
     */
    public function store()
    {
        @set_time_limit(600);

        $codigo = Artisan::call('respaldo:crear', ['--manual' => true]);
        $mensaje = trim(Artisan::output());

        if ($codigo !== 0) {
            return redirect()->route('respaldos.index')->with('error', $mensaje);
        }

        return redirect()->route('respaldos.index')->with('success', $mensaje);
    }

    /**
     * Descarga un respaldo. Solo se aceptan nombres de respaldo dentro de la carpeta configurada.
     */
    public function descargar($archivo)
    {
        if (basename($archivo) !== $archivo || !preg_match('/^respaldo_[A-Za-z0-9_\-]+\.sql\.gz$/', $archivo)) {
            abort(404);
        }

        $ruta = rtrim(config('farmacia.respaldo_ruta'), '/\\') . DIRECTORY_SEPARATOR . $archivo;

        if (!is_file($ruta)) {
            abort(404);
        }

        Bitacora::registrar('respaldo_descargado', 'Descarga de ' . $archivo);

        return response()->download($ruta);
    }
}
