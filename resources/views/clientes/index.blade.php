@extends('layouts.app')
@section('title', 'Clientes')
@section('breadcrumb') <li class="breadcrumb-item active">Clientes</li> @endsection

@include('partials.reportes-estilos')
@include('partials.compras-estilos')

@push('styles')
<style>
    .cl-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 1rem; }
    .cl-card { display: flex; flex-direction: column; border-top: 4px solid var(--tc, var(--m-brand)); }
    .cl-card .item-card-body { padding: 1rem 1.1rem .8rem; flex: 1; }
    .cl-cab { display: flex; gap: .75rem; align-items: center; margin-bottom: .55rem; }
    .cl-avatar { width: 46px; height: 46px; border-radius: 12px; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 800; flex-shrink: 0;
        background: linear-gradient(135deg, color-mix(in srgb, var(--tc) 70%, #000), var(--tc)); font-size: 1rem; }
    .cl-card.is-inactive .cl-avatar { background: #adb5bd; }
    .cl-nombre { font-weight: 800; color: var(--m-text); line-height: 1.2; font-size: .98rem; }
    body.dark-mode .cl-nombre { color: var(--m-text); }
    .cl-sub { font-size: .76rem; color: var(--m-muted); }
    .cl-tipo { display: inline-flex; align-items: center; gap: .3rem; font-size: .7rem; font-weight: 800; border-radius: 20px; padding: .12rem .55rem;
        background: color-mix(in srgb, var(--tc) 12%, transparent); color: var(--tc); }
    body.dark-mode .cl-tipo { color: color-mix(in srgb, var(--tc) 55%, #fff); }
    .cl-numeros { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .4rem; margin-top: .7rem; }
    .cl-numeros div { background: var(--m-surface-2); border-radius: 9px; padding: .4rem .3rem; text-align: center; }
    .cl-numeros b { display: block; font-size: .92rem; color: var(--m-text); line-height: 1.15; }
    .cl-numeros span { font-size: .64rem; color: var(--m-muted); font-weight: 700; letter-spacing: .02em; }
    body.dark-mode .cl-numeros div { background: var(--m-surface-2); }
    body.dark-mode .cl-numeros b { color: var(--m-text); }
    .cl-ultima { font-size: .76rem; color: var(--m-muted); margin-top: .55rem; }
    .cl-ultima.alerta { color: var(--m-danger-text); font-weight: 700; }
    .cl-ultima.bien { color: var(--m-success-text); font-weight: 700; }
    .cl-nota { font-size: .76rem; color: var(--m-muted); background: var(--m-warning-soft); border-radius: 8px; padding: .3rem .55rem; margin-top: .5rem; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    body.dark-mode .cl-nota { background: var(--m-warning-soft); color: var(--m-warning-text); }
    .cl-general { font-size: .72rem; font-weight: 700; color: var(--m-info-text); background: #eef4fb; border-radius: 8px; padding: .3rem .55rem; margin-top: .5rem; }
    body.dark-mode .cl-general { background: var(--m-info-soft); color: var(--m-info-text); }
    .cl-tipos { display: flex; gap: .35rem; flex-wrap: wrap; margin-bottom: .8rem; }
    .cl-tipos a { display: inline-flex; align-items: center; gap: .35rem; border: 1.5px solid var(--m-border); background: var(--m-surface); border-radius: 20px; padding: .22rem .7rem;
        font-size: .76rem; font-weight: 700; color: var(--m-text-2); text-decoration: none !important; }
    .cl-tipos a i { color: var(--tc); }
    .cl-tipos a small { color: var(--m-muted-2); font-weight: 700; }
    .cl-tipos a.activo { border-color: var(--tc, var(--m-brand)); background: color-mix(in srgb, var(--tc, var(--m-brand)) 10%, #fff); color: var(--m-text); }
    body.dark-mode .cl-tipos a { background: var(--m-surface); border-color: var(--m-border); color: var(--m-text-2); }
    body.dark-mode .cl-tipos a.activo { background: var(--m-surface-3); color: #fff; }
    .pagination, .pg-list { flex-wrap: wrap; }
</style>
@endpush

@section('content')
@php
    $T = \App\Models\Cliente::TIPOS;
    $filtros = request()->except(['page', 'vista']);
    $hayFiltros = request()->filled('buscar') || request()->filled('tipo') || request()->filled('estado') || $vista !== 'todos';
@endphp

<div class="page-toolbar">
    <div>
        <h2><i class="fas fa-users mr-2 text-success"></i>Clientes</h2>
        <p>Bodegas, colegios, restaurantes y personas que nos compran</p>
    </div>
    <div class="toolbar-actions">
        <a href="{{ route('clientes.create') }}" class="btn btn-primary"><i class="fas fa-plus mr-1"></i>Nuevo cliente</a>
    </div>
</div>

<div class="inv-hero" style="--acento:var(--m-success)">
    <div class="ih-icono"><i class="fas fa-users"></i></div>
    <div>
        <small>Clientes este mes</small>
        <h3>S/ {{ number_format($stats['total_mes'], 2) }}</h3>
        <small style="text-transform:none;letter-spacing:0;opacity:.85">comprados por {{ $stats['compraron'] }} cliente(s) con nombre · mostrador S/ {{ number_format($stats['mostrador'], 2) }}</small>
    </div>
    <div class="ih-datos">
        <div><b>{{ $stats['activos'] }}</b><span>clientes activos{{ $stats['inactivos'] ? ' · ' . $stats['inactivos'] . ' inactivo(s)' : '' }}</span></div>
        <div><b>{{ $stats['top']?->cliente?->nombre ?? '—' }}</b><span>el que más compró este mes{{ $stats['top'] ? ' (S/ ' . number_format($stats['top']->total, 0) . ')' : '' }}</span></div>
        <div><b>{{ $stats['nuevos'] }}</b><span>nuevo(s) este mes</span></div>
    </div>
</div>

@if($stats['recuperar'])
<div class="inv-resumen">
    <a href="{{ route('clientes.index', ['vista' => 'recuperar']) }}" class="ir {{ $vista === 'recuperar' ? 'activo' : '' }}">
        <i class="fas fa-user-clock" style="color: var(--m-danger-text)"></i><b>{{ $stats['recuperar'] }}</b> cliente(s) dejaron de comprar hace más de {{ \App\Models\Cliente::DIAS_SIN_COMPRAR }} días · escríbeles
    </a>
</div>
@endif

<div class="inv-chips">
    @foreach(\App\Http\Controllers\ClientesController::VISTAS as $clave => $texto)
        <a href="{{ route('clientes.index', $filtros + ['vista' => $clave]) }}" class="inv-chip {{ $vista === $clave ? 'activo' : '' }}">{{ $texto }}</a>
    @endforeach
</div>

<form method="GET" action="{{ route('clientes.index') }}" class="filter-bar flex-wrap" style="gap:.6rem">
    <div class="search-box flex-grow-1" style="min-width:220px;">
        <i class="fas fa-search"></i>
        <input type="text" name="buscar" data-sugerencias="clientes" autocomplete="off" class="form-control" placeholder="Nombre, RUC, DNI o teléfono…" value="{{ request('buscar') }}">
    </div>
    <label class="fb-label mb-0">Tipo</label>
    <select name="tipo" class="form-control" style="width:auto" onchange="this.form.submit()">
        <option value="">Todos</option>
        @foreach($T as $clave => $t)
            <option value="{{ $clave }}" {{ request('tipo') === $clave ? 'selected' : '' }}>{{ $t['label'] }}</option>
        @endforeach
    </select>
    <label class="fb-label mb-0">Mostrar</label>
    <select name="vista" class="form-control" style="width:auto" onchange="this.form.submit()">
        @foreach(\App\Http\Controllers\ClientesController::VISTAS as $clave => $texto)
            <option value="{{ $clave }}" {{ $vista === $clave ? 'selected' : '' }}>{{ $texto }}</option>
        @endforeach
    </select>
    <label class="fb-label mb-0">Estado</label>
    <select name="estado" class="form-control" style="width:auto" onchange="this.form.submit()">
        <option value="">Todos</option>
        <option value="activo"   {{ request('estado') === 'activo'   ? 'selected' : '' }}>Activo</option>
        <option value="inactivo" {{ request('estado') === 'inactivo' ? 'selected' : '' }}>Inactivo</option>
    </select>
    <label class="fb-label mb-0">Ordenar</label>
    <select name="orden" class="form-control" style="width:auto" onchange="this.form.submit()">
        @foreach(\App\Http\Controllers\ClientesController::ORDENES as $clave => $texto)
            <option value="{{ $clave }}" {{ $orden === $clave ? 'selected' : '' }}>{{ $texto }}</option>
        @endforeach
    </select>
    <button type="submit" class="btn btn-light"><i class="fas fa-filter mr-1"></i>Filtrar</button>
    @if($hayFiltros || request('orden'))
        <a href="{{ route('clientes.index') }}" class="btn btn-light text-muted"><i class="fas fa-times mr-1"></i>Limpiar</a>
    @endif
    @include('partials.vista-cambio', ['clave' => 'clientes'])
</form>

<div class="cl-tipos">
    <a href="{{ route('clientes.index', request()->except(['page', 'tipo'])) }}" class="{{ request('tipo') ? '' : 'activo' }}" style="--tc:var(--m-brand)">Todos los tipos</a>
    @foreach($T as $clave => $t)
        @if($porTipo[$clave] ?? 0)
            <a href="{{ route('clientes.index', array_merge(request()->except('page'), ['tipo' => $clave])) }}" class="{{ request('tipo') === $clave ? 'activo' : '' }}" style="--tc: {{ $t['color'] }}">
                <i class="fas {{ $t['icono'] }}"></i>{{ $t['label'] }} <small>{{ $porTipo[$clave] }}</small>
            </a>
        @endif
    @endforeach
</div>

@if($clientes->count())
<div class="cl-grid vista-tarjetas">
    @foreach($clientes as $c)
        @php
            $activo = ($c->estado ?? 'activo') !== 'inactivo';
            $general = $c->esGeneral();
            $dias = $c->ultima_compra ? (int) \Carbon\Carbon::parse($c->ultima_compra)->startOfDay()->diffInDays(today()) : null;
            $recuperar = $activo && !$general && $dias !== null && $dias >= \App\Models\Cliente::DIAS_SIN_COMPRAR;
        @endphp
        <div class="item-card cl-card clic-tarjeta {{ $activo ? '' : 'is-inactive' }}" style="--tc: {{ $c->color_tipo }}"
             data-href="{{ route('clientes.show', $c) }}" role="link" tabindex="0" aria-label="Ver cliente {{ $c->nombre }}">
            <div class="item-card-body">
                <div class="cl-cab">
                    <div class="cl-avatar" title="{{ $c->tipo_label }}">@if($general)<i class="fas fa-store-alt"></i>@else{{ $c->getIniciales() }}@endif</div>
                    <div style="min-width:0">
                        <div class="cl-nombre">{{ $c->nombre }}</div>
                        <div class="cl-sub">
                            <span class="cl-tipo"><i class="fas {{ $c->icono }}"></i>{{ $c->tipo_label }}</span>
                            {{ $c->distrito ? ' · ' . $c->distrito : '' }}{{ !$activo ? ' · inactivo' : '' }}
                        </div>
                    </div>
                </div>

                @if($general)
                    <div class="cl-general"><i class="fas fa-info-circle mr-1"></i>Ventas de mostrador sin datos del cliente.</div>
                @else
                    <div class="cl-sub mb-2">{{ $c->documento ?? 'Sin RUC ni DNI' }}{{ $c->contacto ? ' · ' . $c->contacto : '' }}</div>
                    <div class="pv-contacto">
                        @if($c->whatsapp)<a class="wa" href="https://wa.me/{{ $c->whatsapp }}" target="_blank" rel="noopener" title="Escribir por WhatsApp"><i class="fab fa-whatsapp"></i>WhatsApp</a>@endif
                        @if($c->telefono)<a href="tel:{{ preg_replace('/[^\d+]/', '', $c->telefono) }}" title="Llamar"><i class="fas fa-phone"></i>{{ $c->telefono }}</a>@endif
                        @if($c->email)<a href="mailto:{{ $c->email }}" title="{{ $c->email }}"><i class="fas fa-envelope"></i>Correo</a>@endif
                        @if(!$c->telefono && !$c->email)<span class="small text-muted">Sin datos de contacto</span>@endif
                    </div>
                @endif

                <div class="cl-numeros">
                    <div><b>{{ $c->compras_count }}</b><span>Compras</span></div>
                    <div><b>S/ {{ number_format($c->total_comprado ?? 0, 0) }}</b><span>Total</span></div>
                    <div><b>S/ {{ number_format($c->total_mes ?? 0, 0) }}</b><span>Este mes</span></div>
                </div>
                @php $frecuente = !$general && $c->compras_30 >= 4; @endphp
                <div class="cl-ultima {{ $recuperar ? 'alerta' : ($frecuente ? 'bien' : '') }}">
                    <i class="far fa-calendar mr-1"></i>
                    @if(!$c->ultima_compra) Todavía no compra
                    @else Última compra: {{ $dias === 0 ? 'hoy' : ($dias === 1 ? 'ayer' : 'hace ' . $dias . ' días') }}
                        @if($recuperar) · <b>por recuperar</b>@elseif($frecuente) · frecuente ({{ $c->compras_30 }} en 30 días)@endif
                    @endif
                </div>
                @if($c->notas)<div class="cl-nota" title="{{ $c->notas }}"><i class="fas fa-sticky-note mr-1"></i>{{ $c->notas }}</div>@endif
            </div>

            <div class="item-card-footer">
                @include('clientes.partials._acciones', ['c' => $c])
            </div>
        </div>
    @endforeach
</div>

<div class="table-card vista-tabla">
    <div class="table-responsive">
        <table class="table table-modern table-hover mb-0">
            <thead>
                <tr>
                    <th>Cliente</th><th>Documento</th><th>Contacto</th><th class="vt-num">Compras</th>
                    <th class="vt-num">Total</th><th class="vt-num">Este mes</th><th>Última compra</th><th>Estado</th><th class="text-right">Acciones</th>
                </tr>
            </thead>
            <tbody>
            @foreach($clientes as $c)
                @php
                    $activo = ($c->estado ?? 'activo') !== 'inactivo';
                    $general = $c->esGeneral();
                    $dias = $c->ultima_compra ? (int) \Carbon\Carbon::parse($c->ultima_compra)->startOfDay()->diffInDays(today()) : null;
                    $recuperar = $activo && !$general && $dias !== null && $dias >= \App\Models\Cliente::DIAS_SIN_COMPRAR;
                @endphp
                <tr class="{{ $activo ? '' : 'is-inactive' }}" data-href="{{ route('clientes.show', $c) }}" tabindex="0" aria-label="Ver cliente {{ $c->nombre }}">
                    <td>
                        <div class="vt-ficha">
                            <span class="vt-ic" style="--vt-color: {{ $c->color_tipo }}">@if($general)<i class="fas fa-store-alt"></i>@else{{ $c->getIniciales() }}@endif</span>
                            <div>
                                <div class="vt-nombre"><a href="{{ route('clientes.show', $c) }}">{{ $c->nombre }}</a></div>
                                <div class="vt-sub"><i class="fas {{ $c->icono }} mr-1"></i>{{ $c->tipo_label }}{{ $c->distrito ? ' · ' . $c->distrito : '' }}</div>
                            </div>
                        </div>
                    </td>
                    <td>{{ $general ? '—' : ($c->documento ?? 'Sin RUC ni DNI') }}</td>
                    <td>
                        @if($general)<span class="text-muted">Mostrador</span>
                        @else
                            <div>{{ $c->contacto ?: '—' }}</div>
                            <div class="vt-sub">
                                @if($c->telefono)<a href="tel:{{ preg_replace('/[^\d+]/', '', $c->telefono) }}">{{ $c->telefono }}</a>@endif
                                @if($c->whatsapp) · <a href="https://wa.me/{{ $c->whatsapp }}" target="_blank" rel="noopener"><i class="fab fa-whatsapp"></i></a>@endif
                            </div>
                        @endif
                    </td>
                    <td class="vt-num">{{ $c->compras_count }}</td>
                    <td class="vt-num">S/ {{ number_format($c->total_comprado ?? 0, 2) }}</td>
                    <td class="vt-num">S/ {{ number_format($c->total_mes ?? 0, 2) }}</td>
                    <td class="{{ $recuperar ? 'vt-alerta' : '' }}">
                        @if(!$c->ultima_compra)<span class="text-muted">Todavía no compra</span>
                        @else{{ $dias === 0 ? 'Hoy' : ($dias === 1 ? 'Ayer' : 'Hace ' . $dias . ' días') }}@if($recuperar)<div class="vt-sub">por recuperar</div>@endif
                        @endif
                    </td>
                    <td class="vt-estado">@include('clientes.partials._acciones', ['c' => $c, 'solo' => 'estado'])</td>
                    <td class="vt-acciones">@include('clientes.partials._acciones', ['c' => $c, 'solo' => 'botones'])</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@include('partials.paginacion', ['p' => $clientes, 'defecto' => 18, 'nombre' => 'clientes'])
@else
<div class="empty-state">
    <i class="fas fa-users"></i>
    @if($hayFiltros)
        <p>No hay clientes con estos filtros.</p>
        <a href="{{ route('clientes.index') }}" class="btn btn-light"><i class="fas fa-times mr-1"></i>Limpiar filtros</a>
    @else
        <p>Todavía no tienes clientes registrados.</p>
        <a href="{{ route('clientes.create') }}" class="btn btn-primary"><i class="fas fa-plus mr-1"></i>Registrar el primero</a>
    @endif
</div>
@endif
@endsection
