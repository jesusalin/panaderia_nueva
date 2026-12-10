<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Datos de ejemplo de la Panadería Muruwasi (Chorrillos).
 *
 * En vez de escribir stocks y movimientos "a mano" (que nunca cuadraban), este
 * seeder SIMULA los últimos 30 días de operación, día por día y en orden:
 *
 *   04:30  producción del día (descuenta insumos según la receta, sube productos)
 *   21:20  cierre diario del inventario (lo registra el almacenero)
 *   08:00  las órdenes automáticas de la noche anterior se convierten en compra
 *   11:00  llega el pedido: la compra se recibe y entra al stock
 *   06:45  pedidos fijos de clientes (bodega, colegio, restaurante) y ventas del mostrador
 *   17:00  mermas ocasionales (huevos rotos, leche vencida…)
 *   19:30  conteo físico semanal de los 10 insumos de control con su ajuste
 *          (el PER baja semana a semana: 40 % → 30 % → 20 % → 10 %)
 *   21:00  revisión de stock bajo: orden automática para cada insumo en su mínimo
 *
 * Quedan listos para la demostración: órdenes pendientes (con y sin proveedor),
 * una orden descartada, una compra registrada que aún no llega, una que llegó
 * incompleta (con su nota) y otra anulada, compras del mismo insumo a distintos
 * proveedores (precios por proveedor), mermas de insumos y de productos, una
 * venta anulada, insumos y un producto bajo su mínimo, cinco conteos físicos con
 * la causa de cada diferencia, un día con mermas fuertes (corte de luz), más ventas
 * los fines de semana y el cierre diario de cada noche con su tiempo (indicador TCI).
 *
 * Personal: Elena (admin), Pedro (almacenero, el usuario de la tesis), Carlos
 * (ayudante de almacén), Luis (panadero), María y Karen (ventas) y Jorge (caja,
 * sin actividad). Cada uno tiene solo las pantallas de su puesto y, dentro de
 * ellas, se le quitan las acciones que no le corresponden (Usuario::ACCIONES).
 *
 * Cada operación se registra EXACTAMENTE como lo hace el sistema (mismo IGV, mismo
 * número de venta, mismas observaciones, mismo cálculo de receta), así que:
 *   - el stock final de cada insumo y producto = la suma de sus movimientos,
 *   - el Reporte de Kardex siempre dice "el kardex cuadra",
 *   - los totales de compras y ventas coinciden con sus detalles.
 *
 * Es reproducible (semilla fija): siempre genera los mismos datos, con fechas
 * relativas a HOY (solo hasta la hora actual).
 */
class DatabaseSeeder extends Seeder
{
    /** Días simulados (el último es hoy). */
    private const DIAS = 30;

    /** Los 10 insumos fijos del conteo físico (sección 5 de la ficha / PER). */
    private const INSUMOS_CONTEO = [
        'harina', 'azucar', 'sal', 'levadura', 'manteca',
        'mantequilla', 'huevos', 'leche', 'aceite', 'margarina',
    ];

    private Carbon $ahora;
    private Carbon $cursor;              // último instante registrado (orden cronológico estricto)
    private array $u = [];               // usuario => id
    private array $mp = [];              // código => [id, nombre, unidad, proveedor, ...]
    private array $pr = [];              // código => [id, nombre, precio, ...]
    private array $recetas = [];         // código producto => [rend, [código insumo => cantidad]]
    private array $stockMp = [];         // código => float
    private array $costoMp = [];         // código => costo promedio ponderado (lo que vale lo que hay)
    private array $precioMp = [];        // código => último precio pagado (base para el precio de la próxima compra)
    private array $stockPr = [];         // código => int
    private array $movimientos = [];     // filas de movimientos_inventario (en orden)
    private array $kardex = [];          // filas de kardex_productos (en orden)
    private array $ordenPendiente = [];  // código => id de orden que queda pendiente
    private array $porConvertir = [];    // código => id de orden generada anoche (se convierte hoy)
    private array $porRecibir = [];      // compras ya hechas que llegan en la próxima recepción
    private bool  $hayDescartada = false;
    private array $clientes = [];
    private array $docProveedor = [];    // código proveedor => correlativo de factura
    private array $idProveedor = [];     // código proveedor => id
    private ?array $ultimaVenta = null;  // la última venta del mostrador (para el ejemplo de anulación)
    private ?int $compraAnular = null;
    private array $actividad = [];       // historial de actividad (se guarda al final)
    private const IP = ['admin' => '192.168.1.10', 'almacenero' => '192.168.1.21', 'cmamani' => '192.168.1.22', 'lhuaman' => '192.168.1.23',
                        'mquispe' => '192.168.1.31', 'jrojas' => '192.168.1.32', 'kflores' => '192.168.1.33'];

    public function run(): void
    {
        mt_srand(2026);
        $this->ahora  = now();
        $this->cursor = now()->subDays(self::DIAS + 1)->startOfDay();

        $this->rolesUnidadesUsuarios();
        $this->catalogo();
        $this->simular();
        $this->proveedoresPorInsumo();
        $this->guardarSaldos();
        $this->cierresDiarios();
        $this->sesionesYAccesos();
    }

    // ═══════════════════════════════════════════════════════════════════
    // ROLES, UNIDADES, USUARIOS Y PERMISOS
    // ═══════════════════════════════════════════════════════════════════
    private function rolesUnidadesUsuarios(): void
    {
        // El rol "admin" y el usuario admin/admin123 se crean en la migración 000014;
        // el usuario "almacenero" (almacenero123) en la 000017. Aquí se garantiza el rol
        // "usuario", se completan esos dos y se agrega el resto del personal.
        if (!DB::table('roles')->where('nombre', 'usuario')->exists()) {
            DB::table('roles')->insert([
                'nombre'      => 'usuario',
                'descripcion' => 'Acceso según los permisos que le asigne el administrador',
            ]);
        }

        DB::table('unidades_medida')->insert([
            ['nombre' => 'kilogramo', 'abreviatura' => 'kg'],
            ['nombre' => 'gramo',     'abreviatura' => 'g'],
            ['nombre' => 'litro',     'abreviatura' => 'L'],
            ['nombre' => 'mililitro', 'abreviatura' => 'mL'],
            ['nombre' => 'unidad',    'abreviatura' => 'und'],
            ['nombre' => 'bolsa',     'abreviatura' => 'bol'],
            ['nombre' => 'caja',      'abreviatura' => 'cja'],
        ]);

        $idRolUsuario = DB::table('roles')->where('nombre', 'usuario')->value('id');
        $alta = $this->ahora->copy()->subDays(self::DIAS + 5);

        // ── Personal de la panadería ──
        // admin y almacenero ya existen (migraciones 000014 y 000017): se completan sus datos.
        // Contraseñas de la demo: admin123, almacenero123, almacen123, panadero123, ventas123, caja123.
        DB::table('usuarios')->where('usuario', 'admin')->update([
            'nombre' => 'Elena Vargas', 'apodo' => 'Administración', 'email' => 'elena.vargas@muruwasi.pe',
            'created_at' => $this->ahora->copy()->subDays(90), 'updated_at' => $alta,
        ]);
        // El usuario de la tesis: el que maneja el almacén de insumos
        DB::table('usuarios')->where('usuario', 'almacenero')->update([
            'nombre' => 'Pedro Ramos', 'apodo' => 'Almacén', 'email' => 'pedro.ramos@muruwasi.pe',
            'created_at' => $this->ahora->copy()->subDays(60), 'updated_at' => $alta,
        ]);
        $nuevo = fn (string $nombre, string $apodo, string $usuario, string $email, string $clave, int $diasAlta, array $extra = []) => array_merge([
            'nombre' => $nombre, 'apodo' => $apodo, 'usuario' => $usuario, 'email' => $email,
            'password' => Hash::make($clave), 'id_rol' => $idRolUsuario, 'estado' => 'activo', 'debe_cambiar_password' => false,
            'created_at' => $this->ahora->copy()->subDays($diasAlta), 'updated_at' => $this->ahora->copy()->subDays($diasAlta),
        ], $extra);
        DB::table('usuarios')->insert([
            // Ayudante de almacén: recibe la mercadería, cuenta y hornea en el turno de la mañana
            $nuevo('Carlos Mamani', 'Ayudante de almacén', 'cmamani', 'carlos.mamani@muruwasi.pe', 'almacen123', 40),
            // Maestro panadero: produce cada madrugada según las recetas
            $nuevo('Luis Huamán', 'Maestro panadero', 'lhuaman', 'luis.huaman@muruwasi.pe', 'panadero123', 50),
            // Vendedora del mostrador
            $nuevo('María Quispe', 'Ventas', 'mquispe', 'maria.quispe@muruwasi.pe', 'ventas123', 30),
            // Cajero de reemplazo que dejó de venir: su cuenta sigue activa pero no entra hace más de 30 días
            // (ejemplo de "Sin actividad" en Usuarios y la sugerencia de desactivarlo)
            $nuevo('Jorge Rojas', 'Caja 2', 'jrojas', 'jorge.rojas@muruwasi.pe', 'caja123', 70),
            // Recién contratada: el admin le dio una contraseña temporal y aún no ha entrado
            $nuevo('Karen Flores', 'Ventas tarde', 'kflores', 'karen.flores@muruwasi.pe', 'temporal123', 1, ['debe_cambiar_password' => true]),
        ]);

        foreach (array_keys(self::IP) as $usuario) {
            $this->u[$usuario] = DB::table('usuarios')->where('usuario', $usuario)->value('id');
        }

        // ── Qué puede usar cada uno (ver Usuario::PERMISOS) y qué acciones se le quitan ──
        // "sin:pantalla.accion" = tiene la pantalla pero no puede hacer esa acción (Usuario::ACCIONES).
        $permisos = [
            // Pedro (tesis): todo lo del inventario de insumos. Nada de ventas, clientes ni catálogo de venta.
            'almacenero' => [
                'inventario.materia_prima', 'inventario.movimientos', 'inventario.conteo', 'inventario.kardex',
                'compras.proveedores', 'compras.compras', 'compras.ordenes',
                'produccion.produccion', 'produccion.recetas',
                'reportes.resumen', 'reportes.stock', 'reportes.cierre', 'reportes.kardex', 'reportes.mermas', 'reportes.compras',
            ],
            // Carlos: recibe compras, cuenta, registra mermas y produce; no crea insumos ni compras, ni anula
            'cmamani' => [
                'inventario.materia_prima', 'inventario.movimientos', 'inventario.conteo',
                'compras.compras', 'produccion.produccion', 'reportes.stock', 'reportes.kardex',
                'sin:inventario.materia_prima.editar', 'sin:compras.compras.registrar', 'sin:compras.compras.anular',
                'sin:produccion.produccion.anular',
            ],
            // Luis: produce y mantiene las recetas; ve los insumos pero no los edita
            'lhuaman' => [
                'produccion.produccion', 'produccion.recetas', 'catalogo.productos', 'inventario.materia_prima', 'inventario.kardex',
                'sin:catalogo.productos.editar', 'sin:inventario.materia_prima.editar', 'sin:produccion.produccion.anular',
            ],
            // María: vende desde Productos y registra las mermas de pan; no edita productos ni anula ventas
            'mquispe' => [
                'catalogo.productos', 'ventas', 'clientes', 'reportes.ventas',
                'sin:catalogo.productos.editar', 'sin:ventas.anular',
            ],
            'jrojas'  => ['catalogo.productos', 'ventas', 'clientes', 'sin:catalogo.productos.editar', 'sin:catalogo.productos.ajustar', 'sin:ventas.anular', 'sin:clientes.editar'],
            'kflores' => ['catalogo.productos', 'ventas', 'clientes', 'sin:catalogo.productos.editar', 'sin:ventas.anular'],
        ];
        foreach ($permisos as $usuario => $claves) {
            // El almacenero traía de las migraciones permisos de más (p. ej. Reporte de Ventas): se reemplazan
            DB::table('permisos_usuario')->where('id_usuario', $this->u[$usuario])->delete();
            DB::table('permisos_usuario')->insert(array_map(fn ($c) => [
                'id_usuario' => $this->u[$usuario], 'modulo' => $c, 'created_at' => $alta,
            ], $claves));
        }
    }

