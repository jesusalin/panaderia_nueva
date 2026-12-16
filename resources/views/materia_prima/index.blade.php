@extends('layouts.app')
@section('title', 'Materia prima')
@section('breadcrumb') <li class="breadcrumb-item active">Materia prima</li> @endsection

@include('partials.inv-estilos')

@push('styles')
<style>
    .mp-card .item-card-media { height: 74px; }
    .mp-card .item-card-media > i { color: var(--m-brand-text); }
    .mp-card .item-card-title a { color: inherit; }
    .mp-card .item-card-title a:hover { color: var(--m-brand-text); text-decoration: none; }
    .mp-valor { font-size: .78rem; color: #8a8a9d; margin-top: .15rem; } .mp-valor b { color: var(--m-ink-deep); } body.dark-mode .mp-valor b { color: var(--m-text); }
    .mp-cob { display: flex; justify-content: space-between; align-items: center; font-size: .78rem; color: var(--m-muted); margin-top: .55rem; }
    .mp-cob b { color: var(--m-text); }
    .mp-cob .corto b { color: var(--m-danger-text); }
    body.dark-mode .mp-cob b { color: var(--m-text); }
    body.dark-mode .mp-cob .corto b { color: var(--m-danger-text); }
    .mp-control { position: absolute; left: .55rem; top: .55rem; font-size: .66rem; font-weight: 800; padding: .15rem .5rem; border-radius: 20px; background: rgba(26,26,46,.75); color: #fff; }
</style>
@endpush

@section('content')

<div class="page-toolbar">
    <div>
        <h2><i class="fas fa-boxes mr-2 text-secondary"></i>Materia prima</h2>
        <p>Insumos con los que se produce (harina, azúcar, lácteos, etc.)</p>
    </div>
    <div class="toolbar-actions">
        @if(auth()->user()->hasPermiso('inventario.conteo'))
        <a href="{{ route('conteo-fisico.index') }}" class="btn btn-outline-secondary"><i class="fas fa-clipboard-check mr-1"></i>Conteo físico</a>
        @endif
        <a href="{{ route('materia-prima.create') }}" class="btn btn-primary">
            <i class="fas fa-plus mr-1"></i>Nuevo insumo
        </a>
    </div>
</div>

<div class="inv-resumen">
    <a href="{{ route('materia-prima.index') }}" class="ir {{ !request('stock') ? 'activo' : '' }}"><b>{{ $stats['total'] }}</b> insumos <small>({{ $stats['activos'] }} activos)</small></a>
    <a href="{{ route('materia-prima.index', ['stock' => 'bajo', 'estado' => 'activo', 'orden' => 'urgente']) }}" class="ir bajo {{ request('stock') === 'bajo' ? 'activo' : '' }}"><i class="fas fa-exclamation-triangle"></i><b>{{ $stats['bajo'] }}</b> con stock bajo</a>
    <a href="{{ route('materia-prima.index', ['stock' => 'agotado', 'estado' => 'activo']) }}" class="ir agotado {{ request('stock') === 'agotado' ? 'activo' : '' }}"><i class="fas fa-times-circle"></i><b>{{ $stats['agotados'] }}</b> agotados</a>
    <span class="ir valor" title="Stock × costo unitario de los insumos activos"><i class="fas fa-coins"></i>Valor del almacén: <b>S/ {{ number_format($stats['valor'], 2) }}</b></span>
</div>

<form method="GET" action="{{ route('materia-prima.index') }}" class="filter-bar flex-wrap" style="gap:.6rem">
    <div class="search-box flex-grow-1" style="min-width:220px;">
        <i class="fas fa-search"></i>
        <input type="text" name="buscar" data-sugerencias="insumos" autocomplete="off" class="form-control" placeholder="Buscar insumo..." value="{{ request('buscar') }}">
    </div>
    <label class="fb-label mb-0">Proveedor</label>
    <select name="proveedor" class="form-control" style="width:auto;" onchange="this.form.submit()">
        <option value="">Todos</option>
        <option value="ninguno" {{ request('proveedor') === 'ninguno' ? 'selected' : '' }}>Sin proveedor</option>
        @foreach($proveedores as $pr)
            <option value="{{ $pr->id }}" {{ request('proveedor') == $pr->id ? 'selected' : '' }}>{{ $pr->nombre }}</option>
        @endforeach
    </select>
    <label class="fb-label mb-0">Stock</label>
    <select name="stock" class="form-control" style="width:auto;" onchange="this.form.submit()">
        <option value="">Todos</option>
        <option value="ok"      {{ request('stock') === 'ok'      ? 'selected' : '' }}>Suficiente</option>
        <option value="bajo"    {{ request('stock') === 'bajo'    ? 'selected' : '' }}>Bajo</option>
        <option value="agotado" {{ request('stock') === 'agotado' ? 'selected' : '' }}>Agotado</option>
    </select>
    <label class="fb-label mb-0">Estado</label>
    <select name="estado" class="form-control" style="width:auto;" onchange="this.form.submit()">
        <option value="">Todos</option>
        <option value="activo"   {{ request('estado') === 'activo'   ? 'selected' : '' }}>Activo</option>
        <option value="inactivo" {{ request('estado') === 'inactivo' ? 'selected' : '' }}>Inactivo</option>
    </select>
    <label class="fb-label mb-0">Ordenar</label>
    <select name="orden" class="form-control" style="width:auto;" onchange="this.form.submit()">
        <option value="">Nombre (A-Z)</option>
        <option value="urgente" {{ request('orden') === 'urgente' ? 'selected' : '' }}>Más urgentes de reponer</option>
        <option value="dias"    {{ request('orden') === 'dias'    ? 'selected' : '' }}>Menos días de stock</option>
        <option value="valor"   {{ request('orden') === 'valor'   ? 'selected' : '' }}>Mayor valor en almacén</option>
    </select>
    <button type="submit" class="btn btn-light"><i class="fas fa-filter mr-1"></i>Filtrar</button>
    @if(request('buscar') || request('proveedor') || request('estado') || request('stock') || request('orden'))
        <a href="{{ route('materia-prima.index') }}" class="btn btn-light text-muted"><i class="fas fa-times mr-1"></i>Limpiar</a>
    @endif
    @include('partials.vista-cambio', ['clave' => 'materia_prima'])
</form>

@if($materias->count() > 0)
<div class="card-grid vista-tarjetas">
    @foreach($materias as $m)
        @php
            $u = $m->unidad->abreviatura ?? '';
            // Barra llena al 100% cuando el stock duplica el mínimo
            $referencia = max($m->stock_minimo * 2, 0.001);
            $porcentaje = min(100, round(($m->stock_actual / $referencia) * 100));
            $porDia = $consumo[$m->id] ?? null;
            $dias = $m->diasCobertura($porDia);
        @endphp
        <div class="item-card mp-card clic-tarjeta {{ $m->estado !== 'activo' ? 'is-inactive' : '' }}" data-href="{{ route('materia-prima.show', $m) }}" role="link" tabindex="0" aria-label="Ver ficha de {{ $m->nombre }}">
            <span class="clic-ver">Ver ficha <i class="fas fa-chevron-right ml-1"></i></span>
            <a href="{{ route('materia-prima.show', $m) }}" class="item-card-media" style="text-decoration:none;" title="Ver ficha del insumo">
                <i class="fas fa-wheat-awn"></i>
                @if($m->es_control)<span class="mp-control" title="Se cuenta en el conteo rápido del PER">Control</span>@endif
                <span class="ic-badge">
                    @if($m->estado !== 'activo')
                        <span class="badge-soft badge-soft-secondary">Inactivo</span>
                    @elseif($m->estaAgotado())
                        <span class="badge-soft badge-soft-danger"><i class="fas fa-times-circle mr-1"></i>Agotado</span>
                    @elseif($m->tieneStockBajo())
                        <span class="badge-soft badge-soft-danger"><i class="fas fa-exclamation-triangle mr-1"></i>Stock bajo</span>
                    @endif
                </span>
            </a>

            <div class="item-card-body">
                <div class="item-card-cat">{{ $m->proveedor->nombre ?? 'Sin proveedor asignado' }}</div>
                <h3 class="item-card-title"><a href="{{ route('materia-prima.show', $m) }}">{{ $m->nombre }}</a></h3>

                <div class="stock-gauge">
                    <div class="sg-track">
                        <div class="sg-fill {{ $m->tieneStockBajo() ? 'bajo' : 'ok' }}" style="width: {{ $porcentaje }}%;"></div>
                    </div>
                    <div class="sg-labels">
                        <span>Hay: <strong>{{ \App\Support\Cantidad::conUnidad($m->stock_actual, $u) }}</strong></span>
                        <span>Mín.: {{ \App\Support\Cantidad::conUnidad($m->stock_minimo, $u) }}</span>
                    </div>
                </div>

                <div class="item-card-price" style="font-size:1.05rem;">
                    S/ {{ number_format($m->costo_unitario, 2) }}
                    <span class="ic-cost">por {{ $u }}</span>
                </div>
                <div class="mp-valor">En almacén: <b>S/ {{ number_format($m->valor, 2) }}</b></div>
                <div class="mp-cob">
                    @if($dias !== null)
                        <span class="{{ $dias < 3 ? 'corto' : '' }}" title="Se usan ≈ {{ \App\Support\Cantidad::conUnidad(round($porDia, $porDia >= 1 ? 2 : 3), $u) }} al día">
                            <i class="far fa-calendar-alt mr-1"></i>Alcanza para <b>{{ $dias < 1 ? 'menos de 1 día' : $dias . ' día' . ($dias == 1 ? '' : 's') }}</b>
                        </span>
                    @else
                        <span><i class="far fa-calendar-alt mr-1"></i>Sin consumo reciente</span>
                    @endif
                </div>
            </div>

            <div class="item-card-footer">
                @include('materia_prima.partials._acciones', ['m' => $m])
            </div>
        </div>
    @endforeach
</div>

<div class="table-card vista-tabla">
    <div class="table-responsive">
        <table class="table table-modern table-hover mb-0">
            <thead>
                <tr>
                    <th>Insumo</th><th>Proveedor</th><th>Stock</th><th class="vt-num">Mínimo</th>
                    <th class="vt-num">Precio</th><th class="vt-num">En almacén</th><th>Alcanza para</th><th>Estado</th><th class="text-right">Acciones</th>
                </tr>
            </thead>
            <tbody>
            @foreach($materias as $m)
                @php
                    $u = $m->unidad->abreviatura ?? '';
                    $porcentaje = min(100, round(($m->stock_actual / max($m->stock_minimo * 2, 0.001)) * 100));
                    $porDia = $consumo[$m->id] ?? null;
                    $dias = $m->diasCobertura($porDia);
                    $nivel = $m->estaAgotado() ? 'agotado' : ($m->tieneStockBajo() ? 'bajo' : 'ok');
                @endphp
                <tr class="{{ $m->estado !== 'activo' ? 'is-inactive' : '' }}" data-href="{{ route('materia-prima.show', $m) }}" tabindex="0" aria-label="Ver ficha de {{ $m->nombre }}">
                    <td>
                        <div class="vt-ficha">
                            <span class="vt-ic"><i class="fas fa-wheat-awn"></i></span>
                            <div>
                                <div class="vt-nombre"><a href="{{ route('materia-prima.show', $m) }}">{{ $m->nombre }}</a></div>
                                @if($m->es_control)<span class="badge-soft badge-soft-secondary" title="Se cuenta en el conteo rápido del PER">Control</span>@endif
                                @if($m->estado === 'activo' && $nivel === 'agotado')<span class="badge-soft badge-soft-danger">Agotado</span>
                                @elseif($m->estado === 'activo' && $nivel === 'bajo')<span class="badge-soft badge-soft-danger">Stock bajo</span>@endif
                            </div>
                        </div>
                    </td>
                    <td>{{ $m->proveedor->nombre ?? 'Sin proveedor' }}</td>
                    <td>
                        <div class="vt-barra {{ $nivel }}">
                            <div class="vt-pista"><span style="width: {{ $porcentaje }}%"></span></div>
                            <b>{{ \App\Support\Cantidad::conUnidad($m->stock_actual, $u) }}</b>
                        </div>
                    </td>
                    <td class="vt-num">{{ \App\Support\Cantidad::conUnidad($m->stock_minimo, $u) }}</td>
                    <td class="vt-num">S/ {{ number_format($m->costo_unitario, 2) }} / {{ $u }}</td>
                    <td class="vt-num">S/ {{ number_format($m->valor, 2) }}</td>
                    <td class="{{ $dias !== null && $dias < 3 ? 'vt-alerta' : '' }}">
                        @if($dias !== null){{ $dias < 1 ? 'Menos de 1 día' : $dias . ' día' . ($dias == 1 ? '' : 's') }}@else<span class="text-muted">Sin consumo</span>@endif
                    </td>
                    <td class="vt-estado">@include('materia_prima.partials._acciones', ['m' => $m, 'solo' => 'estado'])</td>
                    <td class="vt-acciones">@include('materia_prima.partials._acciones', ['m' => $m, 'solo' => 'botones'])</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@include('partials.paginacion', ['p' => $materias, 'defecto' => 12, 'nombre' => 'insumos'])
@else
<div class="empty-state">
    <i class="fas fa-boxes"></i>
    <p>{{ request('buscar') || request('proveedor') || request('estado') || request('stock') ? 'Ningún insumo coincide con ese filtro' : 'Todavía no tienes materia prima registrada' }}</p>
    <a href="{{ route('materia-prima.create') }}" class="btn btn-primary"><i class="fas fa-plus mr-1"></i>Crear el primero</a>
</div>
@endif

@endsection
