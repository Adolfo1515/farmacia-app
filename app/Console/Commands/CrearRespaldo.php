<?php

namespace App\Console\Commands;

use App\Models\Bitacora;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

class CrearRespaldo extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'respaldo:crear {--manual : Respaldo pedido por un usuario desde el sistema}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Genera un respaldo comprimido de la base de datos con mysqldump (RF-024)';

    // Cantidad de respaldos que se conservan; los mas antiguos se borran
    const CONSERVAR = 30;

    // La carpeta de MySQL en WAMP lleva la version en el nombre y cambia en cada PC
    const AYUDA_RUTA = 'La carpeta de MySQL cambia según la versión instalada: revise C:\wamp64\bin\mysql\ '
        . 'y use la carpeta que exista (ej. mysql8.0.x o mysql8.4.x).';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $mysqldump = config('farmacia.mysqldump');
        $ruta = rtrim(config('farmacia.respaldo_ruta'), '/\\');

        // Si se indico una ruta completa, se revisa que exista antes de crear nada
        if ((str_contains($mysqldump, '/') || str_contains($mysqldump, '\\')) && !is_file($mysqldump)) {
            $this->error('No se encontró mysqldump en: ' . $mysqldump . '. Revise MYSQLDUMP_PATH en el .env. ' . self::AYUDA_RUTA);

            return self::FAILURE;
        }

        $conexion = config('database.connections.' . config('database.default'));
        $base = $conexion['database'];

        File::ensureDirectoryExists($ruta);

        $nombre = 'respaldo_' . $base . '_' . now()->format('Y-m-d_H-i-s') . '.sql.gz';
        $destino = $ruta . DIRECTORY_SEPARATOR . $nombre;
        $temporal = $destino . '.tmp';
        $sql = substr($destino, 0, -3);

        // La clave va en un archivo de opciones temporal para que no quede visible en la linea de comandos
        $opciones = tempnam(sys_get_temp_dir(), 'resp');
        file_put_contents($opciones, "[client]\n"
            . 'user="' . $this->escapar($conexion['username']) . "\"\n"
            . 'password="' . $this->escapar($conexion['password'] ?? '') . "\"\n"
            . 'host="' . $this->escapar($conexion['host']) . "\"\n"
            . 'port=' . (int) $conexion['port'] . "\n");

        try {
            $resultado = Process::timeout(600)->env($this->entornoWindows())->run([
                $mysqldump,
                '--defaults-extra-file=' . $opciones,
                '--single-transaction',
                '--routines',
                '--triggers',
                '--default-character-set=utf8mb4',
                '--result-file=' . $sql,
                $base,
            ]);

            if ($resultado->failed() || !is_file($sql) || filesize($sql) == 0) {
                // La consola de Windows puede devolver texto en otra codificacion; se limpia para mostrarlo
                $detalle = rtrim(mb_scrub(trim($resultado->errorOutput()), 'UTF-8'), '.');

                $this->error('No se pudo generar el respaldo: ' . $detalle . '. Revise los datos de conexión (DB_*) '
                    . 'y MYSQLDUMP_PATH en el .env. ' . self::AYUDA_RUTA);

                return self::FAILURE;
            }

            // Se comprime con zlib en un archivo temporal y al final se renombra, para no dejar archivos a medias
            $entrada = fopen($sql, 'rb');
            $salida = gzopen($temporal, 'wb6');

            while (!feof($entrada)) {
                gzwrite($salida, fread($entrada, 1048576));
            }

            fclose($entrada);
            gzclose($salida);

            rename($temporal, $destino);
        } catch (\Throwable $e) {
            $this->error('No se pudo generar el respaldo: ' . $e->getMessage() . '. Revise MYSQLDUMP_PATH en el .env. ' . self::AYUDA_RUTA);

            return self::FAILURE;
        } finally {
            @unlink($opciones);
            @unlink($sql);
            @unlink($temporal);
        }

        $this->borrarAntiguos($ruta);

        $tamano = number_format(filesize($destino) / 1024, 1, ',', '.') . ' KB';
        $tipo = $this->option('manual') ? 'Respaldo manual: ' : 'Respaldo automático: ';

        Bitacora::registrar('respaldo_creado', $tipo . $nombre . ' (' . $tamano . ')');

        $this->info('Respaldo creado: ' . $nombre . ' (' . $tamano . ')');

        return self::SUCCESS;
    }

    // Deja solo los ultimos respaldos. La fecha va en el nombre, asi que ordenar por nombre es ordenar por fecha
    private function borrarAntiguos($ruta)
    {
        $archivos = glob($ruta . DIRECTORY_SEPARATOR . 'respaldo_*.sql.gz');
        rsort($archivos);

        foreach (array_slice($archivos, self::CONSERVAR) as $archivo) {
            unlink($archivo);
        }
    }

    // Desde el navegador (php artisan serve) el proceso puede no recibir SystemRoot y mysqldump falla
    // con "Can't create TCP/IP socket (10106)". Se pasan explicitamente; el resto del entorno se hereda igual.
    private function entornoWindows()
    {
        $systemRoot = $this->variable(['SystemRoot', 'SYSTEMROOT']) ?: 'C:\Windows';

        $entorno = [
            'SystemRoot' => $systemRoot,
            'WINDIR' => $this->variable(['WINDIR', 'windir']) ?: $systemRoot,
        ];

        $path = $this->variable(['PATH', 'Path']);

        if ($path) {
            $entorno['PATH'] = $path;
        }

        return $entorno;
    }

    // Busca una variable de entorno en getenv() y en $_SERVER, con cualquiera de sus nombres
    private function variable($nombres)
    {
        foreach ($nombres as $nombre) {
            $valor = getenv($nombre) ?: ($_SERVER[$nombre] ?? null);

            if ($valor) {
                return $valor;
            }
        }

        return '';
    }

    // Escapa un valor para el archivo de opciones de MySQL
    private function escapar($valor)
    {
        return str_replace(['\\', '"'], ['\\\\', '\\"'], (string) $valor);
    }
}