    // ═══════════════════════════════════════════════════════════════════
    // CATÁLOGO: categorías, proveedores, insumos, productos, recetas, clientes
    // ═══════════════════════════════════════════════════════════════════
    private function catalogo(): void
    {
        $alta = $this->ahora->copy()->subDays(self::DIAS)->startOfDay();
        $ts = ['created_at' => $alta, 'updated_at' => $alta];
        $unidad = DB::table('unidades_medida')->pluck('id', 'abreviatura');

        // ── Categorías ──
        $categorias = [
            'panes'     => ['Panes', 'Panes del día: francés, ciabatta, yema, chancay, integral y molde', 'fa-bread-slice', '#d4880f'],
            'pasteleria'=> ['Pastelería', 'Tortas y kekes enteros', 'fa-birthday-cake', '#e84393'],
            'dulces'    => ['Galletas y dulces', 'Alfajores y galletas por unidad', 'fa-cookie-bite', '#6d4c41'],
            'salados'   => ['Salados', 'Empanadas horneadas', 'fa-cheese', '#c0392b'],
        ];
        $idCat = [];
        foreach ($categorias as $c => [$nombre, $desc, $icono, $color]) {
            $idCat[$c] = DB::table('categorias')->insertGetId(['nombre' => $nombre, 'descripcion' => $desc, 'icono' => $icono, 'color' => $color, 'estado' => 'activo'] + $ts);
        }

        // ── Proveedores (nombres y RUC de ejemplo) ──
        $proveedores = [
            'molino'   => ['Molinos del Pacífico S.A.C.',        '20601234561', 'Av. Defensores del Morro 1520, Chorrillos', '01-251-4400', 'ventas@molinospacifico.pe',  'Roberto Sánchez'],
            'lacteos'  => ['Distribuidora Lácteos Andinos E.I.R.L.', '20602345672', 'Jr. Sáenz Peña 318, Barranco',            '01-247-8812', 'pedidos@lacteosandinos.pe',  'Ana Torres'],
            'granja'   => ['Granja Avícola Los Pinos S.R.L.',     '20603456783', 'Carretera Panamericana Sur km 32, Lurín',   '01-430-1290', 'ventas@granjalospinos.pe',   'Luis Pérez'],
            'insumos'  => ['Insumos Panaderos Lima S.A.C.',       '20604567894', 'Av. Huaylas 2245, Chorrillos',             '01-254-6603', 'atencion@insumospanaderos.pe','Carmen Rojas'],
            'mercado'  => ['Mercado Mayorista Santa Anita – Puesto 48', '10456789012', 'Av. La Cultura s/n, Santa Anita',      '987 654 321', null,                         'Don Julio Huamán'],
        ];
        $idProv = [];
        foreach ($proveedores as $c => [$nombre, $ruc, $dir, $tel, $email, $contacto]) {
            $idProv[$c] = DB::table('proveedores')->insertGetId([
                'nombre' => $nombre, 'ruc' => $ruc, 'direccion' => $dir, 'telefono' => $tel,
                'email' => $email, 'contacto' => $contacto, 'estado' => 'activo',
            ] + $ts);
            $this->docProveedor[$c] = 100 + mt_rand(1, 400);
            $this->idProveedor[$c] = $idProv[$c];
        }

        // ── Insumos (33): código => [nombre, unidad, proveedor, costo S/ por unidad, presentación de compra] ──
        // La "presentación" es cómo se compra (saco de 50 kg, jaba de 180 huevos…):
        // la cantidad de reposición siempre es un múltiplo de ella.
        // "esencia" se deja SIN proveedor a propósito: muestra la validación de
        // Órdenes Automáticas cuando un insumo no tiene a quién comprarle.
        $insumos = [
            'harina'      => ['Harina de trigo panadera', 'kg',  'molino',  3.20, 50],
            'harina_int'  => ['Harina integral',          'kg',  'molino',  4.50, 5],
            'harina_pas'  => ['Harina pastelera',         'kg',  'molino',  3.80, 25],
            'azucar'      => ['Azúcar blanca',            'kg',  'molino',  3.60, 50],
            'azucar_rub'  => ['Azúcar rubia',             'kg',  'molino',  3.40, 5],
            'sal'         => ['Sal de mesa',              'kg',  'molino',  1.20, 5],
            'maicena'     => ['Maicena',                  'kg',  'molino',  7.50, 1],
            'avena'       => ['Avena en hojuelas',        'kg',  'molino',  6.50, 2],
            'levadura'    => ['Levadura seca instantánea','kg',  'insumos', 22.00, 0.5],
            'mejorador'   => ['Mejorador de masa',        'kg',  'insumos', 18.00, 1],
            'manteca'     => ['Manteca vegetal',          'kg',  'insumos',  8.50, 5],
            'margarina'   => ['Margarina',                'kg',  'insumos',  9.50, 5],
            'polvo'       => ['Polvo de hornear',         'kg',  'insumos', 14.00, 0.5],
            'cacao'       => ['Cacao en polvo',           'kg',  'insumos', 25.00, 1],
            'chocolate'   => ['Chocolate de cobertura',   'kg',  'insumos', 32.00, 1],
            'esencia'     => ['Esencia de vainilla',      'mL',  null,       0.08, 500],
            'ajonjoli'    => ['Ajonjolí',                 'kg',  'insumos', 16.00, 1],
            'anis'        => ['Anís en grano',            'kg',  'insumos', 30.00, 0.5],
            'canela'      => ['Canela molida',            'kg',  'insumos', 40.00, 0.25],
            'pasas'       => ['Pasas',                    'kg',  'insumos', 15.00, 1],
            'mantequilla' => ['Mantequilla',              'kg',  'lacteos', 28.00, 1],
            'leche'       => ['Leche fresca',             'L',   'lacteos',  4.20, 10],
            'leche_evap'  => ['Leche evaporada (lata)',   'und', 'lacteos',  4.30, 12],
            'leche_cond'  => ['Leche condensada (lata)',  'und', 'lacteos',  5.80, 12],
            'crema'       => ['Crema de leche',           'L',   'lacteos', 14.00, 2],
            'manjar'      => ['Manjar blanco',            'kg',  'lacteos', 12.00, 2],
            'huevos'      => ['Huevos',                   'und', 'granja',   0.55, 180],
            'pollo'       => ['Pechuga de pollo',         'kg',  'granja',  16.00, 3],
            'carne'       => ['Carne molida de res',      'kg',  'mercado', 26.00, 3],
            'cebolla'     => ['Cebolla roja',             'kg',  'mercado',  3.20, 5],
            'aceitunas'   => ['Aceitunas de botija',      'kg',  'mercado', 18.00, 1],
            'naranjas'    => ['Naranjas',                 'kg',  'mercado',  3.50, 5],
            'aceite'      => ['Aceite vegetal',           'L',   'mercado',  9.00, 5],
        ];

        // ── Productos: código => [categoría, nombre, descripción, precio, stock mínimo, objetivo, demanda diaria] ──
        // "objetivo": hasta cuánto se produce cada mañana; "demanda": venta diaria
        // aproximada (con ella se calculan el stock mínimo y la reposición de insumos).
        $productos = [
            'frances'   => ['panes',      'Pan francés',          'Pan crocante de masa simple',               0.20,  40, 480, 330],
            'ciabatta'  => ['panes',      'Pan ciabatta',         'Pan rústico con aceite de oliva',           0.40,  10,  90,  65],
            'yema'      => ['panes',      'Pan de yema',          'Pan dulce y suave con yema de huevo',       0.40,  10, 100,  55],
            'chancay'   => ['panes',      'Pan chancay',          'Pan dulce con anís, típico de Chancay',     0.50,   4,  20,  10],
            'integral'  => ['panes',      'Pan integral',         'Pan de harina integral con ajonjolí',       0.40,   3,  15,   8],
            'molde'     => ['panes',      'Pan de molde',         'Pan de molde blanco (500 g)',               8.50,   3,   8,   3],
            'torta_choc'=> ['pasteleria', 'Torta de chocolate',   'Torta húmeda con cobertura de chocolate',  55.00,   1,   3,   1],
            'tres_leches'=>['pasteleria', 'Torta tres leches',    'Bizcocho bañado en tres leches',           60.00,   2,   3,   1],
            'keke'      => ['pasteleria', 'Keke de naranja',      'Keke casero de naranja con pasas',         18.00,   1,   4,   1],
            'alfajor'   => ['dulces',     'Alfajor de maicena',   'Alfajor relleno de manjar blanco',          1.50,  15,  30,   8],
            'galleta'   => ['dulces',     'Galleta de avena',     'Galleta de avena con pasas y canela',       1.00,  10,  25,   6],
            'emp_carne' => ['salados',    'Empanada de carne',    'Empanada horneada de carne con aceituna',   4.00,   6,  20,   6],
            'emp_pollo' => ['salados',    'Empanada de pollo',    'Empanada horneada de pollo',                4.00,   6,  20,   6],
        ];

        // ── Recetas: producto => [rendimiento, [insumo => cantidad por receta]] ──
        $this->recetas = [
            'frances'    => [100, ['harina' => 3.000, 'sal' => 0.060, 'levadura' => 0.030, 'mejorador' => 0.030, 'manteca' => 0.060, 'azucar' => 0.030]],
            'ciabatta'   => [50,  ['harina' => 2.500, 'sal' => 0.050, 'levadura' => 0.025, 'aceite' => 0.100]],
            'yema'       => [60,  ['harina' => 2.000, 'azucar' => 0.300, 'huevos' => 6, 'margarina' => 0.200, 'levadura' => 0.030, 'leche' => 0.300, 'sal' => 0.030]],
            'chancay'    => [50,  ['harina' => 2.000, 'azucar' => 0.400, 'manteca' => 0.250, 'huevos' => 4, 'anis' => 0.020, 'levadura' => 0.030, 'sal' => 0.020]],
            'integral'   => [50,  ['harina_int' => 1.500, 'harina' => 0.500, 'levadura' => 0.025, 'sal' => 0.030, 'ajonjoli' => 0.050, 'azucar_rub' => 0.080, 'aceite' => 0.050]],
            'molde'      => [10,  ['harina' => 5.000, 'azucar' => 0.250, 'sal' => 0.100, 'levadura' => 0.080, 'margarina' => 0.300, 'leche' => 0.500, 'mejorador' => 0.040]],
            'torta_choc' => [1,   ['harina_pas' => 0.400, 'azucar' => 0.350, 'cacao' => 0.080, 'huevos' => 6, 'mantequilla' => 0.200, 'polvo' => 0.015, 'leche' => 0.250, 'chocolate' => 0.300, 'esencia' => 10]],
            'tres_leches'=> [1,   ['harina_pas' => 0.300, 'azucar' => 0.300, 'huevos' => 8, 'leche_evap' => 1, 'leche_cond' => 1, 'crema' => 0.250, 'esencia' => 10, 'polvo' => 0.010]],
            'keke'       => [2,   ['harina_pas' => 0.500, 'azucar' => 0.400, 'huevos' => 6, 'margarina' => 0.250, 'naranjas' => 0.500, 'polvo' => 0.020, 'pasas' => 0.100]],
            'alfajor'    => [40,  ['maicena' => 0.500, 'harina_pas' => 0.250, 'mantequilla' => 0.300, 'azucar' => 0.150, 'huevos' => 3, 'manjar' => 0.600, 'polvo' => 0.010]],
            'galleta'    => [50,  ['avena' => 0.600, 'harina_pas' => 0.400, 'azucar_rub' => 0.300, 'margarina' => 0.300, 'huevos' => 3, 'canela' => 0.010, 'pasas' => 0.150, 'polvo' => 0.010]],
            'emp_carne'  => [30,  ['harina' => 1.500, 'manteca' => 0.400, 'sal' => 0.020, 'carne' => 1.200, 'cebolla' => 1.000, 'aceitunas' => 0.200, 'huevos' => 4, 'aceite' => 0.100]],
            'emp_pollo'  => [30,  ['harina' => 1.500, 'manteca' => 0.400, 'sal' => 0.020, 'pollo' => 1.200, 'cebolla' => 0.800, 'aceitunas' => 0.150, 'huevos' => 4, 'aceite' => 0.100]],
        ];

        // Consumo diario estimado de cada insumo (según la demanda y las recetas) y lo
        // máximo que puede pedir la producción de un día (todas las tandas a la vez).
        //   stock mínimo = lo mayor entre 2 días de consumo y un día de producción completo
        //   reposición   = 6 días de consumo, redondeado a la presentación de compra
        $consumo = array_fill_keys(array_keys($insumos), 0.0);
        $maxDia  = array_fill_keys(array_keys($insumos), 0.0);
        foreach ($this->recetas as $p => [$rend, $items]) {
            foreach ($items as $i => $cant) {
                $consumo[$i] += $productos[$p][6] / $rend * $cant;
                $maxDia[$i]  += ceil($productos[$p][5] / $rend) * $cant;
            }
        }

        foreach ($insumos as $c => [$nombre, $abrev, $prov, $costo, $presentacion]) {
            $minimo     = $this->redondear(max(2 * $consumo[$c], $maxDia[$c]), $abrev);
            $reposicion = max(1, ceil(6 * $consumo[$c] / $presentacion)) * $presentacion;
            $inicial    = $this->redondear($minimo + (30 + mt_rand(0, 70)) / 100 * $reposicion, $abrev);

            $id = DB::table('materia_prima')->insertGetId([
                'nombre' => $nombre, 'id_unidad' => $unidad[$abrev],
                'id_proveedor' => $prov ? $idProv[$prov] : null,
                'stock_actual' => $inicial, 'stock_minimo' => $minimo,
                'cantidad_reposicion' => $prov ? $reposicion : null,
                'costo_unitario' => $costo, 'estado' => 'activo',
                'es_control' => in_array($c, self::INSUMOS_CONTEO, true),   // los 10 del conteo del PER
            ] + $ts);

            $this->mp[$c] = ['id' => $id, 'nombre' => $nombre, 'unidad' => $abrev, 'prov' => $prov,
                             'id_prov' => $prov ? $idProv[$prov] : null, 'minimo' => $minimo, 'repo' => $reposicion];
            $this->stockMp[$c] = $inicial;
            $this->costoMp[$c] = $costo;
            $this->precioMp[$c] = $costo;
        }

        foreach ($productos as $c => [$cat, $nombre, $desc, $precio, $minimo, $objetivo, $demanda]) {
            // Costo de producción = costo de los insumos de la receta / rendimiento
            [$rend, $items] = $this->recetas[$c];
            $costo = 0;
            foreach ($items as $i => $cant) $costo += $cant * $insumos[$i][3];
            $inicial = (int) round($objetivo * 0.6);

            $id = DB::table('productos')->insertGetId([
                'id_categoria' => $idCat[$cat], 'nombre' => $nombre, 'descripcion' => $desc,
                'precio_venta' => $precio, 'costo_produccion' => round($costo / $rend, 2),
                'stock_actual' => $inicial, 'stock_minimo' => $minimo, 'estado' => 'activo',
                'imagen' => \App\Support\FotosEjemplo::porProducto()[$nombre] ?? null,   // foto real (config/fotos_ejemplo.php)
            ] + $ts);
            $this->pr[$c] = ['id' => $id, 'nombre' => $nombre, 'precio' => $precio, 'objetivo' => $objetivo];
            $this->stockPr[$c] = $inicial;
        }

        foreach ($this->recetas as $p => [$rend, $items]) {
            $idReceta = DB::table('recetas')->insertGetId([
                'id_producto' => $this->pr[$p]['id'], 'rendimiento' => $rend,
                'descripcion' => "Receta para {$rend} " . ($rend === 1 ? 'unidad' : 'unidades') . " de {$this->pr[$p]['nombre']}",
            ] + $ts);
            foreach ($items as $i => $cant) {
                DB::table('receta_detalles')->insert(['id_receta' => $idReceta, 'id_materia' => $this->mp[$i]['id'], 'cantidad' => $cant] + $ts);
            }
        }

        // ── Clientes (el id 1 debe ser "Cliente General": las ventas sin cliente usan ese) ──
        $clientes = [
            'general'  => ['Cliente General',          'particular',  null,          null,       null,         null,                      null,                    null,         null],
            'bodega'   => ['Bodega La Esquina',        'bodega',      null,          '45678901', '998 877 665', null,                     'Jr. Las Flores 456',    'Chorrillos', 'Esquina con Jr. Los Pinos'],
            'colegio'  => ['I.E.P. San Luis',          'colegio',     '20111222333', null,       '01-567-8901', 'compras@sanluis.edu.pe', 'Av. Los Alumnos 123',   'Chorrillos', 'Frente al parque'],
            'resto'    => ['Restaurante El Chorrillano','restaurante','20555666777', null,       '01-251-3344', 'pedidos@elchorrillano.pe','Malecón Grau 610',     'Chorrillos', 'Cerca del muelle de pescadores'],
            'juan'     => ['Juan Flores',              'particular',  null,          '12345678', '987 654 321', null,                     null,                    'Chorrillos', null],
            'rosa'     => ['Rosa Mamani',              'particular',  null,          '87654321', '976 543 210', null,                     null,                    'Barranco',   null],
        ];
        foreach ($clientes as $c => [$nombre, $tipo, $ruc, $dni, $tel, $email, $dir, $dist, $ref]) {
            $this->clientes[$c] = DB::table('clientes')->insertGetId([
                'nombre' => $nombre, 'tipo' => $tipo, 'ruc' => $ruc, 'dni' => $dni, 'telefono' => $tel,
                'email' => $email, 'direccion' => $dir, 'distrito' => $dist, 'referencia' => $ref, 'estado' => 'activo',
            ] + $ts);
        }
        // Persona de contacto y notas del pedido fijo
        foreach ([
            'bodega'  => ['Sra. Carmen (dueña)', 'Pedido fijo de pan francés y de yema a las 6:45 am. Paga en efectivo.'],
            'colegio' => ['Lic. Patricia Ruiz (logística)', 'Desayuno escolar de lunes a viernes. Pide con un día de anticipación.'],
            'resto'   => ['Chef Marco', 'Pan para el almuerzo; los fines de semana pide más.'],
        ] as $c => [$contacto, $notas]) {
            DB::table('clientes')->where('id', $this->clientes[$c])->update(['contacto' => $contacto, 'notas' => $notas]);
        }
    }

