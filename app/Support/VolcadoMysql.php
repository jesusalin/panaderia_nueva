<?php

namespace App\Support;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;

/**
 * Respaldo y restauración de la base de datos hechos SOLO con PHP, sin mysqldump ni el cliente mysql.
 *
 * Sirve para hostings gratuitos (AeonFree, InfinityFree…) donde no existe mysqldump ni se pueden
 * ejecutar programas. El archivo que genera es un .sql.gz como el de mysqldump: se puede restaurar
 * desde el sistema, desde phpMyAdmin o con el cliente mysql.
 */
class VolcadoMysql
{
    /** Filas por cada INSERT (equilibrio entre velocidad y tamaño de cada sentencia). */
    private const FILAS_POR_INSERT = 200;

    /** Escribe el volcado comprimido en $destino. Lanza una excepción si algo falla. */
    public static function generar(string $destino, ?ConnectionInterface $con = null): void
    {
        @set_time_limit(300);
        $con ??= DB::connection('mysql');
        $pdo = $con->getPdo();
        $mysql = $con->getDriverName() === 'mysql';

        $gz = gzopen($destino, 'wb6');
        if ($gz === false) {
            throw new \RuntimeException("No se pudo crear el archivo {$destino}");
        }

        try {
            gzwrite($gz, '-- Respaldo de la base de datos "' . $con->getDatabaseName() . "\" generado con PHP\n"
                . '-- Fecha: ' . now()->format('Y-m-d H:i:s') . "\n\n"
                . ($mysql ? "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n" : ''));

            foreach (self::tablas($con) as $tabla) {
                $t = self::nombre($tabla);
                gzwrite($gz, "\n-- Tabla {$tabla}\nDROP TABLE IF EXISTS {$t};\n" . rtrim(self::crearTabla($con, $tabla), "; \n") . ";\n");

                $lote = [];
                foreach ($pdo->query("SELECT * FROM {$t}", \PDO::FETCH_NUM) as $fila) {
                    $lote[] = '(' . implode(',', array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $fila)) . ')';
                    if (count($lote) >= self::FILAS_POR_INSERT) {
                        gzwrite($gz, "INSERT INTO {$t} VALUES " . implode(",\n", $lote) . ";\n");
                        $lote = [];
                    }
                }
                if ($lote) {
                    gzwrite($gz, "INSERT INTO {$t} VALUES " . implode(",\n", $lote) . ";\n");
                }
            }

            if ($mysql) gzwrite($gz, "\nSET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            gzclose($gz);
        }
    }

    /** Ejecuta un volcado .sql (de este sistema o de mysqldump) sentencia por sentencia. */
    public static function restaurar(string $sql, ?ConnectionInterface $con = null): void
    {
        @set_time_limit(300);
        $con ??= DB::connection('mysql');
        $mysql = $con->getDriverName() === 'mysql';
        $con->unprepared($mysql ? 'SET FOREIGN_KEY_CHECKS=0' : 'PRAGMA foreign_keys = OFF');
        try {
            foreach (self::sentencias($sql) as $sentencia) {
                $con->unprepared($sentencia);
            }
        } finally {
            $con->unprepared($mysql ? 'SET FOREIGN_KEY_CHECKS=1' : 'PRAGMA foreign_keys = ON');
        }
    }

    /**
     * Separa el volcado en sentencias por ";", sin cortar dentro de textos ('…', "…", `…`)
     * ni dentro de comentarios. Los comentarios de línea (--, #) se descartan; los /*!…*\/ de
     * mysqldump se conservan porque MySQL los ejecuta.
     */
    public static function sentencias(string $sql): \Generator
    {
        $n = strlen($sql);
        $actual = '';
        $i = 0;
        while ($i < $n) {
            $c = $sql[$i];
            // textos entre comillas (con \ y comillas dobladas como escape)
            if ($c === "'" || $c === '"' || $c === '`') {
                $j = $i + 1;
                while ($j < $n) {
                    if ($sql[$j] === '\\' && $c !== '`') { $j += 2; continue; }
                    if ($sql[$j] === $c) {
                        if ($j + 1 < $n && $sql[$j + 1] === $c) { $j += 2; continue; }
                        break;
                    }
                    $j++;
                }
                $actual .= substr($sql, $i, $j - $i + 1);
                $i = $j + 1;
                continue;
            }
            // comentario de línea
            if (($c === '-' && substr($sql, $i, 3) === '-- ') || ($c === '-' && substr($sql, $i, 3) === "--\n") || $c === '#') {
                $fin = strpos($sql, "\n", $i);
                $i = $fin === false ? $n : $fin + 1;
                continue;
            }
            // comentario de bloque
            if ($c === '/' && ($sql[$i + 1] ?? '') === '*') {
                $fin = strpos($sql, '*/', $i + 2);
                $fin = $fin === false ? $n : $fin + 2;
                if (($sql[$i + 2] ?? '') === '!') $actual .= substr($sql, $i, $fin - $i);   // /*!40101 … */: se ejecuta
                $i = $fin;
                continue;
            }
            if ($c === ';') {
                if (trim($actual) !== '') yield trim($actual);
                $actual = '';
                $i++;
                continue;
            }
            $actual .= $c;
            $i++;
        }
        if (trim($actual) !== '') yield trim($actual);
    }

    /** ¿Se pueden ejecutar programas externos (mysqldump/mysql) en este servidor? */
    public static function puedeEjecutarProgramas(): bool
    {
        if (!function_exists('proc_open')) return false;
        $bloqueadas = array_map('trim', explode(',', (string) ini_get('disable_functions')));
        return !in_array('proc_open', $bloqueadas, true);
    }

    private static function tablas(ConnectionInterface $con): array
    {
        if ($con->getDriverName() === 'mysql') {
            return array_map(fn ($f) => array_values((array) $f)[0], $con->select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"));
        }
        // SQLite (solo para las pruebas automáticas)
        return array_map(fn ($f) => $f->name, $con->select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name"));
    }

    private static function crearTabla(ConnectionInterface $con, string $tabla): string
    {
        if ($con->getDriverName() === 'mysql') {
            return ((array) $con->selectOne('SHOW CREATE TABLE ' . self::nombre($tabla)))['Create Table'];
        }
        return $con->selectOne("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = ?", [$tabla])->sql;
    }

    private static function nombre(string $tabla): string
    {
        return '`' . str_replace('`', '``', $tabla) . '`';
    }
}
