<?php

namespace Tests\Feature;

use App\Support\VolcadoMysql;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Respaldo y restauración hechos con PHP (para hostings sin mysqldump, como AeonFree).
 * En las pruebas se usa una base SQLite en un archivo aparte: el volcado y la restauración
 * son el mismo código que en MySQL, solo cambia cómo se leen las tablas.
 */
class VolcadoMysqlTest extends TestCase
{
    private string $base;
    private string $volcado;

    protected function setUp(): void
    {
        parent::setUp();
        $dir = storage_path('framework/testing');
        File::ensureDirectoryExists($dir);
        $this->base = $dir . '/volcado-' . uniqid() . '.sqlite';
        $this->volcado = $dir . '/volcado-' . uniqid() . '.sql.gz';
        touch($this->base);
        config(['database.connections.respaldo_prueba' => ['driver' => 'sqlite', 'database' => $this->base, 'prefix' => '', 'foreign_key_constraints' => true]]);
    }

    protected function tearDown(): void
    {
        DB::purge('respaldo_prueba');
        File::delete([$this->base, $this->volcado]);
        parent::tearDown();
    }

    public function test_separa_las_sentencias_sin_cortar_textos_ni_comentarios(): void
    {
        $sql = "-- MySQL dump 10.13\n/*!40101 SET NAMES utf8mb4 */;\n# comentario\n"
            . "DROP TABLE IF EXISTS `a`;\nCREATE TABLE `a` (\n  `id` int,\n  `t` text COMMENT 'x;y'\n);\n"
            . "INSERT INTO `a` VALUES (1,'hola; mundo'),(2,'it\\'s'),(3,'dos ''comillas'''),(4,'línea\nnueva;');\n"
            . "/* bloque; normal */ SELECT 1;";
        $partes = iterator_to_array(VolcadoMysql::sentencias($sql), false);

        $this->assertCount(5, $partes);
        $this->assertSame('/*!40101 SET NAMES utf8mb4 */', $partes[0]);
        $this->assertStringContainsString("COMMENT 'x;y'", $partes[2]);
        $this->assertSame("INSERT INTO `a` VALUES (1,'hola; mundo'),(2,'it\\'s'),(3,'dos ''comillas'''),(4,'línea\nnueva;')", $partes[3]);
        $this->assertSame('SELECT 1', $partes[4]);
    }

    public function test_respalda_y_restaura_con_php_todos_los_datos(): void
    {
        $con = DB::connection('respaldo_prueba');
        $con->statement('CREATE TABLE proveedores (id INTEGER PRIMARY KEY, nombre TEXT NOT NULL, nota TEXT NULL)');
        $con->statement('CREATE TABLE insumos (id INTEGER PRIMARY KEY, nombre TEXT, stock REAL, id_proveedor INTEGER NULL REFERENCES proveedores(id))');
        $con->table('proveedores')->insert([
            ['id' => 1, 'nombre' => "Molinos d'Oro; S.A.C.", 'nota' => "línea 1\nlínea 2; con punto y coma"],
            ['id' => 2, 'nombre' => 'Granja "Los Pinos"', 'nota' => null],
        ]);
        $filas = [];
        for ($i = 1; $i <= 450; $i++) {   // más de un INSERT (van de 200 en 200)
            $filas[] = ['id' => $i, 'nombre' => "Insumo {$i} ñandú", 'stock' => $i / 4, 'id_proveedor' => $i % 3 ? 1 : null];
        }
        foreach (array_chunk($filas, 100) as $lote) $con->table('insumos')->insert($lote);

        VolcadoMysql::generar($this->volcado, $con);
        $this->assertFileExists($this->volcado);
        $sql = gzdecode(file_get_contents($this->volcado));
        $this->assertStringContainsString('DROP TABLE IF EXISTS `insumos`', $sql);
        $this->assertSame(2, substr_count($sql, 'CREATE TABLE'));

        // Se dañan los datos y se restaura el respaldo
        $con->table('insumos')->where('id', '>', 10)->delete();
        $con->table('proveedores')->where('id', 1)->update(['nombre' => 'cambiado']);
        $con->table('proveedores')->insert(['id' => 3, 'nombre' => 'nuevo después del respaldo']);

        VolcadoMysql::restaurar($sql, $con);

        $this->assertSame(450, $con->table('insumos')->count());
        $this->assertSame(2, $con->table('proveedores')->count());
        $this->assertSame("Molinos d'Oro; S.A.C.", $con->table('proveedores')->where('id', 1)->value('nombre'));
        $this->assertSame("línea 1\nlínea 2; con punto y coma", $con->table('proveedores')->where('id', 1)->value('nota'));
        $this->assertNull($con->table('proveedores')->where('id', 2)->value('nota'));
        $this->assertSame('Insumo 449 ñandú', $con->table('insumos')->where('id', 449)->value('nombre'));
        $this->assertEquals(112.25, $con->table('insumos')->where('id', 449)->value('stock'));
        $this->assertNull($con->table('insumos')->where('id', 3)->value('id_proveedor'));
    }

    public function test_el_respaldo_hecho_con_php_pasa_la_verificacion(): void
    {
        $con = DB::connection('respaldo_prueba');
        $con->statement('CREATE TABLE t (id INTEGER PRIMARY KEY, x TEXT)');
        $con->table('t')->insert(['id' => 1, 'x' => 'a']);
        VolcadoMysql::generar($this->volcado, $con);
        [$ok, $mensaje] = \App\Support\Respaldos::verificar($this->volcado);
        $this->assertTrue($ok, $mensaje);
    }
}
