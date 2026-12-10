<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class MateriaPrima extends Model {
    protected $table = 'materia_prima';
    protected $fillable = ['nombre','id_unidad','id_proveedor','stock_actual','stock_minimo','cantidad_reposicion','costo_unitario','estado','es_control'];
    // Cantidades como número (sin ceros de sobra al mostrarlas: 25.000 → 25)
    protected $casts = ['stock_actual' => 'float', 'stock_minimo' => 'float', 'cantidad_reposicion' => 'float', 'es_control' => 'boolean'];

    /** Días que se usan para calcular el consumo promedio. */
    public const DIAS_CONSUMO = 14;

    public function unidad()          { return $this->belongsTo(UnidadMedida::class, 'id_unidad'); }
    public function proveedor()       { return $this->belongsTo(Proveedor::class, 'id_proveedor'); }
    public function recetaDetalles()  { return $this->hasMany(RecetaDetalle::class, 'id_materia'); }
    public function compraDetalles()  { return $this->hasMany(CompraDetalle::class, 'id_materia'); }
    public function movimientos()     { return $this->hasMany(MovimientoInventario::class, 'id_materia'); }
    /** Proveedores que venden este insumo (con su precio ofrecido, si se sabe). El principal es id_proveedor. */
    public function vendedores()      { return $this->hasMany(InsumoProveedor::class, 'id_materia'); }

    protected static function booted(): void
    {
        // El proveedor principal siempre está en la lista de los que lo venden
        static::saved(function (MateriaPrima $m) {
            if ($m->id_proveedor && $m->wasChanged('id_proveedor') || ($m->wasRecentlyCreated && $m->id_proveedor)) {
                InsumoProveedor::anotar($m->id, (int) $m->id_proveedor);
            }
        });
    }

    public function ordenesAutomaticas() { return $this->hasMany(OrdenAutomatica::class, 'id_materia'); }
    public function conteosFisicos()  { return $this->hasMany(ConteoFisico::class, 'id_materia'); }
    public function tieneStockBajo()  { return $this->stock_actual <= $this->stock_minimo; }
    public function estaAgotado()     { return $this->stock_actual <= 0; }

    /** Valor del stock en soles (stock × costo unitario). */
    public function getValorAttribute(): float
    {
        return round($this->stock_actual * (float) $this->costo_unitario, 2);
    }

    /**
     * Costo promedio ponderado: mezcla lo que ya había (a su costo) con lo que entra (a su precio).
     * Si no había stock, el costo es el precio de lo que entra.
     */
    public static function costoPromedio(float $stockAntes, float $costoAntes, float $cantidad, float $precio): float
    {
        if ($stockAntes <= 0 || $costoAntes <= 0) return round($precio, 4);
        if ($cantidad <= 0) return round($costoAntes, 4);
        return round(($stockAntes * $costoAntes + $cantidad * $precio) / ($stockAntes + $cantidad), 4);
    }

    /**
     * Lo contrario: saca del promedio lo que había entrado (al anular una compra recibida).
     * Si no queda stock o el resultado no tiene sentido, se deja el costo como está.
     */
    public static function costoSinEntrada(float $stockAntes, float $costoAntes, float $cantidad, float $precio): float
    {
        $queda = $stockAntes - $cantidad;
        if ($queda <= 0.0005) return round($costoAntes, 4);
        $costo = ($stockAntes * $costoAntes - $cantidad * $precio) / $queda;
        return $costo > 0 ? round($costo, 4) : round($costoAntes, 4);
    }

    /**
     * Precios de cada proveedor por insumo: lo último que nos cobró (compras no anuladas) y el precio
     * que ofrece (cotización anotada en el insumo). "precio" es el más reciente de los dos.
     * @return Collection id_materia => Collection de [id_proveedor, nombre, activo, precio (sin IGV), fecha, origen
     *         ('compra'|'cotizacion'), ultimo_compra, fecha_compra, cotizado, fecha_cotizado, veces, promedio, vende]
     *         del más barato al más caro. Con $sinPrecio también salen los que lo venden pero sin precio conocido (al final).
     */
    public static function preciosPorProveedor(iterable $ids, bool $sinPrecio = false): Collection
    {
        $ids = collect($ids)->unique()->values();
        if ($ids->isEmpty()) return collect();

        $compras = CompraDetalle::query()
            ->join('compras', 'compras.id', '=', 'compra_detalles.id_compra')
            ->join('proveedores', 'proveedores.id', '=', 'compras.id_proveedor')
            ->where('compras.estado', '!=', 'anulada')
            ->whereIn('compra_detalles.id_materia', $ids)
            ->orderByDesc('compras.fecha_compra')->orderByDesc('compras.id')
            ->get(['compra_detalles.id_materia', 'compra_detalles.precio_unitario', 'compras.incluye_igv', 'compras.fecha_compra',
                   'compras.id_proveedor', 'proveedores.nombre as proveedor', 'proveedores.estado as estado_proveedor'])
            ->groupBy('id_materia');

        $cotizaciones = InsumoProveedor::query()
            ->join('proveedores', 'proveedores.id', '=', 'insumo_proveedor.id_proveedor')
            ->whereIn('insumo_proveedor.id_materia', $ids)
            ->get(['insumo_proveedor.*', 'proveedores.nombre as proveedor', 'proveedores.estado as estado_proveedor'])
            ->groupBy('id_materia');

        return $ids->mapWithKeys(function ($id) use ($compras, $cotizaciones, $sinPrecio) {
            $porProv = collect();
            foreach (($compras[$id] ?? collect())->groupBy('id_proveedor') as $idProv => $f) {
                $neto = fn ($d) => $d->incluye_igv ? round($d->precio_unitario / (1 + Compra::IGV), 2) : (float) $d->precio_unitario;
                $u = $f->first();
                $porProv[(int) $idProv] = [
                    'id_proveedor' => (int) $idProv, 'nombre' => $u->proveedor, 'activo' => $u->estado_proveedor === 'activo',
                    'ultimo_compra' => $neto($u), 'fecha_compra' => \Carbon\Carbon::parse($u->fecha_compra),
                    'veces' => $f->count(), 'promedio' => round($f->avg(fn ($d) => $neto($d)), 2),
                    'cotizado' => null, 'fecha_cotizado' => null, 'vende' => false,
                ];
            }
            foreach ($cotizaciones[$id] ?? [] as $c) {
                $e = $porProv[(int) $c->id_proveedor] ?? [
                    'id_proveedor' => (int) $c->id_proveedor, 'nombre' => $c->proveedor, 'activo' => $c->estado_proveedor === 'activo',
                    'ultimo_compra' => null, 'fecha_compra' => null, 'veces' => 0, 'promedio' => null,
                ];
                $e['vende'] = true;
                $e['cotizado'] = $c->precio_ofrecido !== null ? (float) $c->precio_ofrecido : null;
                $e['fecha_cotizado'] = $c->fecha_precio ? \Carbon\Carbon::parse($c->fecha_precio) : ($c->precio_ofrecido !== null ? \Carbon\Carbon::parse($c->updated_at) : null);
                $porProv[(int) $c->id_proveedor] = $e;
            }
            $lista = $porProv->map(function ($e) {
                // El precio que vale es el más reciente: la cotización si es de la misma fecha o posterior a la última compra
                $usaCot = $e['cotizado'] !== null && (!$e['fecha_compra'] || $e['fecha_cotizado']->startOfDay()->gte($e['fecha_compra']->copy()->startOfDay()));
                $e['precio'] = $usaCot ? $e['cotizado'] : $e['ultimo_compra'];
                $e['fecha']  = $usaCot ? $e['fecha_cotizado'] : $e['fecha_compra'];
                $e['origen'] = $e['precio'] === null ? null : ($usaCot ? 'cotizacion' : 'compra');
                return $e;
            })->filter(fn ($e) => $sinPrecio || $e['precio'] !== null)
              ->sortBy(fn ($e) => $e['precio'] ?? PHP_FLOAT_MAX)->values();
            return [$id => $lista];
        })->filter(fn ($l) => $l->isNotEmpty());
    }

    /**
     * ¿Conviene cambiar de proveedor principal? Si otro proveedor activo lo vende al menos 3 % más barato.
     * @return array|null [actual (precio del principal o null), mejor (entrada del más barato), ahorro (S/ por unidad), pct]
     */
    public function sugerenciaProveedor(?Collection $precios = null): ?array
    {
        $precios = ($precios ?? (self::preciosPorProveedor([$this->id])[$this->id] ?? collect()))->filter(fn ($e) => $e['activo'] && $e['precio'] !== null);
        $mejor = $precios->sortBy('precio')->first();
        if (!$mejor || $mejor['id_proveedor'] == $this->id_proveedor) return null;
        $actual = $precios->firstWhere('id_proveedor', $this->id_proveedor);
        if (!$actual) return $this->id_proveedor ? null : ['actual' => null, 'mejor' => $mejor, 'ahorro' => null, 'pct' => null];
        $ahorro = round($actual['precio'] - $mejor['precio'], 2);
        $pct = $actual['precio'] > 0 ? round($ahorro / $actual['precio'] * 100) : 0;
        return $pct >= 3 ? ['actual' => $actual, 'mejor' => $mejor, 'ahorro' => $ahorro, 'pct' => $pct] : null;
    }

    /**
     * Consumo promedio por día de varios insumos (lo que sale por producción y mermas
     * en los últimos DIAS_CONSUMO días). @return Collection id_materia => cantidad/día
     */
    public static function consumoDiario(iterable $ids): Collection
    {
        return MovimientoInventario::whereIn('id_materia', collect($ids))
            ->where('tipo', 'salida')->whereIn('motivo', ['produccion', 'merma'])
            ->where('created_at', '>=', now()->subDays(self::DIAS_CONSUMO))
            ->selectRaw('id_materia, SUM(cantidad) as total')->groupBy('id_materia')
            ->pluck('total', 'id_materia')->map(fn ($t) => round($t / self::DIAS_CONSUMO, 3));
    }

    /** Para cuántos días alcanza el stock con ese consumo (null si casi no se usa). */
    public function diasCobertura(?float $porDia): ?int
    {
        if (!$porDia || $porDia <= 0) return null;
        return (int) floor($this->stock_actual / $porDia);
    }
}
