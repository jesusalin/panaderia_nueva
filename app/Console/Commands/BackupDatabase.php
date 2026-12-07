<?php

namespace App\Console\Commands;

use App\Support\Respaldos;
use App\Support\VolcadoMysql;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/**
 * Genera un respaldo de la base de datos activa (SQLite o MySQL) y lo guarda
 * en storage/app/backups. Pensado para correr manualmente (php artisan
 * backup:run) o programado (ver routes/console.php, corre todos los días).
 *
 * No depende de paquetes externos: para SQLite simplemente copia el archivo
 * .sqlite, y para MySQL usa el binario mysqldump que ya viene con cualquier
 * instalación de MySQL/XAMPP/Laragon; si no está (hostings gratuitos), el respaldo
 * se hace con PHP (App\Support\VolcadoMysql).
 */
class BackupDatabase extends Command
{
    protected $signature = 'backup:run
        {--sin-rotacion : No borrar respaldos antiguos aunque se pase el límite configurado}
        {--tipo=automatico : automatico, manual, antes_restaurar o subido (se guarda en el índice)}
        {--nota= : Nota para reconocer el respaldo}
        {--usuario= : Nombre de quien lo generó}';

    protected $description = 'Genera un respaldo de la base de datos (SQLite o MySQL) y aplica rotación automática';

    public function handle(): int
    {
        $driver = config('database.default');
        $carpeta = Respaldos::carpeta();
        $tipo = array_key_exists($this->option('tipo'), Respaldos::TIPOS) ? $this->option('tipo') : 'automatico';

        $timestamp = now()->format('Y-m-d_His') . ($tipo === 'antes_restaurar' ? '-antes-de-restaurar' : '');

        $resultado = match ($driver) {
            'sqlite' => $this->respaldarSqlite($carpeta, $timestamp),
            'mysql'  => $this->respaldarMysql($carpeta, $timestamp),
            default  => null,
        };

        if ($resultado === null) {
            $this->error("El motor de base de datos '{$driver}' no está soportado para respaldo automático (solo sqlite y mysql).");
            return self::FAILURE;
        }

        if ($resultado === false) {
            $this->error('No se pudo generar el respaldo. Revisa el log para más detalle.');
            return self::FAILURE;
        }

        $this->info("Respaldo generado: {$resultado}");

        // Datos extra del respaldo (en indice.json, fuera de la base de datos)
        Respaldos::anotar(basename($resultado), [
            'tipo'      => $tipo,
            'usuario'   => $this->option('usuario') ?: ($tipo === 'automatico' ? 'Programado (3:00 a.m.)' : null),
            'nota'      => $this->option('nota') ? mb_substr($this->option('nota'), 0, 150) : null,
            'protegido' => false,
            'resumen'   => Respaldos::resumenActual(),
            'creado'    => now()->toDateTimeString(),
        ]);

        if (! $this->option('sin-rotacion')) {
            $eliminados = $this->rotarRespaldosAntiguos($carpeta);
            if ($eliminados > 0) {
                $this->line("Rotación: se eliminaron {$eliminados} respaldo(s) antiguo(s) (se conservan los últimos " . config('backup.mantener', 14) . ").");
            }
        }

        return self::SUCCESS;
    }

    /**
     * SQLite: el "respaldo" es simplemente una copia del archivo de base de
     * datos completo, comprimida en .zip para no ocupar espacio de más.
     */
    private function respaldarSqlite(string $carpeta, string $timestamp): string|false
    {
        $origen = config('database.connections.sqlite.database');

        if (! File::exists($origen)) {
            logger()->error("backup:run — no se encontró el archivo SQLite en {$origen}");
            return false;
        }

        $destino = "{$carpeta}/backup-sqlite-{$timestamp}.zip";

        $zip = new \ZipArchive();
        if ($zip->open($destino, \ZipArchive::CREATE) !== true) {
            logger()->error("backup:run — no se pudo crear el archivo zip en {$destino}");
            return false;
        }

        // Copia consistente con VACUUM INTO (aunque alguien esté usando el sistema en ese momento);
        // si la versión de SQLite no lo soporta, se copia el archivo tal cual.
        $copia = $carpeta . '/.tmp-' . $timestamp . '.sqlite';
        try {
            \Illuminate\Support\Facades\DB::connection('sqlite')->statement('VACUUM INTO ?', [$copia]);
        } catch (\Throwable $e) {
            $copia = null;
        }

        $zip->addFile($copia && File::exists($copia) ? $copia : $origen, 'database.sqlite');
        $zip->close();
        if ($copia) File::delete($copia);

        return $destino;
    }