    // ═══════════════════════════════════════════════════════════════════
    // SIMULACIÓN DE LAS ÚLTIMAS 2 SEMANAS
    // ═══════════════════════════════════════════════════════════════════
    private function simular(): void
    {
        for ($d = 0; $d < self::DIAS; $d++) {
            $dia = $this->ahora->copy()->startOfDay()->subDays(self::DIAS - 1 - $d);
            $h = fn (int $hh, int $mm = 0) => $dia->copy()->setTime($hh, $mm);
            $hace = self::DIAS - 1 - $d;   // 0 = hoy, 1 = ayer…

            // Todos los eventos del día se ordenan por hora y se ejecutan en ese orden,
            // así el kardex muestra cada movimiento a la hora en que de verdad ocurrió.
            $eventos = [
                [$h(4, 30), fn () => $this->produccionDelDia($dia, $d)],
                [$h(8, 0),  fn () => $this->convertirOrdenes($dia, $d)],
                [$h(11, 0), fn () => $this->recibirPendientes($h(11, 0))],
                [$h(17, 0), fn () => $this->mermas($dia, $d)],
                [$h(21, 0), fn () => $this->generarOrdenes($dia, $d)],
            ];
            foreach ($this->planVentas($dia) as $venta) {
                $eventos[] = [$venta[0], fn () => $this->registrarVenta(...$venta)];
            }
            // Compra semanal de harina y azúcar con factura (la de ayer todavía no llega)
            if (in_array($hace, [24, 17, 10, 1], true)) {
                $eventos[] = [$h(15, 0), fn () => $this->compraManual($dia, $d)];
                $eventos[] = [$h(16, 30), fn () => $this->recibirPendientes($h(16, 30))];
            }
            // Conteo físico semanal de los 10 insumos de control, con la causa de cada diferencia.
            // El PER baja semana a semana (40 % → 30 % → 20 % → 10 % → 10 %): el almacén se ordena con el sistema.
            $conteos = [
                26 => [['huevos' => -10, 'azucar' => -0.6, 'leche' => -1.5, 'manteca' => 0.4], ['huevos' => 'merma', 'azucar' => 'produccion', 'leche' => 'merma', 'manteca' => 'conteo']],
                19 => [['huevos' => -6, 'harina' => -1.2, 'levadura' => -0.05], ['huevos' => 'merma', 'harina' => 'produccion', 'levadura' => 'otro']],
                12 => [['margarina' => -0.3, 'sal' => 0.2], ['margarina' => 'compra', 'sal' => 'conteo']],
                5  => [['huevos' => -4], ['huevos' => 'merma']],
            ];
            if (isset($conteos[$hace])) {
                [$dif, $causa] = $conteos[$hace];
                $eventos[] = [$h(19, 30), fn () => $this->conteoFisico($h(19, 30), $dif, $causa)];
            }
            if ($hace === 1) {
                // Último conteo (ayer): solo 1 no coincide
                $eventos[] = [$h(19, 30), fn () => $this->conteoFisico($h(19, 30), ['harina' => -0.8], ['harina' => 'merma'])];
                // Ayer se malogró mantequilla y se rompió un frasco de esencia: ambos quedan en
                // su mínimo y sus órdenes quedan pendientes (con proveedor / sin proveedor)
                $eventos[] = [$h(20, 40), fn () => $this->mermaEspecial($h(20, 40), 'mantequilla', 'En mal estado (humedad, plagas, frío) — se cortó la cadena de frío')];
                $eventos[] = [$h(20, 45), fn () => $this->mermaEspecial($h(20, 45), 'esencia', 'Se rompió o derramó — frasco de esencia de vainilla roto')];
            }

            // Compras a otros proveedores (historial real para comparar precios en la ficha del insumo)
            $otras = [
                22 => ['mercado', [['margarina', 5, 8.40]], 'Margarina en el mercado: más barata que la de siempre', [10, 0], [11, 30]],
                20 => ['mercado', [['leche', 20, 3.95]], 'Leche fresca del mercado (Lácteos Andinos no repartió)', [9, 30], [10, 40]],
                17 => ['insumos', [['azucar', 25, 3.80]], 'Azúcar de Insumos Lima: el molino no tenía stock', [10, 0], [12, 0]],
                15 => ['molino', [['levadura', 0.5, 23.80]], 'Levadura del molino (más cara, era urgente)', [8, 45], [10, 15]],
                8  => ['mercado', [['huevos', 180, round($this->precioMp['huevos'] * 1.12, 2)]], 'La granja no tenía huevos: se compró en el mercado', [15, 30], [16, 40]],
                4  => ['insumos', [['harina', 50, round($this->precioMp['harina'] * 1.05, 2)]], 'Saco de harina de otro proveedor (prueba de precio)', [10, 0], [12, 15]],
            ];
            if (isset($otras[$hace])) {
                [$prov, $items, $obs, $hc, $hl] = $otras[$hace];
                $this->compraYLlegada($eventos, $h(...$hc), $prov, $items, $obs, $h(...$hl));
            }
            // Recepción parcial: llegó menos de lo pedido, con su nota
            if ($hace === 6) {
                $this->compraYLlegada($eventos, $h(8, 30), 'lacteos', [['leche', 30, $this->precioMp['leche']], ['crema', 2, $this->precioMp['crema']]],
                    'Pedido semanal de lácteos', $h(11, 30), [24, 2], 'Llegaron 24 L de leche de 30: el proveedor trae el resto la próxima semana');
            }
            // Compra que nunca llegó y se anuló
            if ($hace === 3) {
                $eventos[] = [$h(9, 0), function () use ($h) { $this->compraAnular = $this->compraA($h(9, 0), 'granja', [['pollo', 6, $this->precioMp['pollo']]], 'Pollo para empanadas', null); }];
            }
            if ($hace === 2 && $this->compraAnular) {
                $eventos[] = [$h(9, 10), fn () => $this->anularCompra($this->compraAnular, $h(9, 10), 'La granja no tenía pollo: se compró en el mercado')];
            }
            // Mermas de productos terminados
            if ($hace === 23) $eventos[] = [$h(20, 15), fn () => $this->mermaProducto($h(20, 15), 'frances', 20, 'pan del día anterior que ya no se vende (se venció)', 'mquispe')];
            if ($hace === 16) $eventos[] = [$h(19, 0),  fn () => $this->mermaProducto($h(19, 0), 'keke', 1, 'se aplastó al acomodarlo en la vitrina', 'kflores')];
            if ($hace === 9)  $eventos[] = [$h(20, 10), fn () => $this->mermaProducto($h(20, 10), 'frances', 15, 'pan del día anterior que ya no se vende (se venció)', 'mquispe')];
            if ($hace === 5)  $eventos[] = [$h(18, 20), fn () => $this->mermaProducto($h(18, 20), 'torta_choc', 1, 'se cayó al sacarla de la vitrina', 'mquispe')];
            if ($hace === 1)  $eventos[] = [$h(5, 10),  fn () => $this->mermaProducto($h(5, 10), 'emp_pollo', 2, 'se quemaron en el horno', 'lhuaman')];
            // Un día malo: se fue la luz toda la noche y se malograron varios insumos de frío
            if ($hace === 14) {
                $eventos[] = [$h(7, 40), fn () => $this->mermaEspecial($h(7, 40), 'leche', 'En mal estado (humedad, plagas, frío) — corte de luz en la noche, se cortó la cadena de frío', 6)];
                $eventos[] = [$h(7, 45), fn () => $this->mermaEspecial($h(7, 45), 'crema', 'En mal estado (humedad, plagas, frío) — corte de luz en la noche', 1)];
                $eventos[] = [$h(7, 50), fn () => $this->mermaEspecial($h(7, 50), 'mantequilla', 'En mal estado (humedad, plagas, frío) — corte de luz en la noche', 0.5)];
                $eventos[] = [$h(8, 0),  fn () => $this->mermaProducto($h(8, 0), 'tres_leches', 1, 'se malogró por el corte de luz (sin refrigeración)', 'mquispe')];
            }
            // Una venta cobrada dos veces: la administradora la anula
            if ($d === self::DIAS - 4) {
                $eventos[] = [$h(13, 20), fn () => $this->anularUltimaVenta($h(13, 20), 'Se registró dos veces la misma venta')];
            }

            usort($eventos, fn ($a, $b) => $a[0] <=> $b[0]);   // orden estable (PHP 8)
            foreach ($eventos as [, $evento]) $evento();
        }
    }

