{{--
    Barra de pestañas del módulo "Productos" (unifica Categorías, Productos,
    Producción y Recetas en una sola sección, sin depender del menú lateral).
    Cada pestaña respeta el permiso del usuario sobre 'catalogo' / 'produccion'.
--}}
@php
    $tabsProductos = [];
    if (auth()->user()->hasPermiso('catalogo.productos')) {
        $tabsProductos[] = ['ruta' => 'productos.index',  'activo' => request()->routeIs('productos.*'),   'icono' => 'fa-bread-slice', 'label' => 'Productos'];
    }
    if (auth()->user()->hasPermiso('produccion.produccion')) {
        $tabsProductos[] = ['ruta' => 'produccion.index',   'activo' => request()->routeIs('produccion.index','produccion.create','produccion.store','produccion.show','produccion.ingredientes'), 'icono' => 'fa-industry', 'label' => 'Producción'];
    }
    if (auth()->user()->hasPermiso('produccion.recetas')) {
        $tabsProductos[] = ['ruta' => 'produccion.recetas', 'activo' => request()->routeIs('produccion.recetas','produccion.guardar-receta'), 'icono' => 'fa-book', 'label' => 'Recetas'];
    }
@endphp

@if(count($tabsProductos) > 1)
<ul class="nav nav-pills tabs-productos mb-3">
    @foreach($tabsProductos as $tab)
    <li class="nav-item">
        <a href="{{ route($tab['ruta']) }}" class="nav-link {{ $tab['activo'] ? 'active' : '' }}">
            <i class="fas {{ $tab['icono'] }} mr-1"></i>{{ $tab['label'] }}
        </a>
    </li>
    @endforeach
</ul>
@endif

@once
@push('styles')
<style>
    .tabs-productos { border-bottom: 2px solid var(--m-border); padding-bottom: 0; gap: .3rem; }
    .tabs-productos .nav-link {
        border-radius: 8px 8px 0 0; color: var(--m-muted); font-weight: 600; padding: .55rem 1rem;
        border: 2px solid transparent; border-bottom: none;
    }
    .tabs-productos .nav-link:hover { background: var(--m-surface-2); color: var(--m-brand-text); }
    .tabs-productos .nav-link.active { color: var(--m-brand-text); background: var(--m-surface); border-color: var(--m-border); border-bottom-color: #fff; margin-bottom: -2px; }
    body.dark-mode .tabs-productos { border-bottom-color: var(--m-border); }
    body.dark-mode .tabs-productos .nav-link { color: var(--m-muted); }
    /* Celular: las pestañas entran en una sola fila (no se parten en dos líneas) */
    @media (max-width: 575px) {
        .tabs-productos { flex-wrap: nowrap; }
        .tabs-productos .nav-item { flex: 1 1 0; min-width: 0; }
        .tabs-productos .nav-link { padding: .5rem .35rem; text-align: center; font-size: .85rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .tabs-productos .nav-link i { display: none; }
    }
    body.dark-mode .tabs-productos .nav-link.active { background: var(--m-surface); border-color: var(--m-border); border-bottom-color: var(--m-surface); color: var(--m-brand-text); }
</style>
@endpush
@endonce
