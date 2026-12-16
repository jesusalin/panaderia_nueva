@extends('layouts.app')
@section('title', 'Categorías')
@section('breadcrumb') <li class="breadcrumb-item active">Categorías</li> @endsection

@push('styles')
<style>
    .cat-toolbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
    .cat-toolbar h2 { font-weight: 800; margin: 0; color: var(--m-text); }
    .cat-toolbar p { margin: .15rem 0 0; color: var(--m-muted); font-size: .88rem; }

    .cat-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 1.1rem; }
    .cat-card {
        background: var(--m-surface); border-radius: 14px; padding: 1.3rem; box-shadow: 0 2px 12px rgba(0,0,0,.05);
        border: 1.5px solid transparent; transition: all .15s; position: relative;
    }
    .cat-card:hover { box-shadow: 0 6px 20px rgba(0,0,0,.08); border-color: var(--m-border-strong); }
    .cat-card.inactiva { border-color: var(--m-danger-soft); }
    .cat-card.inactiva .cat-icon { filter: grayscale(.3); }

    .cat-head { display: flex; align-items: flex-start; gap: .85rem; margin-bottom: .8rem; }
    .cat-icon {
        width: 50px; height: 50px; border-radius: 12px; flex-shrink: 0;
        background: linear-gradient(135deg, var(--m-ink-deep), var(--m-brand)); color: #fff;
        display: flex; align-items: center; justify-content: center; font-size: 1.3rem;
    }
    .cat-name { font-weight: 800; color: var(--m-text); margin: 0; font-size: 1.05rem; }
    .cat-desc { font-size: .82rem; color: var(--m-muted); margin: .15rem 0 0; line-height: 1.35; }

    .cat-meta { display: flex; align-items: center; justify-content: space-between; margin-top: 1rem; padding-top: .9rem; border-top: 1px solid var(--m-border); }
    .cat-count { font-size: .78rem; color: var(--m-muted); }
    .cat-count strong { color: var(--m-text); font-size: .95rem; }

    .cat-actions { display: flex; gap: .4rem; }
    .cat-actions .btn { width: 32px; height: 32px; padding: 0; display: flex; align-items: center; justify-content: center; border-radius: 8px; }
    .cat-actions .btn[disabled] { cursor: not-allowed; opacity: .4; }

    .estado-switch { display: flex; align-items: center; gap: .4rem; cursor: pointer; border: none; background: none; padding: 0; }
    .estado-switch .track {
        width: 34px; height: 18px; border-radius: 20px; background: var(--m-border-strong); position: relative; transition: background .15s;
    }
    .estado-switch .track::after {
        content: ''; position: absolute; top: 2px; left: 2px; width: 14px; height: 14px; border-radius: 50%;
        background: var(--m-surface); transition: left .15s;
    }
    .estado-switch.activa .track { background: var(--m-success); }
    .estado-switch.activa .track::after { left: 18px; }
    .estado-switch .txt { font-size: .74rem; font-weight: 700; color: var(--m-muted); }
    .estado-switch.activa .txt { color: var(--m-success-text); }

    .empty-state { text-align: center; padding: 4rem 1rem; color: var(--m-muted-2); }
    .empty-state i { font-size: 2.6rem; margin-bottom: .8rem; opacity: .5; }

    .cat-card { border-top: 4px solid var(--cat-color, var(--m-brand)); }
    .cat-icon { background: linear-gradient(135deg, var(--m-ink-deep), var(--cat-color, var(--m-brand))); }
    .cat-name a { color: inherit; }
    .cat-name a:hover { color: var(--cat-color, var(--m-brand)); text-decoration: none; }
    .cat-chips { display: flex; flex-wrap: wrap; gap: .35rem; margin-top: .2rem; }
    .cat-chip { font-size: .74rem; font-weight: 700; padding: .2rem .55rem; border-radius: 20px; background: var(--m-surface-2); color: var(--m-muted); }
    .cat-chip.bajo { background: var(--m-danger-soft); color: var(--m-danger-text); }
    .cat-chip.ok   { background: var(--m-success-soft); color: var(--m-success-text); }
    .cat-chip.vacia { background: var(--m-surface-2); color: var(--m-muted-2); font-style: italic; }
    a.cat-chip:hover { text-decoration: none; filter: brightness(.95); }
    .cat-stats { display: flex; gap: 1.4rem; flex-wrap: wrap; font-size: .85rem; color: var(--m-muted); margin-bottom: 1rem; }
    .cat-stats b { color: var(--m-text); font-size: 1.05rem; }
    body.dark-mode .cat-card { background: var(--m-surface); }
    body.dark-mode .cat-name, body.dark-mode .cat-stats b, body.dark-mode .cat-count strong { color: var(--m-text); }
    body.dark-mode .cat-meta { border-top-color: var(--m-border); }
    body.dark-mode .cat-chip { background: var(--m-surface-2); color: var(--m-muted); }