    /** 04:30 — Se produce cada producto hasta su "objetivo" del día (como en una panadería real). */
    private function produccionDelDia(Carbon $dia, int $d): void
    {
        $hora = $dia->copy()->setTime(4, 30);
        $usuario = $d % 3 === 2 ? 'cmamani' : 'lhuaman';   // el maestro panadero, y su ayudante cuando descansa

        foreach ($this->recetas as $p => [$rend, $items]) {
            // La torta tres leches deja de hacerse los últimos 3 días: queda bajo su
            // mínimo para mostrar la alerta de stock bajo de un producto.
            if ($p === 'tres_leches' && $d >= self::DIAS - 3) continue;

            $falta = $this->pr[$p]['objetivo'] - $this->stockPr[$p];
            if ($falta <= 0) continue;
            $lotes = (int) ceil($falta / $rend);

            // Solo lo que alcanzan los insumos
            foreach ($items as $i => $cant) {
                $lotes = min($lotes, (int) floor(($this->stockMp[$i] + 1e-9) / $cant));
            }
            if ($lotes <= 0) continue;

            $t = $this->tick($hora);
            if (!$t) return;
            $cantidad = $lotes * $rend;
            $idProd = DB::table('producciones')->insertGetId([
                'id_producto' => $this->pr[$p]['id'], 'id_usuario' => $this->u[$usuario],
                'cantidad' => $cantidad, 'fecha' => $dia->toDateString(),
                'observacion' => 'Producción del turno mañana', 'created_at' => $t, 'updated_at' => $t,
            ]);

            foreach ($items as $i => $cant) {
                $this->movimientoMp($i, 'salida', 'produccion', -round($cant * $lotes, 3), $idProd,
                    "Producción #{$idProd} — {$this->pr[$p]['nombre']}", $usuario, $t);
            }
            $this->movimientoPr($p, 'entrada', 'produccion', $cantidad, $idProd, "Producción #{$idProd}", $usuario, $t);
            $this->act($usuario, 'crear', 'Producción', "Registró producción de {$cantidad} uds de \"{$this->pr[$p]['nombre']}\"", $t);
        }
    }