    /**
     * MySQL: con BACKUP_METODO=auto (por defecto) intenta mysqldump y, si no existe o el servidor
     * no permite ejecutarlo (hostings gratuitos como AeonFree), hace el respaldo con PHP.
     * BACKUP_METODO=php usa siempre PHP; BACKUP_METODO=mysqldump, siempre mysqldump.
     */
    private function respaldarMysql(string $carpeta, string $timestamp): string|false
    {
        $destino = "{$carpeta}/backup-mysql-{$timestamp}.sql.gz";
        $metodo = config('backup.metodo', 'auto');

        if ($metodo !== 'php' && VolcadoMysql::puedeEjecutarProgramas()) {
            try {
                if ($this->respaldarConMysqldump($destino) !== false) return $destino;
            } catch (\Throwable $e) {
                logger()->warning('backup:run — no se pudo ejecutar mysqldump: ' . $e->getMessage());
            }
            File::delete($destino);
            if ($metodo === 'mysqldump') return false;
            $this->line('mysqldump no está disponible: el respaldo se hace con PHP.');
        }

        try {
            VolcadoMysql::generar($destino);
            return $destino;
        } catch (\Throwable $e) {
            File::delete($destino);
            logger()->error('backup:run — falló el respaldo con PHP: ' . $e->getMessage());
            return false;
        }
    }

    /** Ejecuta mysqldump y comprime la salida con gzip. */
    private function respaldarConMysqldump(string $destino): string|false
    {
        $conexion = config('database.connections.mysql');
        $mysqldump = config('backup.mysqldump_path', 'mysqldump');

        // La contraseña se pasa por un archivo de credenciales temporal
        // (--defaults-extra-file) en vez de la variable de entorno MYSQL_PWD.
        // En Windows, forzar un entorno personalizado al proceso hijo puede
        // omitir variables internas del sistema (p. ej. SystemRoot), lo que
        // impide que Winsock inicialice sockets TCP/IP dentro de ese proceso
        // y produce el error "Can't create TCP/IP socket (10106)" aunque el
        // mismo comando funcione perfecto ejecutado manualmente en la terminal.
        $credenciales = tempnam(sys_get_temp_dir(), 'bkpcnf');
        file_put_contents($credenciales, "[client]\npassword={$conexion['password']}\n");

        $comando = [
            $mysqldump,
            '--defaults-extra-file=' . $credenciales,
            '--host=' . $conexion['host'],
            '--port=' . $conexion['port'],
            '--user=' . $conexion['username'],
            '--single-transaction',
            '--skip-lock-tables',
            $conexion['database'],
        ];

        // En Windows, mysqldump.exe necesita SystemRoot/WINDIR para que
        // Winsock inicialice sockets TCP/IP correctamente. A veces el
        // proceso PHP (sobre todo bajo "php artisan serve") no las trae
        // disponibles, y sin ellas mysqldump falla con "Can't create
        // TCP/IP socket (10106)" aunque el mismo comando funcione perfecto
        // ejecutado a mano en la terminal. Las forzamos explícitamente
        // aquí; Process::env() las agrega sin borrar el resto del entorno
        // heredado.
        $resultado = Process::timeout(300)
            ->env(array_filter([
                'SystemRoot' => getenv('SystemRoot') ?: 'C:\\Windows',
                'WINDIR'     => getenv('WINDIR') ?: getenv('SystemRoot') ?: 'C:\\Windows',
                'PATH'       => getenv('PATH') ?: getenv('Path') ?: null,
                'TEMP'       => getenv('TEMP') ?: null,
                'TMP'        => getenv('TMP') ?: null,
            ]))
            ->run($comando);

        File::delete($credenciales);

        if ($resultado->failed()) {
            logger()->error('backup:run — falló mysqldump: ' . $resultado->errorOutput());
            return false;
        }

        $volcado = gzencode($resultado->output(), 9);
        if ($volcado === false || File::put($destino, $volcado) === false) {
            logger()->error('backup:run — no se pudo escribir el archivo comprimido de respaldo');
            return false;
        }

        return $destino;
    }

    /**
     * Conserva solo los N respaldos más recientes (configurable vía
     * BACKUP_MANTENER en .env, por defecto 14) para no llenar el disco.
     */
    private function rotarRespaldosAntiguos(string $carpeta): int
    {
        $limite = (int) config('backup.mantener', 14);

        // Los protegidos no cuentan ni se borran nunca
        $sobrantes = Respaldos::lista()->reject(fn ($r) => $r['protegido'])->values()->slice($limite);

        foreach ($sobrantes as $r) {
            File::delete($carpeta . '/' . $r['nombre']);
            Respaldos::olvidar($r['nombre']);
        }

        return $sobrantes->count();
    }
}