</style>
@endpush

@section('content')

<div class="cat-toolbar">
    <div>
        <h2><i class="fas fa-tags mr-2 text-primary"></i>Categorías</h2>
        <p>Agrupa tus productos por tipo para organizarlos mejor</p>
    </div>
    <a href="{{ route('categorias.create') }}" class="btn btn-primary">
        <i class="fas fa-plus mr-1"></i>Nueva categoría
    </a>
</div>

<div class="cat-stats">
    <span><b>{{ $stats['total'] }}</b> categorías</span>
    <span><b>{{ $stats['activas'] }}</b> activas</span>
    @if($stats['vacias'])<span><b>{{ $stats['vacias'] }}</b> sin productos</span>@endif
</div>

@php $hayFiltros = request('buscar') || request('estado') || request('contenido') || request('orden'); @endphp
<form method="GET" action="{{ route('categorias.index') }}" class="filter-bar flex-wrap" style="gap:.6rem">
    <div class="search-box flex-grow-1" style="min-width:220px;">
        <i class="fas fa-search"></i>
        <input type="text" name="buscar" data-sugerencias="categorias" autocomplete="off" class="form-control" placeholder="Buscar categoría…" value="{{ request('buscar') }}">
    </div>
    <label class="fb-label mb-0">Productos</label>
    <select name="contenido" class="form-control" style="width:auto;" onchange="this.form.submit()">
        <option value="">Todas</option>
        @foreach(\App\Http\Controllers\CategoriasController::CONTENIDO as $clave => $texto)
            <option value="{{ $clave }}" {{ request('contenido') === $clave ? 'selected' : '' }}>{{ $texto }}</option>
        @endforeach
    </select>
    <label class="fb-label mb-0">Estado</label>
    <select name="estado" class="form-control" style="width:auto;" onchange="this.form.submit()">
        <option value="">Todas</option>
        <option value="activo"   {{ request('estado') === 'activo'   ? 'selected' : '' }}>Activas</option>
        <option value="inactivo" {{ request('estado') === 'inactivo' ? 'selected' : '' }}>Inactivas</option>
    </select>
    <label class="fb-label mb-0">Ordenar</label>
    <select name="orden" class="form-control" style="width:auto;" onchange="this.form.submit()">
        @foreach(\App\Http\Controllers\CategoriasController::ORDENES as $clave => $texto)
            <option value="{{ $clave === 'nombre' ? '' : $clave }}" {{ (request('orden') ?: 'nombre') === $clave ? 'selected' : '' }}>{{ $texto }}</option>
        @endforeach
    </select>
    <button type="submit" class="btn btn-light"><i class="fas fa-filter mr-1"></i>Filtrar</button>
    @if($hayFiltros)
        <a href="{{ route('categorias.index') }}" class="btn btn-light text-muted"><i class="fas fa-times mr-1"></i>Limpiar</a>
    @endif
    @include('partials.vista-cambio', ['clave' => 'categorias'])
</form>

