<?php

namespace App\Console\Commands;

use App\Support\VolcadoMysql;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/**
 * Restaura la base de datos a partir de un archivo generado por backup:run.
 * Es una operación destructiva: reemplaza todos los datos actuales por los
 * del respaldo. Se puede correr por consola (pide confirmación interactiva)
 * o desde el panel de Respaldos en la web con --force (la confirmación ahí
 * ya la hace el navegador antes de llamar a este comando).
 *
 * Uso:
 *   php artisan backup:restore storage/app/backups/backup-mysql-2026-07-22_030000.sql.gz
 *   php artisan backup:restore storage/app/backups/backup-sqlite-2026-07-22_030000.zip
 */
class RestoreDatabase extends Command
{
    protected $signature = 'backup:restore
        {archivo : Ruta del archivo de respaldo a restaurar}
        {--force : Omite la confirmación interactiva (usado por el panel web, que ya confirma con el usuario antes de llamar este comando)}';

    protected $description = 'Restaura la base de datos desde un archivo generado por backup:run';

    public function handle(): int
    {
        $ruta = $this->argument('archivo');

        if (! File::exists($ruta)) {
            $this->error("No se encontró el archivo: {$ruta}");
            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm("Esto reemplazará TODOS los datos actuales de la base de datos por los del respaldo '{$ruta}'. ¿Continuar?")) {
            $this->line('Restauración cancelada.');
            return self::SUCCESS;
        }

        $driver = config('database.default');

        $ok = match (true) {
            $driver === 'sqlite' && str_ends_with($ruta, '.zip') => $this->restaurarSqlite($ruta),
            $driver === 'mysql' && str_ends_with($ruta, '.sql.gz') => $this->restaurarMysql($ruta),
            default => null,
        };

        if ($ok === null) {
            $this->error("El archivo no corresponde al motor de base de datos activo ({$driver}) o tiene una extensión no reconocida.");
            return self::FAILURE;
        }

        if ($ok === false) {
            $this->error('Ocurrió un error al restaurar. Revisa el log para más detalle.');
            return self::FAILURE;
        }

        $this->info('Base de datos restaurada correctamente.');
        return self::SUCCESS;
    }

    private function restaurarSqlite(string $ruta): bool
    {
        $destino = config('database.connections.sqlite.database');

        $zip = new \ZipArchive();
        if ($zip->open($ruta) !== true) {
            logger()->error("backup:restore — no se pudo abrir el zip {$ruta}");
            return false;
        }

        $contenido = $zip->getFromName('database.sqlite');
        $zip->close();

        if ($contenido === false) {
            logger()->error("backup:restore — el zip {$ruta} no contiene database.sqlite");
            return false;
        }

        if (!str_starts_with($contenido, 'SQLite format 3')) {
            logger()->error("backup:restore — el zip {$ruta} no trae una base SQLite válida");
            return false;
        }

        // Si la conexión abierta usa ese mismo archivo, se cierra antes de reemplazarlo y se reabre después
        $db = \Illuminate\Support\Facades\DB::connection('sqlite');
        $mismo = realpath((string) $db->getConfig('database')) === realpath($destino);
        if ($mismo) \Illuminate\Support\Facades\DB::disconnect('sqlite');
        $ok = File::put($destino, $contenido) !== false;
        if ($mismo) \Illuminate\Support\Facades\DB::reconnect('sqlite');
        return $ok;
    }

    /**
     * MySQL: con BACKUP_METODO=auto intenta el cliente mysql y, si no existe o el servidor no
     * permite ejecutarlo (hostings gratuitos), ejecuta el volcado con PHP sentencia por sentencia.
     */
    private function restaurarMysql(string $ruta): bool
    {
        $sql = @gzdecode(File::get($ruta));
        if ($sql === false) {
            logger()->error("backup:restore — no se pudo descomprimir {$ruta}");
            return false;
        }

        $metodo = config('backup.metodo', 'auto');
        if ($metodo !== 'php' && VolcadoMysql::puedeEjecutarProgramas()) {
            try {
                if ($this->restaurarConClienteMysql($sql)) return true;
            } catch (\Throwable $e) {
                logger()->warning('backup:restore — no se pudo ejecutar el cliente mysql: ' . $e->getMessage());
            }
            if ($metodo === 'mysqldump') return false;
        }

        try {
            VolcadoMysql::restaurar($sql);
            return true;
        } catch (\Throwable $e) {
            logger()->error('backup:restore — falló la restauración con PHP: ' . $e->getMessage());
            return false;
        }
    }

    private function restaurarConClienteMysql(string $sql): bool
    {
        $conexion = config('database.connections.mysql');
        $mysql = config('backup.mysql_path', 'mysql');

        $comando = [
            $mysql,
            '--host=' . $conexion['host'],
            '--port=' . $conexion['port'],
            '--user=' . $conexion['username'],
            $conexion['database'],
        ];

        // Mismo fix que en backup:run: en Windows, el cliente mysql.exe
        // necesita SystemRoot/WINDIR disponibles para que Winsock pueda
        // inicializar sockets TCP/IP, y a veces el proceso PHP no las trae
        // por defecto (sobre todo bajo "php artisan serve").
        $resultado = Process::env(array_filter([
                'MYSQL_PWD'  => $conexion['password'],
                'SystemRoot' => getenv('SystemRoot') ?: 'C:\\Windows',
                'WINDIR'     => getenv('WINDIR') ?: getenv('SystemRoot') ?: 'C:\\Windows',
                'PATH'       => getenv('PATH') ?: getenv('Path') ?: null,
                'TEMP'       => getenv('TEMP') ?: null,
                'TMP'        => getenv('TMP') ?: null,
            ]))
            ->timeout(300)
            ->input($sql)
            ->run($comando);

        if ($resultado->failed()) {
            logger()->error('backup:restore — falló mysql: ' . $resultado->errorOutput());
            return false;
        }

        return true;
    }
}
