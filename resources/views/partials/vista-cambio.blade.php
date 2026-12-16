{{--
    Interruptor "Tarjetas / Tabla" de los listados (va dentro de la .filter-bar).
    Uso: @include('partials.vista-cambio', ['clave' => 'productos'])

    En la pantalla, envolver cada vista con:
      <div class="vista-tarjetas"> ... </div>   (las tarjetas de siempre)
      <div class="vista-tabla"> ... </div>      (la misma página de resultados, en tabla)

    La vista elegida se recuerda por pantalla en este navegador (localStorage) y se aplica
    antes de pintar la lista, así no se ve "saltar" de tarjetas a tabla al cargar.
    Los filtros, el orden y la paginación son los del servidor: las dos vistas muestran
    exactamente los mismos registros.
--}}
@php $clave = preg_replace('/[^a-z0-9_-]/', '', strtolower($clave ?? 'lista')); @endphp
<div class="vista-cambio" role="group" aria-label="Cambiar vista" data-vista-clave="{{ $clave }}">
    <button type="button" data-vista="tarjetas" aria-pressed="true" title="Ver en tarjetas">
        <i class="fas fa-th-large"></i><span>Tarjetas</span>
    </button>
    <button type="button" data-vista="tabla" aria-pressed="false" title="Ver en tabla">
        <i class="fas fa-table"></i><span>Tabla</span>
    </button>
</div>
<script>
    (function () {
        var clave = 'panaderia_vista_{{ $clave }}', vista = 'tarjetas';
        try { vista = localStorage.getItem(clave) === 'tabla' ? 'tabla' : 'tarjetas'; } catch (e) {}
        document.documentElement.setAttribute('data-vista-lista', vista);
    })();
</script>

@once
@push('styles')
<style>
    .vista-cambio { margin-left: auto; display: inline-flex; flex-shrink: 0; border: 1.5px solid var(--m-border-strong); border-radius: 9px; overflow: hidden; background: var(--m-surface); }
    .vista-cambio button { display: inline-flex; align-items: center; gap: .4rem; border: 0; background: transparent; padding: .42rem .8rem;
        font-size: .82rem; font-weight: 700; color: var(--m-muted); cursor: pointer; transition: background .12s, color .12s; }
    .vista-cambio button + button { border-left: 1.5px solid var(--m-border-strong); }
    .vista-cambio button:hover { color: var(--m-text); background: var(--m-surface-2); }
    .vista-cambio button[aria-pressed="true"] { background: var(--m-brand); color: #fff; }
    .vista-cambio button:focus-visible { outline: 2.5px solid var(--m-brand); outline-offset: -3px; }
    body.dark-mode .vista-cambio { background: var(--m-surface-2); border-color: var(--m-border); }
    body.dark-mode .vista-cambio button + button { border-left-color: var(--m-border); }
    @media (max-width: 600px) {
        .vista-cambio { margin-left: 0; width: 100%; }
        .vista-cambio button { flex: 1; justify-content: center; }
    }

    /* Qué vista se ve (el atributo lo pone el script de arriba antes de pintar la lista) */
    html:not([data-vista-lista="tabla"]) .vista-tabla { display: none; }
    html[data-vista-lista="tabla"] .vista-tarjetas { display: none; }

    /* Tabla de los listados (misma información que la tarjeta, más compacta) */
    .vista-tabla { margin-bottom: 1rem; }
    .vista-tabla .table-modern { min-width: 860px; }
    .vista-tabla .table-modern tbody td { padding: .65rem .9rem; font-size: .86rem; white-space: nowrap; }
    .vista-tabla .table-modern thead th { white-space: nowrap; }
    .vista-tabla .vt-num { text-align: right; white-space: nowrap; }
    .vista-tabla .vt-nombre { font-weight: 800; color: var(--m-text); line-height: 1.2; }
    .vista-tabla .vt-nombre a { color: inherit; }
    .vista-tabla .vt-sub { font-size: .74rem; color: var(--m-muted); font-weight: 600; }
    .vista-tabla .vt-ficha { display: flex; align-items: center; gap: .65rem; min-width: 190px; }
    .vista-tabla .vt-ic { width: 36px; height: 36px; border-radius: 10px; flex-shrink: 0; display: flex; align-items: center; justify-content: center;
        background: color-mix(in srgb, var(--vt-color, var(--m-brand)) 14%, transparent); color: var(--vt-color, var(--m-brand-text)); font-size: .9rem; font-weight: 800; overflow: hidden; }
    .vista-tabla .vt-ic img { width: 100%; height: 100%; object-fit: cover; }
    .vista-tabla .vt-barra { display: flex; align-items: center; gap: .5rem; min-width: 150px; }
    .vista-tabla .vt-barra .vt-pista { flex: 1; height: 7px; border-radius: 20px; background: var(--m-surface-3); overflow: hidden; }
    .vista-tabla .vt-barra .vt-pista span { display: block; height: 100%; border-radius: 20px; background: var(--m-success); }
    .vista-tabla .vt-barra.bajo .vt-pista span, .vista-tabla .vt-barra.agotado .vt-pista span { background: var(--m-danger); }
    .vista-tabla .vt-barra b { white-space: nowrap; }
    .vista-tabla tr.is-inactive td { opacity: .62; }
    .vista-tabla tr.is-inactive td:last-child, .vista-tabla tr.is-inactive td.vt-estado { opacity: 1; }
    .vista-tabla .vt-acciones .btn-icon-group { flex-wrap: nowrap; justify-content: flex-end; }
    .vista-tabla .vt-alerta { color: var(--m-danger-text); font-weight: 700; }
    body.dark-mode .vista-tabla .vt-nombre { color: var(--m-text); }
</style>
@endpush

@push('scripts')
<script>
    (function () {
        function marcar(vista) {
            document.documentElement.setAttribute('data-vista-lista', vista);
            document.querySelectorAll('.vista-cambio button[data-vista]').forEach(function (b) {
                b.setAttribute('aria-pressed', b.dataset.vista === vista ? 'true' : 'false');
            });
        }
        marcar(document.documentElement.getAttribute('data-vista-lista') === 'tabla' ? 'tabla' : 'tarjetas');
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('.vista-cambio button[data-vista]');
            if (!btn) return;
            var grupo = btn.closest('.vista-cambio');
            var vista = btn.dataset.vista === 'tabla' ? 'tabla' : 'tarjetas';
            try { localStorage.setItem('panaderia_vista_' + grupo.dataset.vistaClave, vista); } catch (err) {}
            marcar(vista);
        });
    })();
</script>
@endpush
@endonce