@if($categorias->count() > 0)
<div class="cat-grid vista-tarjetas">
    @foreach($categorias as $c)
        <div class="cat-card clic-tarjeta {{ $c->estado !== 'activo' ? 'inactiva' : '' }}" style="--cat-color: {{ $c->color_final }}" data-href="{{ route('categorias.show', $c) }}" role="link" tabindex="0" aria-label="Ver categoría {{ $c->nombre }}">
            <div class="cat-head">
                <div class="cat-icon"><i class="fas {{ $c->icono_final }}"></i></div>
                <div>
                    <p class="cat-name"><a href="{{ route('categorias.show', $c) }}">{{ $c->nombre }}</a></p>
                    <p class="cat-desc">{{ $c->descripcion ?? 'Sin descripción' }}</p>
                </div>
            </div>

            <div class="cat-chips">
                @if($c->productos_count === 0)
                    <span class="cat-chip vacia">Sin productos</span>
                @else
                    <span class="cat-chip">{{ $c->productos_activos_count }} activo{{ $c->productos_activos_count === 1 ? '' : 's' }}@if($c->productos_count > $c->productos_activos_count) · {{ $c->productos_count - $c->productos_activos_count }} inactivo(s)@endif</span>
                    @if($c->productos_stock_bajo_count > 0)
                        <a href="{{ route('categorias.show', $c) }}#productos" class="cat-chip bajo"><i class="fas fa-exclamation-triangle mr-1"></i>{{ $c->productos_stock_bajo_count }} con stock bajo</a>
                    @elseif($c->productos_activos_count > 0)
                        <span class="cat-chip ok"><i class="fas fa-check mr-1"></i>Stock OK</span>
                    @endif
                @endif
            </div>

            <div class="cat-meta">
                <span class="cat-count"><strong>{{ $c->productos_count }}</strong> producto{{ $c->productos_count === 1 ? '' : 's' }}</span>

                @include('categorias.partials._acciones', ['c' => $c, 'solo' => 'estado'])
            </div>

            <div class="cat-meta" style="border-top:none;padding-top:.6rem;">
                <a href="{{ route('categorias.show', $c) }}" class="btn btn-sm btn-light"><i class="fas fa-eye mr-1"></i>Ver productos</a>
                @include('categorias.partials._acciones', ['c' => $c, 'solo' => 'botones-tarjeta'])
            </div>
        </div>
    @endforeach
</div>

<div class="table-card vista-tabla">
    <div class="table-responsive">
        <table class="table table-modern table-hover mb-0">
            <thead>
                <tr>
                    <th>Categoría</th><th>Descripción</th><th class="vt-num">Productos</th><th class="vt-num">Activos</th>
                    <th>Stock</th><th>Estado</th><th class="text-right">Acciones</th>
                </tr>
            </thead>
            <tbody>
            @foreach($categorias as $c)
                <tr class="{{ $c->estado !== 'activo' ? 'is-inactive' : '' }}" data-href="{{ route('categorias.show', $c) }}" tabindex="0" aria-label="Ver categoría {{ $c->nombre }}">
                    <td>
                        <div class="vt-ficha">
                            <span class="vt-ic" style="--vt-color: {{ $c->color_final }}"><i class="fas {{ $c->icono_final }}"></i></span>
                            <div class="vt-nombre"><a href="{{ route('categorias.show', $c) }}">{{ $c->nombre }}</a></div>
                        </div>
                    </td>
                    <td class="text-muted">{{ \Illuminate\Support\Str::limit($c->descripcion ?? 'Sin descripción', 70) }}</td>
                    <td class="vt-num"><b>{{ $c->productos_count }}</b></td>
                    <td class="vt-num">{{ $c->productos_activos_count }}</td>
                    <td>
                        @if($c->productos_count === 0)
                            <span class="cat-chip vacia">Sin productos</span>
                        @elseif($c->productos_stock_bajo_count > 0)
                            <span class="cat-chip bajo"><i class="fas fa-exclamation-triangle mr-1"></i>{{ $c->productos_stock_bajo_count }} con stock bajo</span>
                        @elseif($c->productos_activos_count > 0)
                            <span class="cat-chip ok"><i class="fas fa-check mr-1"></i>Stock OK</span>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td class="vt-estado">@include('categorias.partials._acciones', ['c' => $c, 'solo' => 'estado'])</td>
                    <td class="vt-acciones">@include('categorias.partials._acciones', ['c' => $c, 'solo' => 'botones'])</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@include('partials.paginacion', ['p' => $categorias, 'defecto' => 12, 'nombre' => 'categorías'])
@else
<div class="empty-state">
    <i class="fas fa-tags"></i>
    @if($hayFiltros)
        <p class="mb-3">Ninguna categoría coincide con ese filtro</p>
    @else
        <p class="mb-3">Todavía no tienes categorías registradas</p>
        <a href="{{ route('categorias.create') }}" class="btn btn-primary"><i class="fas fa-plus mr-1"></i>Crear la primera</a>
    @endif
</div>
@endif

@endsection
