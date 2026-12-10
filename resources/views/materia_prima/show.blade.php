@extends('layouts.app')
@section('title', $m->nombre)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('materia-prima.index') }}">Materia prima</a></li>
    <li class="breadcrumb-item active">{{ $m->nombre }}</li>
@endsection

@include('partials.inv-estilos')
@push('styles')
<style>
    /* Aviso: otro proveedor lo vende más barato */
    .mp-sug { display: flex; align-items: center; gap: .9rem; flex-wrap: wrap; padding: .85rem 1rem; margin-bottom: 1rem; border-radius: 12px;
              background: var(--m-success-soft); color: var(--m-text); border: 1px solid color-mix(in srgb, var(--m-success) 30%, transparent); }
    .mp-sug-ico { width: 40px; height: 40px; border-radius: 12px; display: grid; place-items: center; flex: 0 0 40px;
                  background: var(--m-success); color: #fff; font-size: 1.1rem; }
    .mp-sug-txt { flex: 1 1 320px; font-size: .86rem; line-height: 1.45; }
    .mp-sug-txt b { color: var(--m-success-text); }
    .mp-sug-acc { display: flex; gap: .4rem; flex-wrap: wrap; }
    /* Anotar un precio ofrecido */
    .mp-anotar { display: grid; grid-template-columns: auto minmax(160px, 1fr) 190px auto; gap: .5rem; align-items: center;
                 margin-top: 1rem; padding-top: .9rem; border-top: 1px dashed var(--m-border); }
    .mp-anotar-t { font-size: .84rem; font-weight: 700; color: var(--m-text-2); white-space: nowrap; }
    .mp-anotar .input-group { flex-wrap: nowrap; }
    @media (max-width: 767px) { .mp-anotar { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
@php
    $u = $m->unidad->abreviatura ?? '';
    $C = \App\Support\Cantidad::class;
    $nivel = $m->estaAgotado() ? 'agotado' : ($m->tieneStockBajo() ? 'bajo' : 'ok');
    // consumo diario redondeado para leerlo fácil (≈ 15.6 kg, no 15.607 kg)
    $porDiaTxt = $porDia ? $C::conUnidad(round($porDia, $porDia >= 10 ? 1 : ($porDia >= 1 ? 2 : 3)), $u) : null;
    $maxDia = max(0.0001, $consumoDias->max('cantidad'));
    $motivos = ['compra' => 'Compra', 'produccion' => 'Producción', 'merma' => 'Merma', 'ajuste_manual' => 'Ajuste', 'devolucion' => 'Devolución'];
@endphp

<div class="inv-hero" style="--acento: {{ $nivel === 'ok' ? 'var(--m-success)' : 'var(--m-danger)' }}">
    <div class="ih-icono"><i class="fas fa-wheat-awn"></i></div>
    <div>
        <small>Insumo · {{ $m->proveedor->nombre ?? 'sin proveedor' }}
            @if($m->es_control) · <span title="Se cuenta en el conteo rápido del PER">insumo de control</span>@endif
            @if($m->estado !== 'activo') · inactivo @endif
        </small>
        <h3>{{ $m->nombre }}</h3>
    </div>
    <div class="ih-datos">
        <div><b>{{ $C::conUnidad($m->stock_actual, $u) }}</b><span>en almacén (mín. {{ $C::conUnidad($m->stock_minimo, $u) }})</span></div>
        <div><b>{{ $dias === null ? '—' : ($dias < 1 ? '< 1 día' : $dias . ' día' . ($dias == 1 ? '' : 's')) }}</b><span>{{ $porDia ? 'se usan ≈ ' . $porDiaTxt . '/día' : 'sin consumo reciente' }}</span></div>
        <div><b>S/ {{ number_format($m->costo_unitario, 2) }}</b><span>por {{ $u }} · valor S/ {{ number_format($m->valor, 2) }}</span></div>
    </div>
    <div class="ih-acciones">
        <a href="{{ route('materia-prima.ajuste', $m) }}" class="btn btn-light btn-sm"><i class="fas fa-balance-scale mr-1"></i>Ajustar stock</a>
        <a href="{{ route('materia-prima.edit', $m) }}" class="btn btn-light btn-sm"><i class="fas fa-edit mr-1"></i>Editar</a>
        @if(auth()->user()->hasPermiso('compras.compras') && $m->tieneStockBajo())
            <a href="{{ route('compras.create', ['materia' => $m->id]) }}" class="btn btn-warning btn-sm"><i class="fas fa-shopping-cart mr-1"></i>Registrar compra</a>
        @endif
        @if(auth()->user()->hasPermiso('reportes.kardex'))
            <a href="{{ route('reportes.kardex', ['item' => 'materia-' . $m->id]) }}" class="btn btn-outline-light btn-sm"><i class="fas fa-file-invoice mr-1"></i>Kardex completo</a>
        @endif
        <a href="{{ route('materia-prima.index') }}" class="btn btn-outline-light btn-sm"><i class="fas fa-arrow-left mr-1"></i>Volver</a>
    </div>
</div>

<div class="inv-grid2 mb-3">
    <div class="inv-box">
        <h5><i class="fas fa-chart-bar"></i>Lo que salió los últimos {{ \App\Models\MateriaPrima::DIAS_CONSUMO }} días</h5>
        <div class="inv-barras">
            @foreach($consumoDias as $d)
                <div class="b" title="{{ $d['fecha']->locale('es')->translatedFormat('D d/m') }}: {{ $C::conUnidad($d['cantidad'], $u) }}">
                    <span style="height: {{ round($d['cantidad'] / $maxDia * 90) }}%"></span>
                    <em>{{ $d['fecha']->format('d') }}</em>
                </div>
            @endforeach
        </div>
        <table class="inv-tabla mt-3">
            <tr><td>Consumo promedio</td><td class="text-right"><b>{{ $porDia ? '≈ ' . $porDiaTxt . ' al día' : '—' }}</b></td></tr>
            <tr><td>Reponer cuando baje de</td><td class="text-right">{{ $C::conUnidad($m->stock_minimo, $u) }}</td></tr>
            <tr><td>Cantidad que se compra</td><td class="text-right">{{ $m->cantidad_reposicion ? $C::conUnidad($m->cantidad_reposicion, $u) : '—' }}</td></tr>
            <tr><td>Último conteo físico</td><td class="text-right">
                @if($ultimoConteo)
                    {{ $ultimoConteo->created_at->format('d/m/Y') }} ·
                    @if($ultimoConteo->diferencia == 0)<span class="inv-mas">coincidió</span>
                    @else<span class="inv-menos">diferencia {{ $C::conUnidad($ultimoConteo->diferencia, $u, true) }}</span>@endif
                @else — @endif
            </td></tr>
        </table>
    </div>

    <div class="inv-box">
        <h5><i class="fas fa-clipboard-list"></i>Se usa en {{ $recetas->count() }} receta{{ $recetas->count() == 1 ? '' : 's' }}</h5>
        @if($recetas->count())
            <table class="inv-tabla" data-tabla>
                <thead><tr><th>Producto</th><th class="text-right">Por tanda</th><th class="text-right">Rinde</th></tr></thead>
                <tbody>
                @foreach($recetas as $d)
                    <tr>
                        <td>
                            @if(auth()->user()->hasPermiso('produccion.recetas'))
                                <a href="{{ route('produccion.receta.editar', $d->receta->producto) }}">{{ $d->receta->producto->nombre }}</a>
                            @else {{ $d->receta->producto->nombre }} @endif
                        </td>
                        <td class="text-right">{{ $C::conUnidad($d->cantidad, $u) }}</td>
                        <td class="text-right text-muted">{{ $d->receta->rendimiento }} und.</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @else
            <p class="text-muted mb-0">Todavía no está en ninguna receta.</p>
        @endif
    </div>
</div>

@php
    $conPrecio = $preciosProv->whereNotNull('precio')->where('activo', true);
    $barato = $conPrecio->min('precio');
    $puedeComprarProv = auth()->user()->hasPermiso('compras.compras');
    $puedeEditarInsumo = auth()->user()->hasPermiso('inventario.materia_prima');
    $fechaCorta = fn ($f) => $f ? $f->locale('es')->isoFormat('D MMM YYYY') : '';
@endphp
<div class="inv-box mb-3" id="precios">
    <h5><i class="fas fa-balance-scale-left"></i>Quién lo vende y a cuánto</h5>

    @if($sugerencia)
        <div class="mp-sug">
            <div class="mp-sug-ico"><i class="fas fa-piggy-bank"></i></div>
            <div class="mp-sug-txt">
                @if($sugerencia['actual'])
                    <b>{{ $sugerencia['mejor']['nombre'] }} lo vende {{ $sugerencia['pct'] }} % más barato.</b>
                    S/ {{ number_format($sugerencia['mejor']['precio'], 2) }} por {{ $u }} contra S/ {{ number_format($sugerencia['actual']['precio'], 2) }} de tu proveedor principal ({{ $sugerencia['actual']['nombre'] }}):
                    ahorras <b>S/ {{ number_format($sugerencia['ahorro'], 2) }}</b> por {{ $u }}.
                @else
                    <b>No tiene proveedor principal.</b> El que lo vende más barato es {{ $sugerencia['mejor']['nombre'] }} (S/ {{ number_format($sugerencia['mejor']['precio'], 2) }} por {{ $u }}).
                @endif
            </div>
            <div class="mp-sug-acc">
                @if($puedeEditarInsumo)
                    <form action="{{ route('materia-prima.principal', $m) }}" method="POST">@csrf
                        <input type="hidden" name="id_proveedor" value="{{ $sugerencia['mejor']['id_proveedor'] }}">
                        <button class="btn btn-sm btn-success"><i class="fas fa-star mr-1"></i>Hacerlo principal</button>
                    </form>
                @endif
                @if($puedeComprarProv)
                    <a href="{{ route('compras.create', ['materia' => $m->id, 'proveedor' => $sugerencia['mejor']['id_proveedor']]) }}" class="btn btn-sm btn-light"><i class="fas fa-cart-plus mr-1"></i>Comprarle</a>
                @endif
            </div>
        </div>
    @endif

    @if($preciosProv->count())
        <div class="table-responsive">
        <table class="inv-tabla" data-tabla>
            <thead><tr><th>Proveedor</th><th class="text-right">Precio actual</th><th class="text-right">Última compra</th><th class="text-right">Diferencia</th><th></th></tr></thead>
            <tbody>
            @foreach($preciosProv as $pp)
                @php $dif = $pp['precio'] !== null && $barato && $pp['activo'] ? round(($pp['precio'] - $barato) / $barato * 100) : null; @endphp
                <tr>
                    <td>
                        <b>{{ $pp['nombre'] }}</b>
                        @if($pp['id_proveedor'] == $m->id_proveedor)<span class="badge-soft badge-soft-primary ml-1"><i class="fas fa-star mr-1"></i>principal</span>@endif
                        @if($pp['precio'] !== null && $pp['activo'] && $pp['precio'] == $barato && $conPrecio->count() > 1)<span class="badge-soft badge-soft-success ml-1">más barato</span>@endif
                        @if(!$pp['activo'])<span class="badge-soft badge-soft-secondary ml-1">inactivo</span>@endif
                    </td>
                    <td class="text-right">
                        @if($pp['precio'] !== null)
                            <b>S/ {{ number_format($pp['precio'], 2) }}</b><small class="text-muted">/{{ $u }}</small>
                            <small class="d-block text-muted">{{ $pp['origen'] === 'cotizacion' ? 'ofrecido el ' : 'cobrado el ' }}{{ $fechaCorta($pp['fecha']) }}</small>
                        @else
                            <span class="text-muted">Sin precio</span>
                            <small class="d-block text-muted">anótalo abajo</small>
                        @endif
                    </td>
                    <td class="text-right">
                        @if($pp['ultimo_compra'] !== null)
                            S/ {{ number_format($pp['ultimo_compra'], 2) }}
                            <small class="d-block text-muted">{{ $fechaCorta($pp['fecha_compra']) }} · {{ $pp['veces'] }} compra{{ $pp['veces'] == 1 ? '' : 's' }}</small>
                        @else
                            <span class="text-muted small">Todavía no le compramos</span>
                        @endif
                    </td>
                    <td class="text-right">
                        @if($dif === null || $conPrecio->count() < 2)<span class="text-muted">—</span>
                        @elseif($dif <= 0)<span class="inv-mas">el mejor</span>
                        @else<span class="inv-menos">+{{ $dif }}%</span>@endif
                    </td>
                    <td class="text-right text-nowrap">
                        @if($puedeEditarInsumo && $pp['activo'] && $pp['id_proveedor'] != $m->id_proveedor)
                            <form action="{{ route('materia-prima.principal', $m) }}" method="POST" class="d-inline">@csrf
                                <input type="hidden" name="id_proveedor" value="{{ $pp['id_proveedor'] }}">
                                <button class="btn btn-sm btn-light" title="Hacer principal"><i class="fas fa-star"></i><span class="d-none d-xl-inline ml-1">Hacer principal</span></button>
                            </form>
                        @endif
                        @if($puedeComprarProv && $pp['activo'])
                            <a href="{{ route('compras.create', ['materia' => $m->id, 'proveedor' => $pp['id_proveedor']]) }}" class="btn btn-sm btn-light"><i class="fas fa-cart-plus mr-1"></i>Comprarle</a>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
        <p class="small text-muted mt-2 mb-0">Precios sin IGV. El <b>precio actual</b> es el más reciente que conoces: lo que te ofreció el proveedor o lo que te cobró en la última compra.
            El costo del insumo (S/ {{ number_format($m->costo_unitario, 2) }}) es el promedio de lo que hay en el almacén, por eso puede ser distinto.</p>
    @else
        <p class="text-muted mb-0">Todavía no sabes quién lo vende. Anota abajo el precio que te ofrece un proveedor.</p>
    @endif

    @if($puedeEditarInsumo && $proveedoresActivos->count())
        <form action="{{ route('materia-prima.precio-proveedor', $m) }}" method="POST" class="mp-anotar">
            @csrf
            <span class="mp-anotar-t"><i class="fas fa-tag mr-1"></i>¿Te ofrecieron otro precio?</span>
            <select name="id_proveedor" class="form-control form-control-sm" required aria-label="Proveedor">
                <option value="">— Proveedor —</option>
                @foreach($proveedoresActivos as $pv)<option value="{{ $pv->id }}">{{ $pv->nombre }}</option>@endforeach
            </select>
            <div class="input-group input-group-sm">
                <div class="input-group-prepend"><span class="input-group-text">S/</span></div>
                <input type="number" name="precio_ofrecido" step="0.01" min="0.01" class="form-control" placeholder="por {{ $u }}, sin IGV" required aria-label="Precio por {{ $u }}">
            </div>
            <button class="btn btn-sm btn-primary"><i class="fas fa-save mr-1"></i>Anotar precio</button>
        </form>
        @error('precio_ofrecido')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        @error('id_proveedor')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
    @endif
</div>

<div class="inv-grid2">
    <div class="inv-box">
        <h5><i class="fas fa-truck"></i>Últimas compras</h5>
        @if($compras->count())
            <table class="inv-tabla" data-tabla>
                <thead><tr><th>Fecha</th><th data-filtro>Proveedor</th><th class="text-right">Cantidad</th><th class="text-right">Precio</th><th></th></tr></thead>
                <tbody>
                @foreach($compras as $d)
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($d->compra->fecha_compra)->format('d/m') }}</td>
                        <td class="text-muted">{{ \Illuminate\Support\Str::limit($d->compra->proveedor->nombre ?? '—', 22) }}</td>
                        <td class="text-right">{{ $C::conUnidad($d->cantidad, $u) }}</td>
                        <td class="text-right">S/ {{ number_format($d->precio_unitario, 2) }}</td>
                        <td>@if($d->compra->estado === 'pendiente')<span class="badge-soft badge-soft-warning">Por recibir</span>@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @else
            <p class="text-muted mb-0">Sin compras registradas.</p>
        @endif
    </div>

    <div class="inv-box">
        <h5><i class="fas fa-exchange-alt"></i>Últimos movimientos</h5>
        @if($movimientos->count())
            <table class="inv-tabla" data-tabla>
                <thead><tr><th>Fecha</th><th data-filtro>Motivo</th><th class="text-right">Cantidad</th><th class="text-right">Quedó</th></tr></thead>
                <tbody>
                @foreach($movimientos as $mv)
                    <tr title="{{ $mv->observacion }} — {{ $mv->usuario->nombre ?? '' }}">
                        <td>{{ $mv->created_at?->format('d/m H:i') }}</td>
                        <td>{{ $motivos[$mv->motivo] ?? ucfirst($mv->motivo) }}</td>
                        <td class="text-right {{ $mv->stock_despues >= $mv->stock_antes ? 'inv-mas' : 'inv-menos' }}">
                            {{ $C::conUnidad($mv->stock_despues - $mv->stock_antes, $u, true) }}
                        </td>
                        <td class="text-right">{{ $C::conUnidad($mv->stock_despues, $u) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            @if(auth()->user()->hasPermiso('inventario.movimientos'))
                <a href="{{ route('movimientos.index', ['id_materia' => $m->id, 'periodo' => 'todo']) }}" class="small d-inline-block mt-2">Ver todos sus movimientos →</a>
            @endif
        @else
            <p class="text-muted mb-0">Sin movimientos.</p>
        @endif
    </div>
</div>
@endsection
