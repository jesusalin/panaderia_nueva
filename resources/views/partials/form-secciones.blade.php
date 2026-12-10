{{-- Estilos de los formularios por secciones (Producto, Insumo): tarjetas, dinero, ganancia, interruptor --}}
@once
@push('styles')
<style>
    .pfm-hero { display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; padding: 1.2rem 1.4rem; border-radius: 14px; color: #fff; margin-bottom: 1.2rem;
        background: linear-gradient(135deg, var(--m-ink-deep) 0%, var(--m-ink-mid) 55%, var(--cat, var(--m-brand)) 150%); }
    .pfm-hero .ph-foto { width: 64px; height: 64px; border-radius: 14px; background: rgba(255,255,255,.13); border: 2px solid rgba(255,255,255,.25);
        display: flex; align-items: center; justify-content: center; font-size: 1.6rem; overflow: hidden; flex-shrink: 0; }
    .pfm-hero .ph-foto img { width: 100%; height: 100%; object-fit: cover; }
    .pfm-hero small { opacity: .75; font-weight: 700; font-size: .72rem; }
    .pfm-hero h3 { margin: 0; font-weight: 800; font-size: 1.4rem; }
    .pfm-hero .ph-datos { margin-left: auto; display: flex; gap: 1.4rem; flex-wrap: wrap; }
    .pfm-hero .ph-datos div { text-align: right; }
    .pfm-hero .ph-datos b { display: block; font-size: 1.25rem; }
    .pfm-hero .ph-datos span { font-size: .72rem; opacity: .75; }

    .pfm-grid { display: grid; grid-template-columns: minmax(0, 1.7fr) minmax(0, 1fr); gap: 1.2rem; align-items: start; }
    @media (max-width: 991px) { .pfm-grid { grid-template-columns: 1fr; } }
    .pfm-card { background: var(--m-surface); border-radius: 14px; box-shadow: 0 2px 12px rgba(0,0,0,.05); margin-bottom: 1.1rem; }
    body.dark-mode .pfm-card { background: var(--m-surface); }
    .pfm-card-head { display: flex; align-items: center; gap: .6rem; padding: .9rem 1.3rem; border-bottom: 1px solid var(--m-surface-3); }
    .pfm-card-head .hi { width: 30px; height: 30px; border-radius: 9px; background: color-mix(in srgb, var(--m-brand) 10%, transparent); color: var(--m-brand-text); display: flex; align-items: center; justify-content: center; font-size: .85rem; }
    .pfm-card-head h5 { margin: 0; font-weight: 800; font-size: .98rem; color: var(--m-text); }
    .pfm-card-head small { margin-left: auto; color: var(--m-muted); }
    body.dark-mode .pfm-card-head { border-bottom-color: var(--m-surface-3); }
    body.dark-mode .pfm-card-head h5 { color: var(--m-text); }
    .pfm-card-body { padding: 1.1rem 1.3rem; }
    .pfm-card-body label { font-size: .84rem; font-weight: 700; color: var(--m-text-2); }
    body.dark-mode .pfm-card-body label { color: var(--m-text-2); }
    .pfm-card-body .form-control { border-radius: 10px; border: 1.5px solid var(--m-border); }
    .pfm-card-body .form-control:focus { border-color: var(--m-brand); box-shadow: 0 0 0 3px color-mix(in srgb, var(--m-brand) 12%, transparent); }
    body.dark-mode .pfm-card-body .form-control { background: var(--m-surface-2); border-color: var(--m-border); color: var(--m-text); }

    .pfm-foto { display: grid; grid-template-columns: 170px 1fr; gap: 1rem; align-items: center; }
    @media (max-width: 576px) { .pfm-foto { grid-template-columns: 1fr; } }
    .pfm-foto-vista { width: 170px; height: 130px; border-radius: 12px; overflow: hidden; display: flex; align-items: center; justify-content: center;
        background: linear-gradient(135deg, var(--m-ink-deep), var(--cat, var(--m-brand))); color: #fff; font-size: 2.4rem; }
    .pfm-foto-vista img { width: 100%; height: 100%; object-fit: cover; }
    .pfm-drop { position: relative; border: 2px dashed var(--m-border-strong); border-radius: 12px; padding: 1rem; text-align: center; cursor: pointer; transition: .15s; color: var(--m-muted); font-size: .82rem; }
    .pfm-drop:hover, .pfm-drop.sobre { border-color: var(--m-brand); background: var(--m-brand-soft); }
    .pfm-drop input { position: absolute; inset: 0; opacity: 0; cursor: pointer; }
    .pfm-drop i { font-size: 1.4rem; color: var(--m-brand-text); display: block; margin-bottom: .3rem; }
    body.dark-mode .pfm-drop { border-color: var(--m-border); }
    .pfm-enlace { margin: .1rem 0 .6rem; }
    .pfm-enlace-o { display: flex; align-items: center; gap: .5rem; font-size: .74rem; color: var(--m-muted); margin-bottom: .35rem; }
    .pfm-enlace-o::before, .pfm-enlace-o::after { content: ""; flex: 1; height: 1px; background: var(--m-border); }
    .pfm-enlace small { font-size: .72rem; line-height: 1.35; }

    .pfm-precios { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
    @media (max-width: 576px) { .pfm-precios { grid-template-columns: 1fr; } }
    .pfm-money { position: relative; }
    .pfm-money span { position: absolute; left: .9rem; top: 50%; transform: translateY(-50%); font-weight: 700; color: var(--m-muted); }
    .pfm-money input { padding-left: 2.3rem; font-size: 1.15rem; font-weight: 800; height: 46px; }
    .pfm-receta-link { font-size: .78rem; margin-top: .35rem; }
    .pfm-ganancia { margin-top: 1rem; padding: .85rem 1rem; border-radius: 12px; background: var(--m-success-soft); }
    .pfm-ganancia .g-top { display: flex; justify-content: space-between; align-items: baseline; flex-wrap: wrap; gap: .3rem; }
    .pfm-ganancia .g-top span { font-size: .78rem; font-weight: 800; color: var(--m-success-text); }
    .pfm-ganancia .g-top b { font-size: 1.35rem; color: var(--m-success-text); }
    .pfm-ganancia .g-barra { height: 8px; border-radius: 6px; background: rgba(0,0,0,.07); overflow: hidden; margin-top: .45rem; }
    .pfm-ganancia .g-barra span { display: block; height: 100%; border-radius: 6px; background: var(--m-success); transition: width .2s; }
    .pfm-ganancia.baja { background: var(--m-warning-soft); } .pfm-ganancia.baja .g-top span, .pfm-ganancia.baja .g-top b { color: var(--m-warning-text); } .pfm-ganancia.baja .g-barra span { background: var(--m-maiz); }
    .pfm-ganancia.perdida { background: var(--m-danger-soft); } .pfm-ganancia.perdida .g-top span, .pfm-ganancia.perdida .g-top b { color: var(--m-danger-text); } .pfm-ganancia.perdida .g-barra span { background: var(--m-danger); }
    .pfm-ganancia.vacia { background: var(--m-surface-2); } .pfm-ganancia.vacia .g-top span, .pfm-ganancia.vacia .g-top b { color: var(--m-muted); }
    body.dark-mode .pfm-ganancia.vacia { background: var(--m-surface-2); }

    .pfm-stock { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
    @media (max-width: 576px) { .pfm-stock { grid-template-columns: 1fr; } }
    .pfm-stock-actual { display: flex; align-items: center; justify-content: space-between; gap: .6rem; background: var(--m-surface-2); border-radius: 10px; padding: .55rem .8rem; }
    .pfm-stock-actual b { font-size: 1.35rem; color: var(--m-text); }
    body.dark-mode .pfm-stock-actual { background: var(--m-surface-2); }
    body.dark-mode .pfm-stock-actual b { color: var(--m-text); }

    .pfm-switch { display: flex; align-items: center; justify-content: space-between; gap: 1rem; }
    .pfm-switch .sw-txt b { display: block; color: var(--m-text); }
    .pfm-switch .sw-txt span { font-size: .8rem; color: var(--m-muted); }
    body.dark-mode .pfm-switch .sw-txt b { color: var(--m-text); }
    .pfm-toggle { position: relative; width: 52px; height: 28px; flex-shrink: 0; margin: 0; }
    .pfm-toggle input { opacity: 0; width: 0; height: 0; }
    .pfm-toggle span { position: absolute; inset: 0; border-radius: 20px; background: var(--m-border-strong); cursor: pointer; transition: .15s; }
    .pfm-toggle span::after { content: ''; position: absolute; top: 3px; left: 3px; width: 22px; height: 22px; border-radius: 50%; background: #fff; transition: .15s; box-shadow: 0 1px 3px rgba(0,0,0,.2); }
    .pfm-toggle input:checked + span { background: var(--m-success); }
    .pfm-toggle input:checked + span::after { left: 27px; }
    .pfm-toggle input:focus-visible + span { box-shadow: 0 0 0 3px rgba(46,204,113,.3); }

    .pfm-lado { position: sticky; top: 1rem; }
    .pfm-lado .preview-label { font-size: .76rem; font-weight: 800; color: var(--m-muted); margin-bottom: .7rem; display: block; text-align: center; }
    .pfm-lado .item-card { margin-bottom: 1rem; }
    .pfm-check { list-style: none; margin: 0; padding: 0; font-size: .84rem; }
    .pfm-check li { display: flex; gap: .55rem; align-items: flex-start; padding: .4rem 0; color: var(--m-muted); }
    .pfm-check li i { margin-top: .2rem; width: 14px; }
    .pfm-check li.ok i { color: var(--m-success); } .pfm-check li.no i { color: var(--m-maiz); }
    .pfm-guardar { width: 100%; padding: .7rem; font-weight: 800; }
</style>
@endpush
@endonce
