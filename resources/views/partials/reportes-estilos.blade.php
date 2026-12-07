{{-- Estilos compartidos de las pantallas de Reportes --}}
@include('partials.compras-estilos')
@once
@push('styles')
<style>
    .rp-tabla { width: 100%; font-size: .85rem; border-collapse: separate; border-spacing: 0; }
    .rp-tabla thead th { position: sticky; top: 0; z-index: 2; background: var(--m-surface-2); font-size: .66rem; color: var(--m-muted); font-weight: 800;
        padding: .6rem .7rem; border-bottom: 1px solid var(--m-border); white-space: nowrap; }
    .rp-tabla td { padding: .55rem .7rem; border-bottom: 1px solid var(--m-surface-2); vertical-align: middle; }
    .rp-tabla td.num, .rp-tabla th.num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .rp-tabla tbody tr:hover td { background: var(--m-surface-2); }
    .rp-tabla tfoot td { font-weight: 800; background: var(--m-surface-2); border-top: 2px solid var(--m-border); padding: .65rem .7rem; }
    .rp-tabla tr.quieto td { color: var(--m-muted); }
    .rp-tabla tr.quieto td b { color: var(--m-muted); }
    body.dark-mode .rp-tabla thead th, body.dark-mode .rp-tabla tfoot td { background: var(--m-surface-2); border-color: var(--m-border); color: var(--m-muted); }
    body.dark-mode .rp-tabla td { border-color: var(--m-surface-3); }
    body.dark-mode .rp-tabla tbody tr:hover td { background: var(--m-surface-2); }
    .rp-caja { background: var(--m-surface); border-radius: 14px; box-shadow: 0 2px 12px rgba(0,0,0,.05); overflow: hidden; }
    body.dark-mode .rp-caja { background: var(--m-surface); }
    .rp-scroll { max-height: 70vh; overflow: auto; }
    .rp-chip { font-size: .68rem; font-weight: 800; border-radius: 10px; padding: .08rem .45rem; white-space: nowrap; }
    .rp-chip.bajo { background: var(--m-danger-soft); color: var(--m-danger-text); }
    .rp-chip.mal { background: var(--m-danger); color: #fff; }
    .rp-chip.ok { background: var(--m-success-soft); color: var(--m-success-text); }
    .rp-chip.gris { background: var(--m-surface-3); color: var(--m-muted); }

    /* Barras horizontales (participación) */
    .rp-barra { height: 8px; background: var(--m-surface-3); border-radius: 6px; overflow: hidden; min-width: 60px; }
    .rp-barra span { display: block; height: 100%; background: linear-gradient(90deg, var(--m-brand-light), var(--m-brand)); border-radius: 6px; }
    body.dark-mode .rp-barra { background: var(--m-surface-3); }

    /* Navegación por días */
    .rp-dias { display: flex; align-items: center; gap: .45rem; flex-wrap: wrap; margin-bottom: 1rem; }
    .rp-dias input[type=date] { width: auto; }

    /* Tarjetas de días del historial */
    .rp-hist { display: grid; grid-template-columns: repeat(auto-fill, minmax(118px, 1fr)); gap: .5rem; }
    .rp-hist a { display: block; background: var(--m-surface); border-radius: 10px; padding: .5rem .65rem; text-decoration: none; color: inherit; border: 1.5px solid var(--m-border); font-size: .78rem; }
    .rp-hist a:hover { border-color: var(--m-border-strong); text-decoration: none; color: inherit; }
    .rp-hist a.activo { border-color: var(--m-brand); }
    .rp-hist a b { display: block; font-size: .82rem; color: var(--m-text); text-transform: capitalize; }
    .rp-hist .ok { color: var(--m-success-text); font-weight: 700; } .rp-hist .no { color: var(--m-danger-text); font-weight: 700; } .rp-hist .nada { color: var(--m-muted-2); }
    body.dark-mode .rp-hist a { background: var(--m-surface); border-color: var(--m-border); }
    body.dark-mode .rp-hist a b { color: var(--m-text); }

    .rp-acciones-exp { display: flex; gap: .4rem; }
    /* que el contenido ancho (gráficos, tablas) no estire la columna en celular */
    .inv-grid2 > * { min-width: 0; }
    @media (max-width: 767px) { .rp-ocultar-movil { display: none; } }
</style>
@endpush
@endonce
