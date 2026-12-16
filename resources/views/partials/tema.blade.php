{{--
    Tema visual de Muruwasi: azul añil para trabajar y dorado (el de las espigas del logo) como acento,
    sobre un fondo color piedra. Los bloques azules llevan el "papel de panadería": panes dibujados
    a línea que se repiten, con espigas doradas y una luz de horno. Letra Archivo: títulos anchos.
    Va DESPUÉS de los estilos del layout y de cada pantalla, así que manda sobre ellos.

    Todo sale de variables (tokens): para cambiar un color se cambia aquí y se aplica en todo
    el sistema, en modo claro y en modo oscuro (body.dark-mode).
--}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,400..800&display=swap">
<style>
        :root {
        /* Piedra y papel */
        --m-bg: #e6e9e3;            /* fondo: piedra (gris verdoso, no crema) */
        --m-surface: #fcfcfa;       /* papel: tarjetas, tablas */
        --m-surface-2: #f3f5f0;     /* cabeceras de tabla, zonas secundarias */
        --m-surface-3: #e9ece5;     /* hover, chips */
        --m-border: #d9ddd4;
        --m-border-strong: #c3c8bd;
        /* Tinta añil */
        --m-text: #1c2140;
        --m-text-2: #3d4366;
        --m-muted: #5f6582;
        --m-muted-2: #767c97;
        --m-ink-deep: #1b2350;      /* menú lateral y bloques destacados */
        --m-ink-mid: #283372;
        --m-ink-luz: #24307a;      /* el azul de los bloques, un poco más claro a la derecha */
        /* Color de trabajo: añil */
        --m-brand: #2e3f99;
        --m-brand-hover: #24327d;
        --m-brand-deep: #1d2866;
        --m-brand-light: #4a5dc4;
        --m-brand-soft: #e4e8f6;
        --m-brand-text: #2b3b91;
        /* Acentos de marca */
        --m-cochinilla: #a4134d;
        --m-maiz: #e0a526;
        --m-muna: #2f7350;
        --m-crudo: #f3efe6;
        /* Estados */
        --m-success: #2f7350;  --m-success-soft: #e2efe6; --m-success-text: #245d40;
        --m-danger: #b42318;   --m-danger-soft: #fae8e6;  --m-danger-text: #9f1f15;
        --m-warning: #a36a00;  --m-warning-soft: #faf0d8; --m-warning-text: #7f5300;
        --m-info: #17707b;     --m-info-soft: #e0f0f1;    --m-info-text: #145f69;
        --m-shadow: 0 1px 0 rgba(28, 33, 64, .05);
        --m-shadow-hover: 0 6px 18px rgba(28, 33, 64, .12);
        --m-radius: 10px;
        --m-radius-ctl: 7px;
        --m-focus: 0 0 0 3px rgba(46, 63, 153, .22);
@include('partials.panaderia')
    }
:root body.dark-mode{
        --m-bg: #11142a;
        --m-surface: #181c37;
        --m-surface-2: #1e2343;
        --m-surface-3: #262c51;
        --m-border: #2d345d;
        --m-border-strong: #3c4475;
        --m-text: #eceef8;
        --m-text-2: #c7cbe4;
        --m-muted: #a0a6c8;
        --m-muted-2: #868cb0;
        --m-ink-deep: #0d1024;
        --m-ink-mid: #1a2050;
        --m-ink-luz: #182058;
        --m-brand: #4e62d0;
        --m-brand-hover: #6274dc;
        --m-brand-deep: #2e3f99;
        --m-brand-light: #7d8ff0;
        --m-brand-soft: rgba(125, 143, 240, .16);
        --m-brand-text: #a9b6ff;
        --m-success: #2f8a5e;  --m-success-soft: rgba(76, 190, 130, .15); --m-success-text: #82dcab;
        --m-danger: #d0453a;   --m-danger-soft: rgba(255, 110, 95, .15);  --m-danger-text: #ffa093;
        --m-warning: #b97c0e;  --m-warning-soft: rgba(240, 175, 60, .15); --m-warning-text: #ffcd7a;
        --m-info: #238793;     --m-info-soft: rgba(80, 190, 200, .14);    --m-info-text: #8fdbe3;
        --m-shadow: 0 1px 0 rgba(0, 0, 0, .3);
        --m-shadow-hover: 0 8px 22px rgba(0, 0, 0, .45);
        --m-focus: 0 0 0 3px rgba(125, 143, 240, .3);
        color-scheme: dark;
    }

:root /* ═════════════ Base ═════════════ */
    body, :root .tooltip, :root .popover, :root .modal, :root .dropdown-menu, :root input, :root select, :root textarea, :root button{
        font-family: 'Archivo', system-ui, -apple-system, 'Segoe UI', sans-serif;
    }
:root body{ color: var(--m-text); background: var(--m-bg); -webkit-font-smoothing: antialiased; font-size: .935rem; }
:root .content-wrapper, :root body.dark-mode .content-wrapper{ background: var(--m-bg); }
/* si queda algún espacio entre el contenido y el pie, que tenga el mismo fondo (no el gris de AdminLTE) */
:root body, :root body.dark-mode, :root .wrapper{ background-color: var(--m-bg); }
:root .content-wrapper > .content > .container-fluid{ max-width: 1480px; padding-left: 1.5rem; padding-right: 1.5rem; }
    @media (max-width: 576px) { .content-wrapper > .content > .container-fluid { padding-left: .9rem; padding-right: .9rem; } }
:root h1, :root h2, :root h3, :root h4, :root h5, :root h6{ letter-spacing: -.01em; }
:root a{ color: var(--m-brand-text); }
:root a:hover{ color: var(--m-brand-hover); }
:root hr{ border-color: var(--m-border); }
::selection{ background: rgba(224, 165, 38, .35); }
:root .text-muted{ color: var(--m-muted) !important; }
:root .text-body{ color: var(--m-text) !important; }
:root .text-dark{ color: var(--m-text) !important; }
:root .text-secondary{ color: var(--m-text-2) !important; }
:root .text-primary{ color: var(--m-brand-text) !important; }
:root .text-success{ color: var(--m-success-text) !important; }
:root .text-danger{ color: var(--m-danger-text) !important; }
:root .text-warning{ color: var(--m-warning-text) !important; }
:root .text-info{ color: var(--m-info-text) !important; }
:root .bg-white{ background-color: var(--m-surface) !important; }
:root .bg-light{ background-color: var(--m-surface-2) !important; color: var(--m-text); }
:root code{ color: var(--m-brand-text); background: var(--m-surface-3); padding: .1rem .35rem; border-radius: 5px; }

:root /* ═════════════ Menú lateral claro ═════════════ */
    .main-sidebar, :root .main-sidebar::before{ background: var(--m-surface) !important; }
:root .main-sidebar{ border-right: 1px solid var(--m-border); box-shadow: none !important; }
:root .layout-fixed .main-sidebar{ scrollbar-color: var(--m-border-strong) transparent; }
:root .layout-fixed .main-sidebar::-webkit-scrollbar-thumb{ background: var(--m-border-strong); }
:root .brand-link, :root .brand-link:hover{
        background: var(--m-surface) !important; color: var(--m-text) !important; border-bottom: 1px solid var(--m-border) !important;
        justify-content: flex-start !important; padding: .85rem 1.1rem !important; height: 57px;
    }
:root .brand-link > i.fa-bread-slice{
        width: 34px; height: 34px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center;
        background: linear-gradient(135deg, var(--m-brand-light), var(--m-brand-deep)); color: #fff; font-size: .95rem; margin-right: .15rem !important;
        box-shadow: 0 2px 6px rgba(46, 63, 153, .35);
    }
:root .brand-link .brand-text{ font-weight: 800 !important; font-size: 1.12rem; letter-spacing: -.02em; color: var(--m-text); }
:root .brand-link .brand-text::after{ content: 'Panadería'; display: block; font-size: .66rem; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: var(--m-muted); margin-top: -.15rem; }

:root .nav-sidebar{ padding: .25rem .65rem !important; }
:root .nav-sidebar .nav-link, :root .sidebar-dark-primary .nav-sidebar .nav-link{
        color: var(--m-text-2) !important; font-weight: 500; padding: .5rem .7rem !important; border-radius: 9px; font-size: .9rem;
    }
:root .nav-sidebar .nav-link .nav-icon{ color: var(--m-muted); font-size: .95rem; }
:root .nav-sidebar .nav-link p{ font-size: .9rem !important; }
:root .nav-sidebar .nav-link:hover, :root .sidebar-dark-primary .nav-sidebar .nav-link:hover{
        background: var(--m-surface-3) !important; color: var(--m-text) !important;
    }
:root .nav-sidebar .nav-link:hover .nav-icon{ color: var(--m-text-2); }
:root .nav-sidebar .nav-link.active, :root .sidebar-dark-primary .nav-sidebar > .nav-item > .nav-link.active, :root .sidebar-dark-primary .nav-sidebar .nav-link.active{
        background: var(--m-brand-soft) !important; color: var(--m-brand-text) !important; font-weight: 700;
        box-shadow: inset 3px 0 0 var(--m-brand) !important;
    }
:root .nav-sidebar .nav-link.active .nav-icon{ color: var(--m-brand) !important; }
:root .nav-header-toggle, :root .nav-sidebar .nav-header{ color: var(--m-muted) !important; font-size: .68rem !important; letter-spacing: .08em !important; }
:root .nav-header-toggle:hover, :root .nav-section.open .nav-header-toggle{ background: transparent !important; color: var(--m-text) !important; }
:root .nav-sidebar .badge{ font-weight: 700; }
    @media (min-width: 992px) {
:root body.sidebar-collapse #menuLateral .nav-header-toggle{ background: var(--m-border) !important; }
:root body.sidebar-collapse .main-sidebar .brand-link{ justify-content: center !important; padding: .85rem 0 !important; }
:root body.sidebar-collapse .main-sidebar .brand-link > i.fa-bread-slice{ margin: 0 !important; font-size: .95rem; }
:root body.sidebar-collapse #menuLateral .nav-link.active{ box-shadow: none !important; }
        /* Menú contraído (botón ☰): solo íconos centrados, sin textos */
:root body.sidebar-collapse #menuLateral .nav-link{ padding: .62rem 0 !important; justify-content: center; }
:root body.sidebar-collapse #menuLateral .nav-link p{ font-size: 0 !important; }
:root body.sidebar-collapse #menuLateral .nav-link p .badge{ font-size: .58rem !important; }
:root body.sidebar-collapse #menuLateral .nav-link .nav-icon{ font-size: 1.08rem; color: var(--m-text-2); }
:root body.sidebar-collapse #menuLateral .nav-link.active .nav-icon{ color: var(--m-brand) !important; }
:root body.sidebar-collapse #menuLateral .nav-header-toggle{ font-size: 0 !important; padding: 0 !important; height: 1px; margin: .5rem .35rem !important; }
:root body.sidebar-collapse .nav-sidebar{ padding: .25rem 0 !important; }
:root body.sidebar-collapse .main-sidebar .brand-link .brand-text{ display: none !important; }
    }
:root .tooltip.menu-tip .tooltip-inner{ background: var(--m-text); color: var(--m-surface); }
:root .tooltip.menu-tip .arrow::before{ border-right-color: var(--m-text) !important; }
:root /* Ordenar menú (solo admin) sobre fondo claro */
    .menu-orden-btn{ border-color: var(--m-border-strong); color: var(--m-text-2); background: var(--m-surface); }
:root .menu-orden-btn:hover{ background: var(--m-surface-3); color: var(--m-text); }
:root .menu-orden-btn-ok, :root .menu-orden-btn-ok:hover{ background: var(--m-brand); border-color: var(--m-brand); color: #fff; }
:root .menu-orden-ayuda{ color: var(--m-brand-text); }
:root .menu-orden-check{ color: var(--m-text-2); }
:root body.menu-editando .menu-orden-bar{ background: var(--m-surface); box-shadow: 0 6px 10px -8px rgba(0, 0, 0, .25); }
:root body.menu-editando #menuLateral .nav-item > .nav-link, :root body.menu-editando #menuLateral .nav-header-toggle{ outline-color: var(--m-border-strong); }
:root .menu-grip{ color: var(--m-muted); }
:root .menu-arrastrando-clon > .nav-link, :root .menu-arrastrando-clon > .nav-header-toggle{ background: var(--m-surface) !important; color: var(--m-text) !important; }

:root /* ═════════════ Barra superior ═════════════ */
    .main-header.navbar, :root body.dark-mode .navbar-white{
        background: var(--m-surface) !important; border-bottom: 1px solid var(--m-border) !important; min-height: 57px; box-shadow: none;
    }
:root .main-header .nav-link, :root body.dark-mode .navbar-light .nav-link{ color: var(--m-text-2) !important; }
:root .main-header .nav-link:hover{ color: var(--m-text) !important; }
:root .nav-usuario{ border-radius: 10px; padding-left: .5rem !important; padding-right: .6rem !important; }
:root .nav-usuario:hover{ background: var(--m-surface-3); }
:root .nav-usuario-txt .nu-nombre{ color: var(--m-text); font-weight: 600; }
:root .nav-usuario-txt .nu-apodo{ color: var(--m-muted); }
:root .m-migas{ display: flex; align-items: center; gap: .35rem; margin: 0; padding: 0 .4rem; list-style: none; font-size: .86rem; min-width: 0; }
:root .m-migas li{ color: var(--m-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
:root .m-migas li + li::before{ content: '/'; margin-right: .35rem; color: var(--m-border-strong); }
:root .m-migas li.active{ color: var(--m-text); font-weight: 600; }
:root .m-migas a{ color: var(--m-muted) !important; }
:root .m-migas a:hover{ color: var(--m-text) !important; }
    @media (max-width: 767px) { .m-migas li:not(.active) { display: none; } .m-migas li + li::before { display: none; } }

:root /* ═════════════ Superficies: tarjetas, :root filas, :root tablas ═════════════ */
    .card, :root .list-row, :root .table-card, :root .filter-bar, :root .item-card, :root .rp-stat, :root .stat-card, :root .kpi-card, :root .cat-card, :root .rp-filter, :root .rp-caja, :root .inv-box, :root .cd-hist, :root .cd-cerrar, :root .cd-dia > *, :root .kd-motivo, :root .info-box, :root .small-box{
        background: var(--m-surface) !important; border: 1px solid var(--m-border) !important;
        box-shadow: var(--m-shadow) !important; color: var(--m-text);
    }
:root .card{ border-radius: var(--m-radius); }
:root .card-header{ background: var(--m-surface) !important; border-bottom: 1px solid var(--m-border) !important; color: var(--m-text) !important; }
:root .card-footer{ background: var(--m-surface-2) !important; border-top: 1px solid var(--m-border) !important; }
:root .card-body{ color: inherit; }
:root .list-row:hover, :root .item-card:hover, :root .clic-tarjeta:hover{ box-shadow: var(--m-shadow-hover) !important; }
:root .item-card:hover{ border-color: var(--m-border-strong) !important; }
:root .cd-cerrar{ border-left: 4px solid var(--m-success) !important; }
:root .rp-stat.acc-info{ border-left: 4px solid var(--m-info) !important; }
:root .rp-stat.acc-warn{ border-left: 4px solid var(--m-warning) !important; }
:root .rp-stat.acc-danger{ border-left: 4px solid var(--m-danger) !important; }
:root .rp-stat.acc-success{ border-left: 4px solid var(--m-success) !important; }
:root .rp-stat .rp-label, :root .lr-meta .lm-label, :root .filter-bar label.fb-label, :root .stat-card .label{ color: var(--m-muted) !important; }
:root .rp-stat .rp-value, :root .lr-title, :root .lr-amount, :root .lr-meta .lm-value, :root .row-title, :root .item-card-title, :root .page-toolbar h2, :root .stat-card .value, :root .cat-name, :root .kpi-card .kpi-title, :root .section-heading, :root .dash-greeting h2, :root .cat-toolbar h2{ color: var(--m-text) !important; }
:root .lr-subtitle, :root .row-subtitle, :root .page-toolbar p, :root .rp-stat .rp-sub, :root .cat-desc, :root .dash-greeting p, :root .cat-toolbar p, :root .empty-state, :root .item-card-stockrow, :root .pg-summary, :root .section-heading small{ color: var(--m-muted) !important; }
:root .page-toolbar h2{ font-size: 1.45rem; font-weight: 800; letter-spacing: -.02em; }
:root .item-card-footer{ border-top: 1px solid var(--m-border) !important; }
:root .item-card-cat{ color: var(--m-brand-text) !important; }
:root .item-card-price{ color: var(--m-success-text) !important; }
:root .stock-gauge .sg-track{ background: var(--m-surface-3) !important; }
:root .stock-gauge .sg-labels{ color: var(--m-muted) !important; }
:root .stock-gauge .sg-labels strong{ color: var(--m-text) !important; }

:root /* Tablas */
    .table{ color: var(--m-text); }
:root .table td, :root .table th{ border-color: var(--m-border) !important; }
:root .table thead th, :root .table-modern thead th, :root .rp-tabla thead th, :root .inv-tabla thead th{
        background: var(--m-surface-2) !important; color: var(--m-muted) !important; border-bottom: 1px solid var(--m-border) !important;
        font-size: .72rem; font-weight: 700; letter-spacing: .04em;
    }
:root .table-modern tbody tr:hover, :root .table-hover tbody tr:hover{ background: var(--m-surface-2) !important; color: inherit; }
:root .table-striped tbody tr:nth-of-type(odd){ background: var(--m-surface-2); }
:root .clic-fila:hover{ background-color: var(--m-surface-2) !important; }

:root /* ═════════════ Botones ═════════════ */
    .btn{ border-radius: 9px; font-weight: 600; letter-spacing: -.005em; transition: background-color .12s, border-color .12s, box-shadow .12s, color .12s; }
:root .btn:focus, :root .btn.focus{ box-shadow: var(--m-focus) !important; }
:root .btn-primary, :root .btn-primary:not(:disabled):not(.disabled):active{ background: var(--m-brand); border-color: var(--m-brand); color: #fff; }
:root .btn-primary:hover, :root .btn-primary:focus{ background: var(--m-brand-hover); border-color: var(--m-brand-hover); color: #fff; }
:root .btn-success, :root .btn-success:not(:disabled):not(.disabled):active{ background: var(--m-success); border-color: var(--m-success); color: #fff; }
:root .btn-success:hover, :root .btn-success:focus{ background: #156a3e; border-color: #156a3e; color: #fff; }
:root body.dark-mode .btn-success:hover{ background: #38b376; border-color: #38b376; }
:root .btn-danger{ background: var(--m-danger); border-color: var(--m-danger); color: #fff; }
:root .btn-danger:hover{ filter: brightness(.94); color: #fff; }
:root .btn-warning{ background: #f2a51a; border-color: #f2a51a; color: #2b1d00; }
:root .btn-warning:hover{ background: #e0950c; border-color: #e0950c; color: #2b1d00; }
:root .btn-info{ background: var(--m-info); border-color: var(--m-info); color: #fff; }
:root .btn-info:hover{ filter: brightness(.94); color: #fff; }
:root .btn-secondary{ background: var(--m-surface-3); border-color: var(--m-border-strong); color: var(--m-text-2); }
:root .btn-light, :root .btn-default, :root summary.btn-light{
        background: var(--m-surface) !important; border: 1px solid var(--m-border-strong) !important; color: var(--m-text) !important;
        box-shadow: 0 1px 0 rgba(0, 0, 0, .03);
    }
:root .btn-light:hover, :root .btn-default:hover, :root summary.btn-light:hover{ background: var(--m-surface-3) !important; color: var(--m-text) !important; }
:root .btn-outline-primary{ color: var(--m-brand-text); border-color: var(--m-brand); background: transparent; }
:root .btn-outline-primary:hover, :root .btn-outline-primary:not(:disabled):not(.disabled).active{ background: var(--m-brand); border-color: var(--m-brand); color: #fff; }
:root .btn-outline-secondary{ color: var(--m-text-2); border-color: var(--m-border-strong); }
:root .btn-outline-secondary:hover{ background: var(--m-surface-3); color: var(--m-text); border-color: var(--m-border-strong); }
:root .btn-outline-success{ color: var(--m-success-text); border-color: var(--m-success); }
:root .btn-outline-success:hover{ background: var(--m-success); color: #fff; }
:root .btn-outline-danger{ color: var(--m-danger-text); border-color: var(--m-danger); }
:root .btn-outline-danger:hover{ background: var(--m-danger); color: #fff; }
:root .btn-outline-warning{ color: var(--m-warning-text); border-color: #e0950c; }
:root .btn-outline-warning:hover{ background: #f2a51a; color: #2b1d00; }
:root .btn-outline-info{ color: var(--m-info-text); border-color: var(--m-info); }
:root .btn-outline-info:hover{ background: var(--m-info); color: #fff; }
:root .btn-link{ color: var(--m-brand-text); }
:root .btn-icon.btn-info, :root .btn-icon.btn-warning, :root .btn-icon.btn-danger, :root .btn-icon.btn-success, :root .btn-icon.btn-primary, :root .btn-icon.btn-secondary{ border: none; }
:root .btn-icon{ border-radius: 9px; }
:root .btn-icon.btn-info{ background: var(--m-info-soft); color: var(--m-info-text); }
:root .btn-icon.btn-warning{ background: var(--m-warning-soft); color: var(--m-warning-text); }
:root .btn-icon.btn-danger{ background: var(--m-danger-soft); color: var(--m-danger-text); }
:root .btn-icon.btn-success{ background: var(--m-success-soft); color: var(--m-success-text); }
:root .btn-icon.btn-primary{ background: var(--m-brand-soft); color: var(--m-brand-text); }
:root .btn-icon.btn-secondary{ background: var(--m-surface-3); color: var(--m-muted); }
:root .btn-icon.btn-info:hover{ background: var(--m-info); color: #fff; }
:root .btn-icon.btn-warning:hover{ background: #f2a51a; color: #2b1d00; }
:root .btn-icon.btn-danger:hover{ background: var(--m-danger); color: #fff; }
:root .btn-icon.btn-success:hover{ background: var(--m-success); color: #fff; }
:root .btn-icon.btn-primary:hover{ background: var(--m-brand); color: #fff; }

:root /* ═════════════ Formularios ═════════════ */
    .form-control, :root .custom-select, :root body.dark-mode .form-control{
        background-color: var(--m-surface); border: 1px solid var(--m-border-strong); color: var(--m-text); border-radius: 9px;
    }
:root .form-control:focus, :root .custom-select:focus, :root body.dark-mode .form-control:focus{
        background-color: var(--m-surface); border-color: var(--m-brand); box-shadow: var(--m-focus); color: var(--m-text);
    }
:root .form-control::placeholder, :root body.dark-mode .form-control::placeholder{ color: var(--m-muted); opacity: .85; }
:root .form-control:disabled, :root .form-control[readonly]{ background-color: var(--m-surface-2); }
:root body.dark-mode select.form-control:not([multiple]):not([size]){ background-color: var(--m-surface); }
:root .input-group-text, :root body.dark-mode .input-group-text{ background: var(--m-surface-2); border-color: var(--m-border-strong); color: var(--m-text-2); }
:root .custom-control-input:checked ~ .custom-control-label::before{ background-color: var(--m-brand); border-color: var(--m-brand); }
:root input[type=checkbox], :root input[type=radio]{ accent-color: var(--m-brand); }
:root label{ color: inherit; }

:root /* ═════════════ Etiquetas y estados ═════════════ */
    .badge-soft-success{ background: var(--m-success-soft) !important; color: var(--m-success-text) !important; }
:root .badge-soft-danger{ background: var(--m-danger-soft) !important;  color: var(--m-danger-text) !important; }
:root .badge-soft-warning{ background: var(--m-warning-soft) !important; color: var(--m-warning-text) !important; }
:root .badge-soft-info{ background: var(--m-info-soft) !important;    color: var(--m-info-text) !important; }
:root .badge-soft-primary{ background: var(--m-brand-soft) !important;   color: var(--m-brand-text) !important; }
:root .badge-soft-secondary{ background: var(--m-surface-3) !important; color: var(--m-text-2) !important; }
:root .badge-success{ background: var(--m-success); color: #fff; }
:root .badge-danger{ background: var(--m-danger); color: #fff; }
:root .badge-warning{ background: #f2a51a; color: #2b1d00; }
:root .badge-info{ background: var(--m-info); color: #fff; }
:root .badge-primary{ background: var(--m-brand); color: #fff; }
:root .badge-secondary{ background: var(--m-surface-3); color: var(--m-text-2); }
:root .badge-light, :root body.dark-mode .badge-light{ background: var(--m-surface-3); color: var(--m-text-2); }
:root .ic-badge .badge-soft-danger{ background: var(--m-danger) !important; color: #fff !important; }
:root .ic-badge .badge-soft-secondary{ background: rgba(15, 15, 25, .65) !important; color: #fff !important; }

:root /* ═════════════ Avisos ═════════════ */
    .alert{ border-radius: var(--m-radius); border: 1px solid transparent; }
:root .alert-success, :root body.dark-mode .alert-success{ background: var(--m-success-soft); border-color: rgba(26, 127, 75, .25); color: var(--m-success-text); }
:root .alert-danger, :root body.dark-mode .alert-danger{ background: var(--m-danger-soft);  border-color: rgba(194, 58, 43, .25); color: var(--m-danger-text); }
:root .alert-warning, :root body.dark-mode .alert-warning{ background: var(--m-warning-soft); border-color: rgba(178, 106, 0, .25); color: var(--m-warning-text); }
:root .alert-info, :root body.dark-mode .alert-info{ background: var(--m-info-soft);    border-color: rgba(31, 111, 168, .25); color: var(--m-info-text); }
:root .alert-secondary, :root .alert-light{ background: var(--m-surface-2); border-color: var(--m-border); color: var(--m-text-2); }
:root .alert .alert-link, :root .alert a{ color: inherit; text-decoration: underline; }
:root .alert code{ background: rgba(0, 0, 0, .06); color: inherit; }
:root body.dark-mode .alert code{ background: rgba(255, 255, 255, .1); }
:root .alert .close, :root body.dark-mode .close{ color: inherit; opacity: .6; text-shadow: none; }
:root .alert .close:hover, :root .close:hover{ opacity: 1; }
:root .clave-temporal .ct-clave{ background: var(--m-surface); color: var(--m-text); }

:root /* ═════════════ Modales, :root menús, :root pestañas, :root paginación ═════════════ */
    .modal-content, :root body.dark-mode .modal-content{ background: var(--m-surface); color: var(--m-text); border: 1px solid var(--m-border); border-radius: 16px; }
:root .modal-header, :root .modal-footer, :root body.dark-mode .modal-header, :root body.dark-mode .modal-footer{ border-color: var(--m-border); }
:root #detalleModal .modal-header, :root body.dark-mode #detalleModal .modal-header{ background: var(--m-surface); border-bottom-color: var(--m-border); }
:root #detalleModal .modal-title, :root body.dark-mode #detalleModal .modal-title{ color: var(--m-text); }
:root #detalleModal .modal-body, :root body.dark-mode #detalleModal .modal-body{ background: var(--m-bg); }
:root .modal-backdrop.show{ opacity: .45; }
:root .dropdown-menu, :root body.dark-mode .dropdown-menu{ background: var(--m-surface); border: 1px solid var(--m-border); border-radius: 12px; box-shadow: var(--m-shadow-hover); }
:root .dropdown-item, :root body.dark-mode .dropdown-item{ color: var(--m-text); }
:root .dropdown-item:hover, :root .dropdown-item:focus, :root body.dark-mode .dropdown-item:hover, :root #darkModeItem:hover, :root body.dark-mode #darkModeItem:hover{ background: var(--m-surface-3); color: var(--m-text); }
:root .dropdown-item.text-danger, :root .dropdown-item.text-danger:hover{ color: var(--m-danger-text) !important; }
:root .dropdown-divider, :root body.dark-mode .dropdown-divider{ border-color: var(--m-border); }
:root .nav-tabs, :root body.dark-mode .nav-tabs{ border-color: var(--m-border); }
:root .nav-tabs .nav-link, :root body.dark-mode .nav-tabs .nav-link{ color: var(--m-text-2); }
:root .nav-tabs .nav-link.active, :root body.dark-mode .nav-tabs .nav-link.active{ background: var(--m-surface); border-color: var(--m-border) var(--m-border) var(--m-surface); color: var(--m-text); }
:root .list-group-item, :root body.dark-mode .list-group-item{ background: var(--m-surface); border-color: var(--m-border); color: var(--m-text); }
:root .pg-item .pg-link, :root body.dark-mode .pg-item .pg-link{ background: var(--m-surface); border: 1px solid var(--m-border-strong); color: var(--m-text-2); }
:root .pg-item a.pg-link:hover, :root body.dark-mode .pg-item a.pg-link:hover{ border-color: var(--m-brand); color: var(--m-brand-text); background: var(--m-brand-soft); }
:root .pg-item.active .pg-link, :root body.dark-mode .pg-item.active .pg-link{ background: var(--m-brand); border-color: var(--m-brand); color: #fff; }
:root .pg-item.disabled .pg-link, :root body.dark-mode .pg-item.disabled .pg-link{ background: var(--m-surface-2); color: var(--m-muted); opacity: .7; }
:root .pg-item .pg-dots, :root body.dark-mode .pg-item .pg-link.pg-dots{ background: transparent; border: none; color: var(--m-muted); }
:root .pagination .page-link{ background: var(--m-surface); border-color: var(--m-border); color: var(--m-text-2); }
:root .pagination .page-item.active .page-link{ background: var(--m-brand); border-color: var(--m-brand); color: #fff; }

:root /* Buscadores con sugerencias */
    .sug-lista, :root body.dark-mode .sug-lista{ background: var(--m-surface); color: var(--m-text); border-color: var(--m-border); }
:root .sug-cab, :root .sug-pie, :root body.dark-mode .sug-cab, :root body.dark-mode .sug-pie{ background: var(--m-surface-2); border-color: var(--m-border); color: var(--m-muted); }
:root .sug-item .si-t, :root body.dark-mode .sug-item .si-t{ color: var(--m-text); }
:root .sug-item .si-s{ color: var(--m-muted); }
:root .sug-item:hover, :root .sug-item.activo, :root body.dark-mode .sug-item:hover, :root body.dark-mode .sug-item.activo{ background: var(--m-brand-soft); }
:root .sug-item .si-ic, :root body.dark-mode .sug-item .si-ic{ background: var(--m-surface-3); color: var(--m-brand-text); }

:root /* Pie de página */
    .main-footer, :root body.dark-mode .main-footer{ background: transparent; border-top: 1px solid var(--m-border); color: var(--m-muted); }

:root /* Interruptor de estado y del modo oscuro */
    .estado-switch .track{ background: var(--m-border-strong); }
:root .estado-switch .txt{ color: var(--m-muted) !important; }
:root .estado-switch.activa .track{ background: var(--m-success); }
:root .estado-switch.activa .txt{ color: var(--m-success-text) !important; }
:root .dark-switch input:checked + .dark-switch-slider{ background: var(--m-brand); }

:root /* Barra de paginación "Ver 12 / Todos", :root aviso del stock, :root tablas interactivas */
    .pp-ver{ background: var(--m-surface-3) !important; }
:root .pp-ver span{ color: var(--m-muted) !important; }
:root .pp-ver a{ color: var(--m-text-2) !important; }
:root .pp-ver a.activo{ background: var(--m-brand) !important; color: #fff !important; }
:root .pp-ver a:hover:not(.activo){ background: var(--m-surface) !important; }
:root .tb-barra .tb-buscar input, :root .tb-barra select{ background-color: var(--m-surface); border-color: var(--m-border-strong); color: var(--m-text); }
:root .empty-state i{ color: var(--m-border-strong); opacity: 1; }

    /* ═════════════ Pie de página: mismo color que la barra de arriba ═════════════ */
    :root .main-footer, :root body.dark-mode .main-footer {
        background: var(--m-surface) !important; border-top: 1px solid var(--m-border) !important; color: var(--m-text-2) !important;
        /* en pantallas con barra fija abajo, el pie crece por debajo (mismo color) en vez de dejar un hueco gris */
        padding-bottom: calc(1rem + var(--barra, 0px)) !important;
    }

    /* ═════════════ Ordenar menú (modo edición) ═════════════ */
    :root body.menu-editando #menuLateral .nav-item > .nav-link { padding-left: 1.9rem !important; }
    :root body.menu-editando #menuLateral .nav-header-toggle { padding-left: 1.9rem !important; }
    :root body.menu-editando .menu-grip { left: .65rem; top: 50%; transform: translateY(-50%); }
    :root body.menu-editando .nav-section > .menu-grip { top: 1.05rem; }

    /* ═════════════ Se nota lo que se presiona ═════════════
       Al pasar el mouse: se levanta y marca el borde. Al presionar: baja y se oscurece un poco. */
    :root .btn:not(:disabled):not(.disabled):active, :root .btn-icon:not(:disabled):active { transform: translateY(1px) scale(.97); filter: brightness(.92); }
    :root .btn-light:hover, :root .btn-default:hover { border-color: var(--m-muted-2) !important; box-shadow: 0 2px 6px rgba(28, 33, 64, .1); }
    :root .btn-light:active, :root .btn-default:active { background: var(--m-border) !important; }
    :root .btn-icon:hover { box-shadow: 0 3px 8px rgba(28, 33, 64, .15); }
    :root .list-row:hover, :root .item-card:hover, :root .cat-card:hover, :root .stat-card:hover, :root .clic-tarjeta:hover,
    :root [data-href]:hover:not(tr):not(.clic-fila) {
        border-color: var(--m-border-strong) !important; box-shadow: var(--m-shadow-hover) !important;
    }
    :root .clic-tarjeta:active, :root [data-href]:active:not(tr):not(.clic-fila) { transform: translateY(0) scale(.99) !important; box-shadow: var(--m-shadow) !important; }
    :root .clic-fila:hover, :root tr[data-href]:hover { background-color: var(--m-surface-3) !important; box-shadow: inset 3px 0 0 var(--m-brand) !important; }
    :root .clic-fila:active, :root tr[data-href]:active { background-color: var(--m-border) !important; }
    :root .table-modern tbody tr:hover, :root .table-hover tbody tr:hover, :root .rp-tabla tbody tr:hover { background: var(--m-surface-3) !important; }
    :root a.inv-chip:hover, :root .kd-chip:hover, :root .sk-orden-op:hover, :root .cd-tabs a:hover, :root .perm-chip:hover { filter: brightness(.96); box-shadow: 0 2px 6px rgba(28, 33, 64, .1); }
    :root a.inv-chip:active, :root .kd-chip:active, :root .sk-orden-op:active, :root .cd-tabs a:active { transform: scale(.97); }
    :root .nav-sidebar .nav-link:active { transform: scale(.98); background: var(--m-border) !important; }
    :root .dropdown-item:active { background: var(--m-border) !important; color: var(--m-text) !important; }
    :root .form-control:hover:not(:focus):not(:disabled) { border-color: var(--m-muted-2); }
    /* Al usar el teclado (Tab), un anillo añil muestra dónde estás */
    :root a:focus-visible, :root button:focus-visible, :root [tabindex]:focus-visible, :root summary:focus-visible { outline: 2px solid var(--m-brand); outline-offset: 2px; }
    body.dark-mode .btn-light:active, body.dark-mode .btn-default:active { background: var(--m-surface-3) !important; }

    /* ══════════════════════════════════════════════════════════════════
       IDENTIDAD MURUWASI
       Sobria a propósito:
       Todo lo demás es sobrio: tinta añil sobre papel, filas tipo cuaderno de almacén,
       etiquetas en texto normal (sin MAYÚSCULAS) y números alineados en columnas.
       ══════════════════════════════════════════════════════════════════ */
    :root body { font-size: .925rem; letter-spacing: 0; }
    :root h1, :root h2, :root h3, :root h4, :root .page-toolbar h2, :root .dash-greeting h2, :root .cat-toolbar h2,
    :root .modal-title, :root .inv-hero h3, :root .section-heading {
        font-variation-settings: 'wdth' 112; font-weight: 760; letter-spacing: -.012em;
    }
    :root .page-toolbar h2 { font-size: 1.62rem; line-height: 1.15; }
    :root .page-toolbar p { font-size: .9rem; max-width: 70ch; }
    :root .lr-amount, :root .rp-value, :root td.num, :root .num, :root .lm-value, :root .item-card-price, :root .table td,
    :root .inv-hero b, :root .rp-tabla td, :root .pg-link { font-variant-numeric: tabular-nums; }

    /* Etiquetas: texto normal, sin mayúsculas ni letras separadas */
    :root .rp-label, :root .lr-meta .lm-label, :root .filter-bar label.fb-label, :root .stat-card .label, :root .sug-cab,
    :root .table thead th, :root .table-modern thead th, :root .rp-tabla thead th, :root .inv-tabla thead th,
    :root .nav-header-toggle, :root .nav-sidebar .nav-header, :root .cp-titulo, :root .section-heading small,
    :root .sk-orden-lbl, :root .perm-acciones-lbl, :root .cd-dia small, :root .inv-hero small {
        text-transform: none !important; letter-spacing: 0 !important;
    }
    :root .rp-label, :root .lr-meta .lm-label, :root .filter-bar label.fb-label, :root .sk-orden-lbl { font-size: .78rem !important; font-weight: 600 !important; }
    :root .table thead th, :root .table-modern thead th, :root .rp-tabla thead th, :root .inv-tabla thead th { font-size: .78rem !important; font-weight: 650 !important; }

    /* ── Menú lateral: tinta añil ── */
    :root .main-sidebar, :root .main-sidebar::before { background: var(--m-ink-deep) !important; border-right: 0 !important; }
    :root .layout-fixed .main-sidebar { scrollbar-color: rgba(255,255,255,.18) transparent; }
    :root .layout-fixed .main-sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,.18); }
    :root .brand-link, :root .brand-link:hover {
        background: var(--m-ink-deep) !important; color: #fff !important;
        position: relative; border-bottom: 1px solid rgba(255,255,255,.08) !important;
    }
    /* Logo (fondo negro con letras blancas y espigas doradas): en círculo, con un aro dorado suave
       que recoge el color de las espigas, para que no se vea como un cuadro negro pegado */
    :root .brand-logo { width: 38px; height: 38px; border-radius: 50%; object-fit: cover; flex-shrink: 0; background: #000;
        box-shadow: 0 0 0 1.5px rgba(224, 165, 38, .55); margin-right: .55rem; }
    @media (min-width: 992px) { :root body.sidebar-collapse .main-sidebar .brand-link .brand-logo { margin: 0; } }
    :root .brand-link .brand-text { color: #fff !important; font-variation-settings: 'wdth' 118; font-weight: 800 !important; letter-spacing: 0 !important; }
    :root .brand-link .brand-text::after { text-transform: none !important; letter-spacing: 0 !important; color: #a9b0d8 !important; font-size: .72rem !important; font-weight: 500 !important; font-variation-settings: 'wdth' 100; }
    :root .nav-sidebar .nav-link, :root .sidebar-dark-primary .nav-sidebar .nav-link { color: #cdd1ea !important; }
    :root .nav-sidebar .nav-link .nav-icon { color: #8d95c4 !important; }
    :root .nav-sidebar .nav-link:hover, :root .sidebar-dark-primary .nav-sidebar .nav-link:hover { background: rgba(255,255,255,.07) !important; color: #fff !important; }
    :root .nav-sidebar .nav-link:hover .nav-icon { color: #fff !important; }
    :root .nav-sidebar .nav-link.active, :root .sidebar-dark-primary .nav-sidebar > .nav-item > .nav-link.active, :root .sidebar-dark-primary .nav-sidebar .nav-link.active {
        background: rgba(224, 165, 38, .14) !important; color: #fff !important; box-shadow: inset 3px 0 0 var(--m-maiz) !important;
    }
    :root .nav-sidebar .nav-link.active .nav-icon { color: var(--m-maiz) !important; }
    :root .nav-header-toggle, :root .nav-sidebar .nav-header { color: #8d95c4 !important; font-size: .8rem !important; font-weight: 650 !important; }
    :root .nav-header-toggle:hover, :root .nav-section.open .nav-header-toggle { color: #fff !important; }
    :root .nav-sidebar .nav-link:active { background: rgba(255,255,255,.12) !important; }
    :root .menu-orden-btn { background: transparent; border-color: rgba(255,255,255,.2); color: #cdd1ea; }
    :root .menu-orden-btn:hover { background: rgba(255,255,255,.08); color: #fff; }
    :root .menu-orden-btn-ok, :root .menu-orden-btn-ok:hover { background: var(--m-maiz); border-color: var(--m-maiz); color: #231700; }
    :root .menu-orden-ayuda { color: #f3d48a; }
    :root .menu-orden-check { color: #cdd1ea; }
    :root body.menu-editando .menu-orden-bar { background: var(--m-ink-deep); }
    :root body.menu-editando #menuLateral .nav-item > .nav-link, :root body.menu-editando #menuLateral .nav-header-toggle { outline-color: rgba(255,255,255,.15); }
    :root .menu-grip { color: #8d95c4; }
    @media (min-width: 992px) {
        :root body.sidebar-collapse #menuLateral .nav-header-toggle { background: rgba(255,255,255,.14) !important; }
        :root body.sidebar-collapse #menuLateral .nav-link .nav-icon { color: #cdd1ea !important; }
        :root body.sidebar-collapse #menuLateral .nav-link.active .nav-icon { color: var(--m-maiz) !important; }
        :root body.sidebar-collapse .brand-link { padding-bottom: 1.15rem !important; }
    }

    /* ── Superficies planas: borde fino, casi sin sombra; radios según jerarquía ── */
    :root .card, :root .table-card, :root .filter-bar, :root .item-card, :root .rp-stat, :root .stat-card, :root .kpi-card, :root .cat-card,
    :root .rp-filter, :root .rp-caja, :root .inv-box, :root .cd-hist, :root .cd-cerrar, :root .cd-dia > *, :root .info-box, :root .small-box {
        border-radius: var(--m-radius) !important; box-shadow: var(--m-shadow) !important;
    }
    :root .btn, :root .form-control, :root .custom-select, :root .input-group-text, :root .btn-icon { border-radius: var(--m-radius-ctl) !important; }
    :root .btn { font-weight: 600; }
    :root .btn-warning { background: var(--m-maiz); border-color: var(--m-maiz); color: #231700; }
    :root .btn-warning:hover { background: #cc9418; border-color: #cc9418; color: #231700; }
    :root .badge-warning { background: var(--m-maiz); color: #231700; }

    /* Listas como cuaderno de almacén: una sola hoja con renglones, no tarjetas sueltas */
    :root .list-rows { gap: 0 !important; background: var(--m-surface); border: 1px solid var(--m-border); border-radius: var(--m-radius); overflow: hidden; box-shadow: var(--m-shadow); }
    :root .list-rows > .list-row {
        border: 0 !important; border-bottom: 1px solid var(--m-border) !important; border-radius: 0 !important;
        box-shadow: none !important; margin: 0 !important; background: var(--m-surface) !important;
    }
    :root .list-rows > .list-row:last-child { border-bottom: 0 !important; }
    :root .list-rows > .list-row:hover { background: var(--m-surface-2) !important; box-shadow: inset 3px 0 0 var(--m-brand) !important; transform: none !important; }

    /* Íconos de fila: tinta sobre fondo suave, sin degradados */
    :root .lr-icon, :root .row-icon { background: var(--m-brand-soft) !important; color: var(--m-brand-text) !important; }
    :root .lr-icon.success { background: var(--m-success-soft) !important; color: var(--m-success-text) !important; }
    :root .lr-icon.danger  { background: var(--m-danger-soft) !important;  color: var(--m-danger-text) !important; }
    :root .lr-icon.warning { background: var(--m-warning-soft) !important; color: var(--m-warning-text) !important; }
    :root .lr-icon.info    { background: var(--m-info-soft) !important;    color: var(--m-info-text) !important; }

    /* Bloques destacados (cierre del día, fichas): tinta añil */
    :root .inv-hero { position: relative; overflow: hidden; background: var(--m-ink-deep) !important; }
    :root .inv-hero .cp-estado { background: rgba(255, 255, 255, .16) !important; color: #fff !important; }
    :root .inv-hero .btn-outline-light { color: #fff !important; border-color: rgba(255, 255, 255, .45) !important; background: transparent !important; }
    :root .inv-hero .btn-outline-light:hover { background: rgba(255, 255, 255, .12) !important; }
    :root .btn-cart-add:disabled { color: var(--m-muted) !important; }

    /* Tarjetas de catálogo: cabecera de tinta (sin el degradado azul→naranja) */
    :root .item-card-media { background: color-mix(in srgb, var(--m-brand) 9%, var(--m-surface)) !important; color: color-mix(in srgb, var(--m-brand) 55%, var(--m-surface)) !important; height: 88px; }
    :root .item-card-media img { filter: none; }
    :root .item-card:hover { border-color: var(--m-brand-light) !important; }
    :root .clic-tarjeta:hover .item-card-title, :root .clic-tarjeta:hover .item-card-title a { color: var(--m-brand-text) !important; }
    :root .clic-tarjeta .clic-ver { background: var(--m-surface); color: var(--m-brand-text); }

    /* ══════════════════════════════════════════════════════════════════
       REFINAMIENTO
       Menos ruido de color: el color queda para lo que significa algo (stock bajo, por recibir,
       anulado). Las acciones repetidas en cada tarjeta van neutras y se colorean al pasar el mouse.
       ══════════════════════════════════════════════════════════════════ */

    /* Botones de icono (ajustar, editar, eliminar, historial): neutros, del mismo tono en todas las pantallas */
    :root .btn-icon.btn-info, :root .btn-icon.btn-warning, :root .btn-icon.btn-primary,
    :root .btn-icon.btn-success, :root .btn-icon.btn-secondary, :root .btn-icon.btn-danger {
        background: var(--m-surface-2) !important; color: var(--m-text-2) !important;
        box-shadow: inset 0 0 0 1px var(--m-border) !important;
    }
    :root .btn-icon.btn-danger { color: var(--m-danger-text) !important; }
    :root .btn-icon.btn-info:hover, :root .btn-icon.btn-warning:hover, :root .btn-icon.btn-primary:hover,
    :root .btn-icon.btn-success:hover, :root .btn-icon.btn-secondary:not(.is-locked):hover {
        background: var(--m-brand) !important; color: #fff !important; box-shadow: none !important;
    }
    :root .btn-icon.btn-danger:not(.is-locked):hover { background: var(--m-danger) !important; color: #fff !important; box-shadow: none !important; }
    :root .btn-icon.is-locked { color: var(--m-muted-2) !important; }

    /* Filtros activos: en modo oscuro el estilo oscuro de cada pantalla tapaba el "activo" */
    :root body.dark-mode .inv-chip.activo { background: var(--m-brand) !important; border-color: var(--m-brand) !important; color: #fff !important; }
    :root body.dark-mode .cd-d.activo { border-color: var(--m-brand-light) !important; }
    :root .inv-chip { border-color: var(--m-border) !important; }
    :root .inv-chip.activo { border-color: var(--m-brand) !important; }

    /* Tarjetas de cifras: sin la raya de color a la izquierda (el ícono ya dice qué es) */
    :root .usr-stat, :root .stat-card, :root .rp-stat { border-left: 1px solid var(--m-border) !important; }
    :root .cp-pr { border-left: 3px solid var(--m-maiz) !important; }

    /* Resumen general: el color de cada cifra pasa a un punto junto a su nombre */
    :root .rh-kpi { border-left: 1px solid var(--m-border) !important; }
    :root .rh-kpi small::before { content: ''; display: inline-block; width: 7px; height: 7px; border-radius: 50%; background: var(--c, var(--m-brand)); margin-right: .4rem; vertical-align: 1px; }
    :root .rep-card .rc-icon { background: var(--m-brand-soft) !important; color: var(--m-brand-text) !important; }
    :root .rep-card { border: 1px solid var(--m-border) !important; }
    :root .rep-card:hover { border-color: var(--m-brand-light) !important; }

    /* Tarjetas de catálogo: cabecera más baja, para ver más insumos sin bajar */
    :root .item-card-media { height: 64px !important; font-size: 1.55rem; }
    :root .item-card-media > .fas, :root .item-card-media > .far { font-size: 1.55rem; }
    /* con foto la cabecera crece, para que se vea el producto entero y no solo una franja */
    :root .item-card-media:has(> img) { height: 150px !important; }
    :root .item-card-media > img { object-position: center 58%; }
    /* los letreros de la tarjeta (Stock bajo, Agotado, Inactivo, Control) mantienen su ícono pequeño */
    :root .item-card-media .ic-badge .fas, :root .item-card-media .ic-badge .far,
    :root .item-card-media .badge-soft .fas, :root .item-card-media .badge-soft .far { font-size: .7rem !important; vertical-align: 0; }

    /* Barras de stock y de gráficos: planas, en los colores del tema */
    :root .stock-gauge .sg-track, :root .ai-barra { background: var(--m-surface-3) !important; }
    :root .stock-gauge .sg-fill.ok { background: var(--m-success) !important; }
    :root .stock-gauge .sg-fill.bajo { background: var(--m-danger) !important; }

    /* ══════════════════════════════════════════════════════════════════
       PAPEL DE PANADERÍA
       Los bloques azules llevan panes dibujados a línea (croissant, baguette, muffin, dona, rol de
       canela, pan de molde, rodillo, batidor, espiga), como el papel con que se envuelve el pan.
       Se ven más tenues detrás del texto. Las cabeceras principales suman espigas doradas con una
       luz de horno detrás. En el menú los panes aparecen abajo, donde no hay opciones.
       ══════════════════════════════════════════════════════════════════ */
    :root .main-sidebar, :root .main-sidebar::before {
        background:
            linear-gradient(180deg, var(--m-ink-deep) 0, var(--m-ink-deep) max(46%, calc(100% - 340px)), color-mix(in srgb, var(--m-ink-deep) 50%, transparent) max(66%, calc(100% - 200px)), transparent 100%),
            var(--m-papel-menu) 0 0 / 440px 440px repeat,
            var(--m-ink-deep) !important;
    }
    :root .brand-link, :root .brand-link:hover { background: transparent !important; }

    :root :is(.inv-hero, .pfm-hero, .stat-hero, .pdx-hero, .re-hero, .cs-head, .np-res-head, .cart-drawer-head, .dash-greeting,
              .usuario-form-header, .prod-form-header, .mp-form-header, .cat-form-header) {
        position: relative; isolation: isolate; overflow: hidden;
        /* azul con profundidad: un poco más claro hacia la derecha */
        background: linear-gradient(100deg, var(--m-ink-deep) 0%, var(--m-ink-deep) 45%, var(--m-ink-luz) 100%) !important;
    }
    :root :is(.inv-hero, .pfm-hero, .stat-hero, .pdx-hero, .re-hero, .cs-head, .np-res-head, .cart-drawer-head, .dash-greeting,
              .usuario-form-header, .prod-form-header, .mp-form-header, .cat-form-header)::before {
        content: ''; position: absolute; inset: 0; z-index: 0; pointer-events: none;
        background: var(--m-papel) 0 0 / 440px 440px repeat;
        -webkit-mask-image: linear-gradient(90deg, rgba(0,0,0,.35) 0%, rgba(0,0,0,.5) 35%, #000 70%);
                mask-image: linear-gradient(90deg, rgba(0,0,0,.35) 0%, rgba(0,0,0,.5) 35%, #000 70%);
    }
    /* El papel y las espigas se mueven (animación dentro del dibujo). Chrome no repinta una animación
       que está en una capa con z-index negativo, por eso van en la capa 0 y el contenido encima. */
    :root :is(.inv-hero, .pfm-hero, .stat-hero, .pdx-hero, .re-hero, .cs-head, .np-res-head, .cart-drawer-head, .dash-greeting,
              .usuario-form-header, .prod-form-header, .mp-form-header, .cat-form-header) > :not(.bg-icon) { position: relative; z-index: 1; }

    /* Cabeceras con espigas: el papel se aparta alrededor de ellas */
    :root :is(.dash-greeting, .pfm-hero, .usuario-form-header, .prod-form-header, .mp-form-header, .cat-form-header)::before {
        -webkit-mask-image: linear-gradient(90deg, rgba(0,0,0,.35) 0%, rgba(0,0,0,.55) 30%, #000 52%, #000 62%, rgba(0,0,0,.1) 85%);
                mask-image: linear-gradient(90deg, rgba(0,0,0,.35) 0%, rgba(0,0,0,.55) 30%, #000 52%, #000 62%, rgba(0,0,0,.1) 85%);
    }
    :root :is(.dash-greeting, .pfm-hero, .usuario-form-header, .prod-form-header, .mp-form-header, .cat-form-header)::after {
        content: ''; position: absolute; right: 0; top: 0; bottom: 0; width: 420px; max-width: 60%; z-index: 0; pointer-events: none;
        background:
            var(--m-espigas) right bottom / auto 100% no-repeat,
            radial-gradient(ellipse 55% 85% at 78% 100%, rgba(224,165,38,.28) 0%, rgba(224,165,38,.08) 45%, transparent 75%);
    }

    /* Cabeceras con cifras a la derecha (Nueva compra, Recibir, Ajuste): las espigas se apartan
       al borde y se aclaran, para que las cifras se lean siempre */
    :root :is(.pfm-hero, .dash-greeting):has(.ph-datos, .ih-datos)::after { right: -150px; opacity: .45; }

    /* Las cifras de la derecha van sobre un paño, para que el papel no las tape */
    :root .inv-hero .ih-datos { background: color-mix(in srgb, var(--m-ink-deep) 78%, transparent); border-radius: var(--m-radius); padding: .55rem .95rem;
        box-shadow: 0 0 0 1px rgba(255, 255, 255, .06); }

    /* Saludo del inicio */
    :root .dash-greeting { color: #fff; border-radius: var(--m-radius); padding: 1.5rem 1.6rem; }
    :root .dash-greeting h2 { color: #fff !important; font-size: 2rem; }
    :root .dash-greeting p { color: rgba(255, 255, 255, .78) !important; }
    :root .dash-greeting .dg-hoy { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: 1rem; }
    :root .dash-greeting .dg-hoy a { display: inline-flex; align-items: center; gap: .45rem; padding: .38rem .75rem; border-radius: 999px;
        background: rgba(255, 255, 255, .1); color: #fff; font-size: .84rem; text-decoration: none; box-shadow: inset 0 0 0 1px rgba(255,255,255,.14);
        transition: background .15s; }
    :root .dash-greeting .dg-hoy a:hover { background: rgba(255, 255, 255, .18); }
    :root .dash-greeting .dg-hoy a b { font-weight: 750; }
    :root .dash-greeting .dg-hoy a i { color: var(--m-maiz); }
    :root .dash-greeting .dg-hoy a.aviso { background: rgba(224, 165, 38, .2); box-shadow: inset 0 0 0 1px rgba(224,165,38,.45); }
    /* Celular: las mismas espigas (con su movimiento) que en PC, solo que más chicas.
       Antes se escalaban al alto de la cabecera (más alta en celular) y el ancho máximo
       (60%) las recortaba: solo se veía un pedazo, y además casi transparente. */
    @media (max-width: 767px) {
        :root :is(.dash-greeting, .pfm-hero, .usuario-form-header, .prod-form-header, .mp-form-header, .cat-form-header)::after {
            top: auto; height: 104px; width: 218px; max-width: 70%; opacity: .5;
            background:
                var(--m-espigas) right bottom / auto 100% no-repeat,
                radial-gradient(ellipse 55% 85% at 78% 100%, rgba(224,165,38,.28) 0%, rgba(224,165,38,.08) 45%, transparent 75%);
        }
        /* en los formularios el texto llega hasta la derecha: ahí siguen suaves */
        :root .dash-greeting::after { opacity: .9; }
        :root .dash-greeting h2 { font-size: 1.55rem; }
        :root .dash-greeting .dg-hoy a { font-size: .78rem; padding: .32rem .62rem; }
    }

    /* Pantallas vacías: saco de harina con panes, a color (misma ilustración que el kardex) */
    :root .empty-state { text-align: center; padding: 2rem 1rem 2.5rem; color: var(--m-muted); }
    :root .empty-state::before {
        content: ''; display: block; width: 220px; max-width: 70%; aspect-ratio: 340 / 262; margin: 0 auto 1rem;
        background: var(--m-ilus-vacio) center / contain no-repeat;
    }
    :root body.dark-mode .empty-state::before { background-image: var(--m-ilus-vacio-oscuro); }
    /* Las otras pantallas vacías del sistema usan la misma ilustración (más chica en carrito y compra) */
    :root :is(.cf-vacio, .prod-empty-panel, .cart-empty, .nc-vacio) { text-align: center; }
    :root :is(.cf-vacio, .prod-empty-panel, .cart-empty, .nc-vacio)::before {
        content: ''; display: block; width: 190px; max-width: 70%; aspect-ratio: 340 / 262; margin: 0 auto .8rem;
        background: var(--m-ilus-vacio) center / contain no-repeat;
    }
    :root :is(.cart-empty, .nc-vacio)::before { width: 140px; }
    :root body.dark-mode :is(.cf-vacio, .prod-empty-panel, .cart-empty, .nc-vacio)::before { background-image: var(--m-ilus-vacio-oscuro); }
    :root :is(.cf-vacio, .prod-empty-panel, .cart-empty, .nc-vacio) > i.fas { display: none !important; }
    :root .nc-vacio { display: block !important; }
    /* Buscadores: el campo llena su caja (en barras "form-inline" Bootstrap lo dejaba angosto)
       y la caja tiene un ancho cómodo para que el texto de ayuda no se corte */
    :root .search-box { display: block; flex: 1 1 260px; min-width: 240px; }
    :root .search-box .form-control { width: 100% !important; display: block; }
    :root .search-box input::placeholder { text-overflow: ellipsis; }
    @media (max-width: 767px) {
        :root .search-box { flex: 1 1 100%; width: 100%; min-width: 0 !important; }
        /* menos margen alrededor en celular: más espacio para el contenido */
        :root .content-wrapper > .content > .container-fluid { padding-left: 12px; padding-right: 12px; }
        :root .content-wrapper .filter-bar { padding: 14px !important; }
    }

    /* ══ Celular: nada debe obligar a mover la página hacia los lados ══ */
    @media (max-width: 767px) {
        /* tablas sueltas: se deslizan dentro de su caja en vez de ensanchar la página */
        :root .content-wrapper table:not(.table-responsive > table):not(.table-responsive table) { display: block; max-width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
        /* campos y filtros: nunca más anchos que la pantalla */
        :root .content-wrapper .form-control, :root .content-wrapper select { max-width: 100%; min-width: 0 !important; }
        :root .content-wrapper .filter-bar > *, :root .content-wrapper .filter-bar .form-control { max-width: 100%; }
        :root .content-wrapper .filter-bar > select.form-control { flex: 1 1 0; width: auto !important; }
        :root .content-wrapper .fb-par { max-width: 100%; min-width: 0; display: flex; align-items: center; gap: .4rem; }
        :root .content-wrapper .fb-par select.form-control { flex: 1 1 0; width: auto !important; }
        /* Cada filtro (etiqueta + lista) ocupa toda la fila y las etiquetas tienen el mismo
           ancho: así todas las listas quedan alineadas y del mismo tamaño */
        :root .content-wrapper .filter-bar .fb-par { flex: 1 1 100%; }
        :root .content-wrapper .filter-bar .fb-par > label.fb-label { flex: 0 0 4.6rem; margin: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        :root .content-wrapper .filter-bar .fb-par > .form-control { flex: 1 1 0; width: auto !important; }
        /* cajas de rejilla: pueden encogerse */
        :root .content-wrapper [class*="grid"] > *, :root .content-wrapper .inv-box, :root .content-wrapper .pf-box { min-width: 0; max-width: 100%; }
        /* paginación: pasa a la siguiente línea */
        :root .pg-list, :root .pagination { flex-wrap: wrap; row-gap: .35rem; }
    }

    /* los íconos dentro de botones y enlaces de la pantalla vacía vuelven a su tamaño normal */
    :root .empty-state .btn i, :root .empty-state a i { display: inline-block !important; font-size: inherit !important; margin: 0 .3rem 0 0 !important; opacity: 1 !important; color: inherit !important; }
    :root .empty-state > i.fas, :root .empty-state > i.far, :root .empty-state > .es-icon { display: none !important; }
    :root .empty-state p, :root .empty-state h5 { color: var(--m-text-2); }
    /* "Sin mermas" es una buena noticia: ahí se queda el visto verde en vez de la canasta */
    :root .empty-state:has(> i.fa-check-circle)::before { display: none; }
    :root .empty-state > i.fa-check-circle { display: block !important; font-size: 2.6rem; margin-bottom: .8rem; }

    @media (prefers-reduced-motion: reduce) {
        :root *, :root *::before, :root *::after { transition: none !important; animation: none !important; }
    }
</style>