    /**
     * 21:00 — Revisión de stock bajo (lo mismo que hace el botón "Generar órdenes" y el
     * comando diario): una orden automática por cada insumo en su mínimo, sin duplicar
     * las pendientes. Las de ayer y las de hoy quedan PENDIENTES (el almacenero aún no
     * las convierte); las anteriores se convierten en compra a la mañana siguiente.
     */
    private function generarOrdenes(Carbon $dia, int $d): void
    {
        foreach ($this->mp as $c => $m) {
            if ($this->stockMp[$c] > $m['minimo'] || isset($this->ordenPendiente[$c]) || isset($this->porConvertir[$c])) continue;

            $t = $this->tick($dia->copy()->setTime(21, 0));
            if (!$t) return;
            $idOrden = DB::table('ordenes_automaticas')->insertGetId([
                'id_materia' => $m['id'], 'id_proveedor' => $m['id_prov'],
                'stock_al_generar' => $this->stockMp[$c], 'stock_minimo' => $m['minimo'],
                // Igual que el comando: cantidad de reposición, o el doble del mínimo si no tiene
                'cantidad_sugerida' => $m['prov'] ? $m['repo'] : $m['minimo'] * 2, 'id_compra' => null,
                'estado' => 'pendiente', 'created_at' => $t, 'updated_at' => $t,
            ]);

            // Sin proveedor: el almacenero lo compra en el mercado a la mañana siguiente,
            // salvo las de los últimos 2 días, que quedan pendientes como ejemplo.
            if ($d >= self::DIAS - 2) {
                $this->ordenPendiente[$c] = $idOrden;
            } else {
                $this->porConvertir[$c] = $idOrden;
            }
        }
    }

    /**
     * 08:00 — El almacenero convierte en compra las órdenes de anoche (igual que
     * OrdenesAutomaticasController@convertir) y a las 11:00 llega el pedido.
     * La primera orden de todas se DESCARTA (ejemplo): esa noche se vuelve a generar.
     */
    private function convertirOrdenes(Carbon $dia, int $d): void
    {
        $ordenes = $this->porConvertir;
        $this->porConvertir = [];

        foreach ($ordenes as $c => $idOrden) {
            $m = $this->mp[$c];
            $tCompra = $this->tick($dia->copy()->setTime(8, 0));
            if (!$tCompra) return;

            if (!$this->hayDescartada) {
                $this->hayDescartada = true;
                DB::table('ordenes_automaticas')->where('id', $idOrden)->update(['estado' => 'descartada', 'updated_at' => $tCompra]);
                $this->act('almacenero', 'eliminar', 'Compras', "Descartó la orden automática #{$idOrden}", $tCompra);
                continue;
            }

            $usuario = 'almacenero';
            $precio  = $this->precioMp[$c];
            $cant    = $m['prov'] ? $m['repo'] : $m['minimo'] * 2;   // igual que la cantidad sugerida
            $idProvCompra = $m['id_prov'] ?: $this->idProveedor['mercado'];
            $sub     = round($cant * $precio, 2);
            $igv     = round($sub * 0.18, 2);
            $idCompra = DB::table('compras')->insertGetId([
                'id_proveedor' => $idProvCompra, 'id_usuario' => $this->u[$usuario], 'numero_doc' => null,
                'fecha_compra' => $dia->toDateString(), 'subtotal' => $sub, 'igv' => $igv, 'total' => $sub + $igv,
                'estado' => 'pendiente',
                'observaciones' => "Generada automáticamente por stock bajo (Orden Automática #{$idOrden})" . ($m['id_prov'] ? '' : ' — sin proveedor fijo, se compró en el mercado'),
                'created_at' => $tCompra, 'updated_at' => $tCompra,
            ]);
            DB::table('compra_detalles')->insert([
                'id_compra' => $idCompra, 'id_materia' => $m['id'], 'cantidad' => $cant,
                'precio_unitario' => $precio, 'subtotal' => $sub, 'created_at' => $tCompra, 'updated_at' => $tCompra,
            ]);
            DB::table('ordenes_automaticas')->where('id', $idOrden)
                ->update(['estado' => 'convertida', 'id_compra' => $idCompra, 'updated_at' => $tCompra]);

            $this->act($usuario, 'crear', 'Compras', "Convirtió la orden automática #{$idOrden} en compra", $tCompra);
            $this->porRecibir[] = [$idCompra, [[$c, $cant, $precio]], $d % 2 ? 'cmamani' : 'almacenero'];   // llega a las 11:00
        }
    }

    /** Recepción de las compras que están por llegar (11:00 y 16:30). */
    private function recibirPendientes(Carbon $hora): void
    {
        $compras = $this->porRecibir;
        $this->porRecibir = [];
        foreach ($compras as [$idCompra, $items, $usuario]) {
            $this->recibirCompra($idCompra, $items, $hora, $usuario);
        }
    }

    /**
     * Dos compras con factura hechas a mano (sin orden automática), con precio del día.
     * La de ayer todavía no llega: queda PENDIENTE (ejemplo para el botón "Recibir").
     */
    private function compraManual(Carbon $dia, int $d): void
    {
        $items = [['harina', 50, round($this->precioMp['harina'] * (1 + mt_rand(-4, 4) / 100), 2)],
                  ['azucar', 25, round($this->precioMp['azucar'] * (1 + mt_rand(-4, 4) / 100), 2)]];
        $t = $this->tick($dia->copy()->setTime(15, 0));
        if (!$t) return;

        $sub = 0;
        foreach ($items as [$c, $cant, $precio]) $sub += round($cant * $precio, 2);
        $igv = round($sub * 0.18, 2);
        $numero = sprintf('F001-%06d', ++$this->docProveedor['molino']);
        $idCompra = DB::table('compras')->insertGetId([
            'id_proveedor' => $this->mp['harina']['id_prov'], 'id_usuario' => $this->u['almacenero'], 'numero_doc' => $numero,
            'fecha_compra' => $dia->toDateString(), 'subtotal' => $sub, 'igv' => $igv, 'total' => $sub + $igv,
            'estado' => 'pendiente', 'observaciones' => 'Compra semanal de harina y azúcar',
            'created_at' => $t, 'updated_at' => $t,
        ]);
        foreach ($items as [$c, $cant, $precio]) {
            DB::table('compra_detalles')->insert([
                'id_compra' => $idCompra, 'id_materia' => $this->mp[$c]['id'], 'cantidad' => $cant,
                'precio_unitario' => $precio, 'subtotal' => round($cant * $precio, 2), 'created_at' => $t, 'updated_at' => $t,
            ]);
        }
        $proveedor = DB::table('proveedores')->where('id', $this->mp['harina']['id_prov'])->value('nombre');
        $this->act('almacenero', 'crear', 'Compras', "Registró una compra a \"{$proveedor}\" (compra #{$idCompra})", $t);
        if ($d < self::DIAS - 2) {   // la de ayer aún no llega
            $this->porRecibir[] = [$idCompra, $items, 'cmamani'];   // llega a las 16:30
        }
    }

