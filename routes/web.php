<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductosController;
use App\Http\Controllers\CategoriasController;
use App\Http\Controllers\MateriaPrimaController;
use App\Http\Controllers\ConteoFisicoController;
use App\Http\Controllers\ProveedoresController;
use App\Http\Controllers\ComprasController;
use App\Http\Controllers\VentasController;
use App\Http\Controllers\ClientesController;
use App\Http\Controllers\UsuariosController;
use App\Http\Controllers\AparienciaController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\MovimientosController;
use App\Http\Controllers\ProduccionController;
use App\Http\Controllers\KardexController;
use App\Http\Controllers\OrdenesAutomaticasController;
use App\Http\Controllers\ReportesController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\ActividadController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\SugerenciasController;

// Redirigir raíz al dashboard
Route::get('/', fn() => redirect()->route('dashboard'));

// Logo de la panadería (público: también sale en el inicio de sesión)
Route::get('marca/logo', [AparienciaController::class, 'logo'])->name('marca.logo');

// Rutas protegidas por autenticación
Route::middleware(['auth'])->group(function () {

    // Dashboard: visible para cualquier usuario autenticado, sin importar sus permisos
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Sugerencias de los buscadores (cada fuente revisa su propio permiso)
    Route::get('sugerencias/{fuente}', SugerenciasController::class)->name('sugerencias')->where('fuente', '[a-z]+');

    // Mi perfil: cada usuario edita su foto, nombre, apodo, correo y contraseña
    Route::get('perfil',            [PerfilController::class, 'edit'])->name('perfil.edit');
    Route::put('perfil',            [PerfilController::class, 'update'])->name('perfil.update');
    Route::put('perfil/password',   [PerfilController::class, 'password'])->name('perfil.password');
    Route::get('perfil/foto/{usuario}', [PerfilController::class, 'foto'])->name('perfil.foto');
    Route::put('usuarios/{usuario}/clave-temporal', [UsuariosController::class, 'claveTemporal'])
        ->name('usuarios.clave-temporal')->middleware('modulo:usuarios');

    // Orden del menú lateral: solo el admin lo cambia (el controlador lo verifica) y aplica a todos
    Route::post('menu/orden',   [MenuController::class, 'guardar'])->name('menu.orden.guardar');
    Route::delete('menu/orden', [MenuController::class, 'restablecer'])->name('menu.orden.restablecer');

    // ── Reservado solo para ADMIN (gestión de usuarios y accesos) ──
    Route::middleware(['modulo:usuarios'])->group(function () {
        Route::resource('usuarios', UsuariosController::class);
        Route::put('usuarios/{usuario}/toggle-estado', [UsuariosController::class, 'toggleEstado'])->name('usuarios.toggle-estado');
        Route::get('actividad', [ActividadController::class, 'index'])->name('actividad.index');   // historial de actividad

        Route::get('backups', [BackupController::class, 'index'])->name('backups.index');
        Route::post('backups', [BackupController::class, 'store'])->name('backups.store');
        Route::get('backups/{archivo}/descargar', [BackupController::class, 'download'])->name('backups.download');
        Route::delete('backups/{archivo}', [BackupController::class, 'destroy'])->name('backups.destroy');
        Route::post('backups/{archivo}/restaurar', [BackupController::class, 'restore'])->name('backups.restore');
        Route::post('backups/subir', [BackupController::class, 'subir'])->name('backups.subir');
        Route::post('backups/{archivo}/verificar', [BackupController::class, 'verificar'])->name('backups.verificar');
        Route::post('backups/{archivo}/proteger', [BackupController::class, 'proteger'])->name('backups.proteger');
        Route::post('backups/{archivo}/nota', [BackupController::class, 'nota'])->name('backups.nota');

        // Apariencia: logo de la panadería
        Route::get('apariencia', [AparienciaController::class, 'index'])->name('apariencia.index');
        Route::post('apariencia/logo', [AparienciaController::class, 'guardarLogo'])->name('apariencia.logo.guardar');
        Route::delete('apariencia/logo', [AparienciaController::class, 'quitarLogo'])->name('apariencia.logo.quitar');
        Route::post('apariencia/animaciones', [AparienciaController::class, 'animaciones'])->name('apariencia.animaciones');
    });

    // Cada pantalla tiene su propio permiso ("modulo.pantalla"), así el admin elige
    // exactamente qué puede usar cada usuario (ver Usuario::PERMISOS).

    // ── Módulo: Catálogo ─────────────────────────────────────────
    Route::middleware(['modulo:catalogo.categorias'])->group(function () {
        Route::resource('categorias', CategoriasController::class);
        Route::put('categorias/{categoria}/toggle-estado', [CategoriasController::class, 'toggleEstado'])->name('categorias.toggle-estado');
    });
    Route::middleware(['modulo:catalogo.productos'])->group(function () {
        Route::resource('productos',  ProductosController::class);
        Route::put('productos/{producto}/toggle-estado', [ProductosController::class, 'toggleEstado'])->name('productos.toggle-estado');
        Route::get('productos/{producto}/ajuste',  [ProductosController::class, 'ajusteForm'])->name('productos.ajuste');
        Route::post('productos/{producto}/ajuste', [ProductosController::class, 'ajusteStore'])->name('productos.ajuste.store');
    });

    // ── Módulo: Inventario ───────────────────────────────────────
    Route::middleware(['modulo:inventario.materia_prima'])->group(function () {
        Route::resource('materia-prima', MateriaPrimaController::class);
        Route::post('materia-prima/{materiaPrima}/principal', [MateriaPrimaController::class, 'hacerPrincipal'])->name('materia-prima.principal');
        Route::post('materia-prima/{materiaPrima}/precio-proveedor', [MateriaPrimaController::class, 'anotarPrecio'])->name('materia-prima.precio-proveedor');
        Route::put('materia-prima/{materiaPrima}/toggle-estado', [MateriaPrimaController::class, 'toggleEstado'])->name('materia-prima.toggle-estado');
        Route::get('materia-prima/{materiaPrima}/ajuste',  [MateriaPrimaController::class, 'ajusteForm'])->name('materia-prima.ajuste');
        Route::post('materia-prima/{materiaPrima}/ajuste', [MateriaPrimaController::class, 'ajusteStore'])->name('materia-prima.ajuste.store');
    });
    Route::get('movimientos_materia_prima', [MovimientosController::class, 'index'])->name('movimientos.index')
        ->middleware('modulo:inventario.movimientos');
    Route::get('movimientos_productos', [KardexController::class, 'index'])->name('kardex.index')
        ->middleware('modulo:inventario.kardex');
    Route::middleware(['modulo:inventario.conteo'])->group(function () {
        Route::get('conteo-fisico',            [ConteoFisicoController::class, 'index'])->name('conteo-fisico.index');
        Route::post('conteo-fisico',           [ConteoFisicoController::class, 'store'])->name('conteo-fisico.store');
        Route::get('conteo-fisico/historial',  [ConteoFisicoController::class, 'historial'])->name('conteo-fisico.historial');
        Route::get('conteo-fisico/hoja',       [ConteoFisicoController::class, 'hoja'])->name('conteo-fisico.hoja');
        Route::get('conteo-fisico/{lote}',     [ConteoFisicoController::class, 'detalleLote'])->name('conteo-fisico.detalle');
    });

    // ── Módulo: Producción ───────────────────────────────────────
    Route::middleware(['modulo:produccion.produccion'])->group(function () {
        Route::get('produccion',                  [ProduccionController::class, 'index'])->name('produccion.index');
        Route::get('produccion/crear',            [ProduccionController::class, 'create'])->name('produccion.create');
        Route::post('produccion',                 [ProduccionController::class, 'store'])->name('produccion.store');
    });
    Route::middleware(['modulo:produccion.recetas'])->group(function () {
        Route::get('produccion/recetas/listado',  [ProduccionController::class, 'recetas'])->name('produccion.recetas');
        Route::post('produccion/recetas/guardar', [ProduccionController::class, 'crearReceta'])->name('produccion.guardar-receta');
        Route::get('produccion/recetas/{producto}/editar', [ProduccionController::class, 'editarReceta'])->name('produccion.receta.editar');
    });
    // Los ingredientes de una receta los usan las dos pantallas
    Route::get('produccion/ingredientes/{producto}', [ProduccionController::class, 'ingredientes'])->name('produccion.ingredientes')
        ->middleware('modulo:produccion.produccion,produccion.recetas');
    Route::middleware(['modulo:produccion.produccion'])->group(function () {
        Route::get('produccion/{produccion}',     [ProduccionController::class, 'show'])->name('produccion.show');
        Route::delete('produccion/{produccion}',  [ProduccionController::class, 'destroy'])->name('produccion.destroy');
    });

    // ── Módulo: Compras ──────────────────────────────────────────
    Route::middleware(['modulo:compras.proveedores'])->group(function () {
        Route::put('proveedores/{proveedor}/toggle-estado', [ProveedoresController::class, 'toggleEstado'])->name('proveedores.toggle-estado');
        Route::resource('proveedores', ProveedoresController::class)
            ->parameters(['proveedores' => 'proveedor']);
    });
    Route::middleware(['modulo:compras.compras'])->group(function () {
        Route::resource('compras', ComprasController::class)->only(['index', 'create', 'store', 'show']);
        Route::get('compras/{compra}/recibir', [ComprasController::class, 'recibirForm'])->name('compras.recibir.form');
        Route::put('compras/{compra}/recibir', [ComprasController::class, 'recibir'])->name('compras.recibir');
        Route::put('compras/{compra}/anular',  [ComprasController::class, 'anular'])->name('compras.anular');
    });
    Route::middleware(['modulo:compras.ordenes'])->group(function () {
        Route::get('ordenes-automaticas',  [OrdenesAutomaticasController::class, 'index'])->name('ordenes-automaticas.index');
        Route::post('ordenes-automaticas/convertir-varias', [OrdenesAutomaticasController::class, 'convertirVarias'])->name('ordenes-automaticas.convertir-varias');
        Route::post('ordenes-automaticas/generar', [OrdenesAutomaticasController::class, 'generar'])->name('ordenes-automaticas.generar');
        Route::post('ordenes-automaticas/{ordenAutomatica}/convertir', [OrdenesAutomaticasController::class, 'convertir'])->name('ordenes-automaticas.convertir');
        Route::post('ordenes-automaticas/{ordenAutomatica}/descartar', [OrdenesAutomaticasController::class, 'descartar'])->name('ordenes-automaticas.descartar');
    });

    // ── Módulo: Clientes ─────────────────────────────────────────
    Route::middleware(['modulo:clientes'])->group(function () {
        Route::put('clientes/{cliente}/estado', [ClientesController::class, 'toggleEstado'])->name('clientes.toggle-estado');
        Route::resource('clientes', ClientesController::class);
    });

    // ── Módulo: Ventas ───────────────────────────────────────────
    Route::middleware(['modulo:ventas'])->group(function () {
        Route::get('ventas/exportar-excel', [VentasController::class, 'exportarExcel'])->name('ventas.exportar-excel');
        // Las ventas no se eliminan: se anulan (queda el registro y el stock vuelve)
        Route::resource('ventas', VentasController::class)->only(['index', 'create', 'store', 'show']);
        Route::get('ventas/{venta}/ticket', [VentasController::class, 'ticket'])->name('ventas.ticket');
        Route::put('ventas/{venta}/anular', [VentasController::class, 'anular'])->name('ventas.anular');
        Route::get('ventas/{venta}/pdf', [VentasController::class, 'pdf'])->name('ventas.pdf');
    });

    // ── Módulo: Reportes ─────────────────────────────────────────
    Route::get('reportes', [ReportesController::class, 'index'])->name('reportes.index')
        ->middleware('modulo:reportes.resumen');
    Route::middleware(['modulo:reportes.stock'])->group(function () {
        Route::get('reportes/stock',        [ReportesController::class, 'stock'])->name('reportes.stock');
        Route::get('reportes/stock/pdf',    [ReportesController::class, 'stockPdf'])->name('reportes.stock.pdf');
        Route::get('reportes/stock/excel',  [ReportesController::class, 'stockExcel'])->name('reportes.stock.excel');
    });
    Route::middleware(['modulo:reportes.cierre'])->group(function () {
        Route::get('reportes/cierre',        [\App\Http\Controllers\CierreInventarioController::class, 'index'])->name('reportes.cierre');
        Route::post('reportes/cierre',       [\App\Http\Controllers\CierreInventarioController::class, 'guardar'])->name('reportes.cierre.guardar');
        Route::get('reportes/cierre/pdf',    [\App\Http\Controllers\CierreInventarioController::class, 'pdf'])->name('reportes.cierre.pdf');
        Route::get('reportes/cierre/excel',  [\App\Http\Controllers\CierreInventarioController::class, 'excel'])->name('reportes.cierre.excel');
    });
    Route::middleware(['modulo:reportes.ventas'])->group(function () {
        Route::get('reportes/ventas',        [\App\Http\Controllers\ReportesGestionController::class, 'ventas'])->name('reportes.ventas');
        Route::get('reportes/ventas/pdf',    [\App\Http\Controllers\ReportesGestionController::class, 'ventasPdf'])->name('reportes.ventas.pdf');
        Route::get('reportes/ventas/excel',  [\App\Http\Controllers\ReportesGestionController::class, 'ventasExcel'])->name('reportes.ventas.excel');
    });
    Route::middleware(['modulo:reportes.mermas'])->group(function () {
        Route::get('reportes/mermas',        [\App\Http\Controllers\ReportesGestionController::class, 'mermas'])->name('reportes.mermas');
        Route::get('reportes/mermas/pdf',    [\App\Http\Controllers\ReportesGestionController::class, 'mermasPdf'])->name('reportes.mermas.pdf');
        Route::get('reportes/mermas/excel',  [\App\Http\Controllers\ReportesGestionController::class, 'mermasExcel'])->name('reportes.mermas.excel');
    });
    Route::middleware(['modulo:reportes.compras'])->group(function () {
        Route::get('reportes/compras',       [\App\Http\Controllers\ReportesGestionController::class, 'compras'])->name('reportes.compras');
        Route::get('reportes/compras/pdf',   [\App\Http\Controllers\ReportesGestionController::class, 'comprasPdf'])->name('reportes.compras.pdf');
        Route::get('reportes/compras/excel', [\App\Http\Controllers\ReportesGestionController::class, 'comprasExcel'])->name('reportes.compras.excel');
    });
    Route::middleware(['modulo:reportes.kardex'])->group(function () {
        Route::get('reportes/kardex',       [ReportesController::class, 'kardex'])->name('reportes.kardex');
        Route::get('reportes/kardex/pdf',   [ReportesController::class, 'kardexPdf'])->name('reportes.kardex.pdf');
        Route::get('reportes/kardex/excel', [ReportesController::class, 'kardexExcel'])->name('reportes.kardex.excel');
    });
});

// Auth routes (login/logout de Laravel Breeze o similar)
require __DIR__.'/auth.php';