    /**
     * Igual que ComprasController@recibir: entra al stock lo que LLEGÓ y se recalcula el costo
     * promedio ponderado. $items: [código, cantidad pedida, precio, cantidad que llegó (opcional)].
     */
    private function recibirCompra(int $idCompra, array $items, Carbon $hora, string $usuario, ?string $nota = null): void
    {
        $t = $this->tick($hora);
        if (!$t) return;
        $compra = DB::table('compras')->where('id', $idCompra)->first();
        $proveedor = DB::table('proveedores')->where('id', $compra->id_proveedor)->value('nombre');
        $codigo = '#' . str_pad((string) $idCompra, 4, '0', STR_PAD_LEFT);
        $suma = 0;
        foreach ($items as $item) {
            [$c, $cant, $precio] = $item;
            $llego = $item[3] ?? $cant;
            $u = $this->mp[$c]['unidad'];
            if ($llego > 0) {
                $this->costoMp[$c] = \App\Models\MateriaPrima::costoPromedio($this->stockMp[$c], $this->costoMp[$c], $llego, $precio);
                // El "último precio" que se usa para las próximas compras es el del proveedor principal
                if ((int) $compra->id_proveedor === (int) $this->mp[$c]['id_prov']) $this->precioMp[$c] = $precio;
                $this->movimientoMp($c, 'entrada', 'compra', $llego, $idCompra, "Compra {$codigo} — {$proveedor}"
                    . (abs($llego - $cant) > 0.0005 ? ' (llegó ' . \App\Support\Cantidad::conUnidad($llego, $u) . ' de ' . \App\Support\Cantidad::conUnidad($cant, $u) . ')' : ''), $usuario, $t);
            }
            $sub = round($llego * $precio, 2);
            $suma += $sub;
            DB::table('compra_detalles')->where('id_compra', $idCompra)->where('id_materia', $this->mp[$c]['id'])
                ->update(['cantidad_recibida' => $llego, 'subtotal' => $sub, 'updated_at' => $t]);
        }
        DB::table('compras')->where('id', $idCompra)->update([
            'estado' => 'recibida', 'recibida_at' => $t, 'id_usuario_recibe' => $this->u[$usuario], 'nota_recepcion' => $nota, 'updated_at' => $t,
        ] + \App\Models\Compra::totales($suma, false));
        $this->act($usuario, 'editar', 'Compras', "Recibió la compra {$codigo} (entró al stock)", $t);
    }

    /**
     * Compra registrada a mano a un proveedor (con su factura o boleta). Queda pendiente; se
     * recibe con su propio evento (ver llegaCompra), así cada cosa ocurre a su hora.
     */
    private function compraA(Carbon $hora, string $prov, array $items, string $obs): ?int
    {
        $t = $this->tick($hora);
        if (!$t) return null;
        $idProv = DB::table('proveedores')->where('id', $this->idProveedor[$prov])->value('id');
        $sub = 0;
        foreach ($items as [$c, $cant, $precio]) $sub += round($cant * $precio, 2);
        $tot = \App\Models\Compra::totales($sub, false);
        $idCompra = DB::table('compras')->insertGetId([
            'id_proveedor' => $idProv, 'id_usuario' => $this->u['almacenero'],
            'numero_doc' => sprintf('%s-%06d', $prov === 'mercado' ? 'B001' : 'F001', ++$this->docProveedor[$prov]),
            'fecha_compra' => $t->toDateString(), 'estado' => 'pendiente', 'observaciones' => $obs,
            'created_at' => $t, 'updated_at' => $t,
        ] + $tot);
        foreach ($items as [$c, $cant, $precio]) {
            DB::table('compra_detalles')->insert([
                'id_compra' => $idCompra, 'id_materia' => $this->mp[$c]['id'], 'cantidad' => $cant,
                'precio_unitario' => $precio, 'subtotal' => round($cant * $precio, 2), 'created_at' => $t, 'updated_at' => $t,
            ]);
        }
        $nombre = DB::table('proveedores')->where('id', $idProv)->value('nombre');
        $this->act('almacenero', 'crear', 'Compras', "Registró una compra a \"{$nombre}\" (compra #{$idCompra})", $t);
        return $idCompra;
    }

    /** Registra la compra y programa su llegada: $llegaron permite que llegue menos de lo pedido. */
    private function compraYLlegada(array &$eventos, Carbon $hora, string $prov, array $items, string $obs, Carbon $llega, ?array $llegaron = null, ?string $nota = null): void
    {
        $id = null;
        $eventos[] = [$hora, function () use (&$id, $hora, $prov, $items, $obs) { $id = $this->compraA($hora, $prov, $items, $obs); }];
        $eventos[] = [$llega, function () use (&$id, $items, $llega, $llegaron, $nota) {
            if (!$id) return;
            $conLlegada = array_map(fn ($it, $i) => [...$it, $llegaron[$i] ?? $it[1]], $items, array_keys($items));
            $this->recibirCompra($id, $conLlegada, $llega, 'cmamani', $nota);
        }];
    }

    /** Igual que ComprasController@anular para una compra que aún no llegó (no mueve stock). */
    private function anularCompra(int $idCompra, Carbon $hora, string $motivo): void
    {
        $t = $this->tick($hora);
        if (!$t) return;
        DB::table('compras')->where('id', $idCompra)->update([
            'estado' => 'anulada', 'anulada_at' => $t, 'id_usuario_anula' => $this->u['almacenero'], 'motivo_anulacion' => $motivo, 'updated_at' => $t,
        ]);
        $this->act('almacenero', 'editar', 'Compras', 'Anuló la compra #' . str_pad((string) $idCompra, 4, '0', STR_PAD_LEFT) . ": {$motivo}", $t);
    }

    /** Pedidos fijos de clientes + ventas de mostrador del día: [hora, cliente, items, pago, observación]. */
    private function planVentas(Carbon $dia): array
    {
        $ventas = [];
        $dow = $dia->dayOfWeekIso; // 1 = lunes … 7 = domingo

        // Pedidos fijos
        $ventas[] = [$dia->copy()->setTime(6, 45), 'bodega', ['frances' => 80, 'ciabatta' => 25], 'efectivo', 'Pedido diario de la bodega'];
        if (in_array($dow, [1, 3, 5], true)) {
            $ventas[] = [$dia->copy()->setTime(7, 0), 'colegio', ['frances' => 150, 'yema' => 60], 'yape', 'Desayuno escolar'];
        }
        if (in_array($dow, [2, 4, 6], true)) {
            $ventas[] = [$dia->copy()->setTime(9, 30), 'resto', ['ciabatta' => 40, 'molde' => 2], 'tarjeta', 'Pedido del restaurante'];
        }

        // Mostrador: probabilidad de que el cliente lleve el producto y cuántas unidades
        $carta = [
            'frances' => [45, 4, 20], 'ciabatta' => [18, 4, 12], 'yema' => [18, 4, 15], 'chancay' => [12, 2, 8],
            'integral' => [8, 3, 10], 'molde' => [8, 1, 2], 'emp_carne' => [12, 1, 4], 'emp_pollo' => [12, 1, 4],
            'alfajor' => [10, 2, 6], 'galleta' => [6, 3, 8], 'keke' => [5, 1, 1], 'torta_choc' => [3, 1, 1], 'tres_leches' => [3, 1, 1],
        ];
        $pagos = ['efectivo', 'efectivo', 'efectivo', 'yape', 'yape', 'plin', 'tarjeta'];
        // Clientes del mostrador según el día: el lunes es flojo, viernes y fin de semana se llena
        // y la clientela crece un poco en el mes (hay menos productos agotados: ~ +15 % al final)
        $avance = 1 - $this->ahora->copy()->startOfDay()->diffInDays($dia->copy()->startOfDay(), true) / self::DIAS;
        $nMostrador = (int) round(([1 => 12, 2 => 15, 3 => 16, 4 => 16, 5 => 20, 6 => 28, 7 => 24][$dow] + mt_rand(0, 5)) * (0.92 + 0.18 * $avance));
        if ($dow >= 6) {   // fin de semana: más tortas, kekes y alfajores
            foreach (['torta_choc' => 9, 'tres_leches' => 8, 'keke' => 10, 'alfajor' => 16] as $p => $prob) $carta[$p][0] = $prob;
        }
        for ($i = 0; $i < $nMostrador; $i++) {
            $items = [];
            foreach ($carta as $p => [$prob, $min, $max]) {
                if (mt_rand(1, 100) <= $prob) $items[$p] = mt_rand($min, $max);
            }
            if (!$items) $items['frances'] = mt_rand(5, 15);
            $cliente = mt_rand(1, 10) === 1 ? (mt_rand(0, 1) ? 'juan' : 'rosa') : 'general';
            $hora = $dia->copy()->setTime(6, 30)->addMinutes(mt_rand(0, 14 * 60));
            $ventas[] = [$hora, $cliente, $items, $pagos[array_rand($pagos)], null];
        }

        return $ventas;
    }

    /** Igual que VentasController@store: solo se vende lo que hay en stock. */
    private function registrarVenta(Carbon $hora, string $cliente, array $items, string $pago, ?string $obs): void
    {
        {
            $detalles = [];
            foreach ($items as $p => $cant) {
                $cant = min($cant, $this->stockPr[$p]);
                if ($cant > 0) $detalles[$p] = $cant;
            }
            if (!$detalles) return;

            $t = $this->tick($hora);
            if (!$t) return;   // sería en el futuro

            $usuario  = mt_rand(1, 5) === 1 ? 'admin' : 'mquispe';   // María en el mostrador; a veces atiende la dueña
            // Igual que VentasController: los precios ya incluyen el IGV
            $total = 0;
            foreach ($detalles as $p => $cant) $total += round($this->pr[$p]['precio'] * $cant, 2);
            $tot = \App\Models\Venta::totales($total);
            // En efectivo el cliente paga con un billete o monedas y se le da vuelto
            $recibido = null;
            if ($pago === 'efectivo') {
                foreach ([1, 2, 5, 10, 20, 50, 100, 200] as $b) { if ($b >= $tot['total']) { $recibido = mt_rand(0, 2) ? (float) $b : $tot['total']; break; } }
                $recibido ??= ceil($tot['total'] / 10) * 10;
            }

            $idVenta = DB::table('ventas')->insertGetId([
                'id_usuario' => $this->u[$usuario], 'id_cliente' => $this->clientes[$cliente],
                'numero_venta' => 'TMP-' . uniqid(), 'fecha_venta' => $t,
                'subtotal' => $tot['subtotal'], 'igv' => $tot['igv'], 'total' => $tot['total'],
                'tipo_pago' => $pago, 'monto_recibido' => $recibido, 'vuelto' => $recibido !== null ? round($recibido - $tot['total'], 2) : null,
                'numero_operacion' => in_array($pago, ['yape', 'plin'], true) ? (string) mt_rand(10000000, 99999999) : null,
                'estado' => 'completada', 'observaciones' => $obs,
                'created_at' => $t, 'updated_at' => $t,
            ]);
            $numero = 'V-' . str_pad($idVenta, 6, '0', STR_PAD_LEFT);
            DB::table('ventas')->where('id', $idVenta)->update(['numero_venta' => $numero]);

            foreach ($detalles as $p => $cant) {
                DB::table('venta_detalles')->insert([
                    'id_venta' => $idVenta, 'id_producto' => $this->pr[$p]['id'], 'cantidad' => $cant,
                    'precio_unitario' => $this->pr[$p]['precio'], 'subtotal' => round($this->pr[$p]['precio'] * $cant, 2),
                    'created_at' => $t, 'updated_at' => $t,
                ]);
                $this->movimientoPr($p, 'salida', 'venta', -$cant, $idVenta, "Venta {$numero}", $usuario, $t);
            }
            $this->act($usuario, 'crear', 'Ventas', "Registró la venta {$numero} por S/ " . number_format($tot['total'], 2), $t);
            if ($cliente === 'general') $this->ultimaVenta = [$idVenta, $numero, $detalles];
        }
    }

    /** 17:00 — Mermas ocasionales de insumos. */
    private function mermas(Carbon $dia, int $d): void
    {
        // Mismo texto que deja el ajuste de merma: "Merma: <motivo> — <detalle>"
        // clave: hace cuántos días (0 = hoy)
        $plan = [
            27 => ['huevos', 18, 'roto', 'Se cayó una jaba al bajarla del triciclo'],
            25 => ['naranjas', 1.5, 'malestado', 'Naranjas golpeadas y blandas'],
            21 => ['harina', 2, 'malestado', 'Saco de harina mojado por una gotera'],
            18 => ['leche', 1.5, 'vencido', 'Leche fresca vencida'],
            13 => ['cebolla', 0.8, 'malestado', 'Cebolla malograda por humedad'],
            11 => ['huevos', 12, 'roto', 'Huevos rotos al descargar el pedido'],
            8  => ['leche', 2, 'vencido', 'Leche fresca vencida'],
            5  => ['naranjas', 1, 'malestado', 'Naranjas golpeadas y blandas'],
            3  => ['cebolla', 0.5, 'malestado', 'Cebolla malograda por humedad'],
            2  => ['huevos', 6, 'roto', 'Se cayó una bandeja en el almacén'],
        ];
        $hace = self::DIAS - 1 - $d;
        if (!isset($plan[$hace])) return;
        [$c, $cant, $tipoMerma, $detalle] = $plan[$hace];
        $motivo = 'Merma: ' . \App\Http\Controllers\MateriaPrimaController::MOTIVOS_MERMA[$tipoMerma] . ' — ' . $detalle;
        if ($this->stockMp[$c] < $cant) return;

        $t = $this->tick($dia->copy()->setTime(17, 0));
        if (!$t) return;
        $usuario = $d % 2 === 0 ? 'almacenero' : 'cmamani';
        $this->movimientoMp($c, 'salida', 'merma', -$cant, null, $motivo, $usuario, $t);
        $this->act($usuario, 'editar', 'Inventario', "Registró una merma de \"{$this->mp[$c]['nombre']}\": {$detalle}", $t);
    }

    /** Merma de productos terminados (igual que el ajuste de Productos: "Merma: <detalle>"). */
    private function mermaProducto(Carbon $hora, string $p, int $cant, string $detalle, string $usuario): void
    {
        $cant = min($cant, $this->stockPr[$p]);
        if ($cant <= 0) return;
        $t = $this->tick($hora);
        if (!$t) return;
        $this->movimientoPr($p, 'salida', 'ajuste_manual', -$cant, null, 'Merma: ' . $detalle, $usuario, $t);
        $this->act($usuario, 'editar', 'Productos', "Registró una merma de {$cant} \"{$this->pr[$p]['nombre']}\": {$detalle}", $t);
    }

    /** Igual que VentasController@anular: los productos vuelven al stock (devolución en el kardex). */
    private function anularUltimaVenta(Carbon $hora, string $motivo): void
    {
        if (!$this->ultimaVenta) return;
        [$idVenta, $numero, $detalles] = $this->ultimaVenta;
        $t = $this->tick($hora);
        if (!$t) return;
        foreach ($detalles as $p => $cant) {
            $this->movimientoPr($p, 'entrada', 'devolucion', $cant, $idVenta, "Anulación de la venta {$numero}: {$motivo}", 'admin', $t);
        }
        DB::table('ventas')->where('id', $idVenta)->update([
            'estado' => 'anulada', 'anulada_at' => $t, 'id_usuario_anula' => $this->u['admin'], 'motivo_anulacion' => $motivo, 'updated_at' => $t,
        ]);
        $this->act('admin', 'editar', 'Ventas', "Anuló la venta {$numero}: {$motivo}", $t);
        $this->ultimaVenta = null;
    }

    /** Merma que deja el insumo exactamente en su mínimo (si estaba por encima). */
    /** Merma de un insumo: lo que pasa de su mínimo (queda justo en el mínimo) o, si se indica, esa cantidad. */
    private function mermaEspecial(Carbon $hora, string $c, string $motivo, ?float $cantidad = null): void
    {
        $exceso = $cantidad !== null ? round(min($cantidad, $this->stockMp[$c]), 3) : round($this->stockMp[$c] - $this->mp[$c]['minimo'], 3);
        if ($exceso <= 0) return;
        $t = $this->tick($hora);
        if (!$t) return;
        $this->movimientoMp($c, 'salida', 'merma', -$exceso, null, 'Merma: ' . $motivo, 'almacenero', $t);
        $this->act('almacenero', 'editar', 'Inventario', "Registró una merma de \"{$this->mp[$c]['nombre']}\": {$motivo}", $t);
    }

    /** Igual que ConteoFisicoController@store, sobre los 10 insumos fijos. */
    private function conteoFisico(Carbon $hora, array $diferencias, array $causas = []): void
    {
        $t = $this->tick($hora);
        if (!$t) return;
        $lote = $t->format('YmdHis');

        foreach (self::INSUMOS_CONTEO as $c) {
            $sistema = $this->stockMp[$c];
            $fisico  = max(0, round($sistema + ($diferencias[$c] ?? 0), 3));
            $dif     = round($fisico - $sistema, 3);

            DB::table('conteos_fisicos')->insert([
                'lote' => $lote, 'id_materia' => $this->mp[$c]['id'], 'id_usuario' => $this->u['almacenero'],
                'stock_sistema' => $sistema, 'stock_fisico' => $fisico, 'diferencia' => $dif,
                'causa' => $dif != 0 ? ($causas[$c] ?? null) : null,
                'observacion' => 'Conteo de los 10 insumos de control', 'created_at' => $t, 'updated_at' => $t,
            ]);

            if ($dif != 0) {
                $this->movimientoMp($c, 'ajuste', 'ajuste_manual', $dif, null,
                    "Conteo físico #{$lote} (" . ($dif > 0 ? '+' : '') . \App\Support\Cantidad::fmt($dif) . ')', 'almacenero', $t);
            }
        }
        $this->act('almacenero', 'crear', 'Inventario', 'Registró un conteo físico de ' . count(self::INSUMOS_CONTEO) . ' insumo(s)', $t);
    }

    // ═══════════════════════════════════════════════════════════════════
    // REGISTRO DE MOVIMIENTOS (mueven el stock paso a paso, así todo cuadra)
    // ═══════════════════════════════════════════════════════════════════

    /** $delta: positivo entra, negativo sale. */
    private function movimientoMp(string $c, string $tipo, string $motivo, float $delta, ?int $ref, string $obs, string $usuario, Carbon $t): void
    {
        $antes   = $this->stockMp[$c];
        $despues = round($antes + $delta, 3);
        $this->stockMp[$c] = $despues;
        $this->movimientos[] = [
            'id_materia' => $this->mp[$c]['id'], 'id_usuario' => $this->u[$usuario],
            'tipo' => $tipo, 'motivo' => $motivo, 'referencia_id' => $ref,
            'cantidad' => abs(round($delta, 3)), 'stock_antes' => $antes, 'stock_despues' => $despues,
            'observacion' => $obs, 'created_at' => $t->copy(),
        ];
    }

    private function movimientoPr(string $p, string $tipo, string $motivo, int $delta, ?int $ref, string $obs, string $usuario, Carbon $t): void
    {
        $antes   = $this->stockPr[$p];
        $despues = $antes + $delta;
        $this->stockPr[$p] = $despues;
        $this->kardex[] = [
            'id_producto' => $this->pr[$p]['id'], 'id_usuario' => $this->u[$usuario],
            'tipo' => $tipo, 'motivo' => $motivo, 'referencia_id' => $ref,
            'cantidad' => abs($delta), 'stock_antes' => $antes, 'stock_despues' => $despues,
            'observacion' => $obs, 'created_at' => $t->copy(),
        ];
    }

    // ═══════════════════════════════════════════════════════════════════
    // CIERRES DIARIOS (indicador TCI de la tesis)
    // ═══════════════════════════════════════════════════════════════════

    /**
     * Cada noche el almacenero cierra el día (igual que CierreInventarioController@guardar), con
     * los saldos que salen del kardex. El tiempo de cierre (TCI) baja a medida que se acostumbra
     * al sistema: de unos 9 minutos a unos 2. Hoy todavía no se cierra, y un día quedó sin cerrar
     * (ejemplo de "falta cerrar" en el historial).
     */
    /**
     * Quién vende cada insumo: el proveedor principal y a quién se le compró (los inserts directos
     * no pasan por los eventos del modelo), y los precios que ofrece cada proveedor (PreciosDemoSeeder).
     */
    private function proveedoresPorInsumo(): void
    {
        $t = $this->ahora;
        $pares = DB::table('materia_prima')->whereNotNull('id_proveedor')->get(['id', 'id_proveedor'])
            ->map(fn ($r) => [(int) $r->id, (int) $r->id_proveedor])
            ->concat(DB::table('compra_detalles')->join('compras', 'compras.id', '=', 'compra_detalles.id_compra')
                ->distinct()->get(['compra_detalles.id_materia', 'compras.id_proveedor'])
                ->map(fn ($r) => [(int) $r->id_materia, (int) $r->id_proveedor]))
            ->unique(fn ($p) => $p[0] . '-' . $p[1]);
        foreach ($pares as [$m, $pv]) {
            DB::table('insumo_proveedor')->insert(['id_materia' => $m, 'id_proveedor' => $pv, 'created_at' => $t, 'updated_at' => $t]);
        }
        // Precios que ofrece cada proveedor (otros más baratos, más caros y un principal que subió)
        (new PreciosDemoSeeder())->run();
    }

    private function cierresDiarios(): void
    {
        for ($d = 0; $d < self::DIAS - 1; $d++) {
            if ($d === self::DIAS - 5) continue;
            $dia = $this->ahora->copy()->startOfDay()->subDays(self::DIAS - 1 - $d);
            $filas = \App\Support\CierreDiario::calcular($dia);
            $prod  = \App\Support\CierreDiario::calcularProductos($dia);
            $t  = \App\Support\CierreDiario::totales($filas);
            $tp = \App\Support\CierreDiario::totales($prod);
            $segundos = (int) round(540 - 400 * $d / (self::DIAS - 2)) + mt_rand(-25, 25);
            $hora = $dia->copy()->setTime(21, 20)->addMinutes(mt_rand(0, 25));
            $solo = fn ($f) => collect($f)->only(['id', 'nombre', 'unidad', 'inicial', 'entradas', 'salidas', 'ajuste', 'final', 'costo', 'valor_final', 'movimientos'])->all();
            DB::table('cierres_inventario')->insert([
                'fecha' => $dia->toDateString(), 'id_usuario' => $this->u['almacenero'],
                'insumos' => $t['insumos'], 'con_movimiento' => $t['con_movimiento'],
                'valor_entradas' => $t['valor_entradas'], 'valor_salidas' => $t['valor_salidas'], 'valor_final' => $t['valor_final'],
                'valor_productos' => $tp['valor_final'], 'bajo_minimo' => $t['bajo_minimo'], 'segundos' => $segundos,
                'observacion' => match (self::DIAS - 1 - $d) { 6 => 'Faltaron 6 L de leche en el pedido de lácteos', 14 => 'Corte de luz en la noche: mermas de leche, crema y mantequilla', default => null },
                'detalle' => json_encode($filas->map($solo)->all()), 'detalle_productos' => json_encode($prod->map($solo)->all()),
                'created_at' => $hora, 'updated_at' => $hora,
            ]);
            $this->act('almacenero', 'crear', 'Reportes', 'Registró el cierre del ' . $dia->format('d/m/Y') . ' (' . \App\Models\CierreInventario::duracion($segundos) . ')', $hora);
        }
    }

    // ═══════════════════════════════════════════════════════════════════
    // HISTORIAL DE ACTIVIDAD Y ÚLTIMO ACCESO
    // ═══════════════════════════════════════════════════════════════════

    /** Anota una acción en el historial (igual que el middleware RegistrarActividad). */
    private function act(string $usuario, string $accion, ?string $modulo, string $descripcion, Carbon $t): void
    {
        $this->actividad[] = [
            'id_usuario' => $this->u[$usuario], 'usuario_texto' => $usuario, 'accion' => $accion,
            'modulo' => $modulo, 'descripcion' => $descripcion, 'ip' => self::IP[$usuario] ?? null, 'created_at' => $t->copy(),
        ];
    }

    /**
     * Cada día que un usuario trabajó, inicia sesión un rato antes de su primera
     * acción y la cierra después de la última. Su "último acceso" queda en su última
     * actividad. Además: algunos intentos de ingreso fallidos y el cajero inactivo.
     */
    private function sesionesYAccesos(): void
    {
        $porDia = [];
        foreach ($this->actividad as $a) {
            $usuario = $a['usuario_texto'];
            $porDia[$usuario][$a['created_at']->toDateString()][] = $a['created_at'];
        }

        $ultimo = [];
        foreach ($porDia as $usuario => $dias) {
            foreach ($dias as $tiempos) {
                $inicio = min($tiempos)->copy()->subMinutes(mt_rand(4, 18));
                $fin    = max($tiempos)->copy()->addMinutes(mt_rand(3, 25));
                $this->act($usuario, 'inicio_sesion', 'Sesión', 'Inició sesión', $inicio);
                if ($fin->lessThan($this->ahora->copy()->subMinutes(30))) {
                    $this->act($usuario, 'cierre_sesion', 'Sesión', 'Cerró sesión', $fin);
                    $ultimo[$usuario] = $fin;
                } else {
                    $ultimo[$usuario] = max($tiempos)->copy();
                }
            }
        }

        // Intentos fallidos (ejemplo del aviso de seguridad del historial)
        $hace = fn (int $dias, int $hh, int $mm) => $this->ahora->copy()->startOfDay()->subDays($dias)->setTime($hh, $mm);
        $this->actividad[] = ['id_usuario' => $this->u['mquispe'], 'usuario_texto' => 'mquispe', 'accion' => 'login_fallido',
            'modulo' => 'Sesión', 'descripcion' => 'Contraseña incorrecta al intentar ingresar', 'ip' => self::IP['mquispe'], 'created_at' => $hace(2, 6, 12)];
        foreach ([[4, 23, 41], [4, 23, 42], [4, 23, 44]] as [$d, $hh, $mm]) {
            $this->actividad[] = ['id_usuario' => null, 'usuario_texto' => 'administrador', 'accion' => 'login_fallido',
                'modulo' => 'Sesión', 'descripcion' => 'Intento de ingreso con un usuario que no existe ("administrador")', 'ip' => '181.65.12.' . (40 + $mm), 'created_at' => $hace($d, $hh, $mm)];
        }

        // Jorge (Caja 2): trabajó hace más de un mes y no volvió a entrar
        foreach ([45, 44, 43, 41] as $d) {
            $this->act('jrojas', 'inicio_sesion', 'Sesión', 'Inició sesión', $hace($d, 14, 2));
            $this->act('jrojas', 'cierre_sesion', 'Sesión', 'Cerró sesión', $hace($d, 18, 10));
        }
        $ultimo['jrojas'] = $hace(41, 18, 10);

        $this->actividad = array_values(array_filter($this->actividad, fn ($a) => $a['created_at']->lessThanOrEqualTo($this->ahora)));
        usort($this->actividad, fn ($a, $b) => $a['created_at'] <=> $b['created_at']);
        foreach (array_chunk($this->actividad, 500) as $lote) DB::table('actividad_usuarios')->insert($lote);

        foreach ($ultimo as $usuario => $t) {
            DB::table('usuarios')->where('id', $this->u[$usuario])->update(['ultimo_acceso' => $t]);
        }
    }

    /**
     * Devuelve un instante estrictamente posterior al último registrado (así el kardex,
     * que ordena por fecha, ve los movimientos en el orden real). null si cae en el futuro.
     */
    private function tick(Carbon $hora): ?Carbon
    {
        $t = $hora->greaterThan($this->cursor) ? $hora->copy() : $this->cursor->copy()->addSecond();
        if ($t->greaterThan($this->ahora)) return null;
        $this->cursor = $t;
        return $t->copy();
    }

    /** Guarda los movimientos y deja cada stock igual al último saldo del kardex. */
    private function guardarSaldos(): void
    {
        foreach (array_chunk($this->movimientos, 500) as $lote) DB::table('movimientos_inventario')->insert($lote);
        foreach (array_chunk($this->kardex, 500) as $lote)      DB::table('kardex_productos')->insert($lote);

        foreach ($this->mp as $c => $m) {
            DB::table('materia_prima')->where('id', $m['id'])
                ->update(['stock_actual' => $this->stockMp[$c], 'costo_unitario' => $this->costoMp[$c]]);
        }
        foreach ($this->pr as $p => $m) {
            DB::table('productos')->where('id', $m['id'])->update(['stock_actual' => $this->stockPr[$p]]);
        }
    }

    /** Redondea a cantidades "de almacén": unidades enteras, 50 mL, 0.1 / 0.5 / 1 kg. */
    private function redondear(float $x, string $unidad): float
    {
        return match (true) {
            $unidad === 'und' => max(1, ceil($x)),
            $unidad === 'mL'  => max(50, ceil($x / 50) * 50),
            $x < 1            => max(0.1, ceil($x * 10) / 10),
            $x < 10           => ceil($x * 2) / 2,
            default           => ceil($x),
        };
    }
}
