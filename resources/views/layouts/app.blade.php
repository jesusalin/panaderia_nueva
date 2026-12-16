<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    {{-- Si una foto real de ejemplo (Wikimedia Commons) no carga, se muestra su dibujo de respaldo --}}
    <script>
    (function () {
        var respaldo = @json(\App\Support\FotosEjemplo::respaldos());
        document.addEventListener('error', function (e) {
            var img = e.target;
            if (!img || img.tagName !== 'IMG' || img.dataset.respaldo) return;
            var r = respaldo[img.getAttribute('src')];
            if (r) {
                img.dataset.respaldo = '1'; img.src = r;
                var c = img.parentNode && img.parentNode.querySelector('.pf-credito'); if (c) c.remove();  // ya no es la foto de Commons
            }
        }, true);
    })();
    </script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel') — Muruwasi</title>
    <link rel="icon" type="image/png" href="{{ \App\Support\Marca::faviconUrl() }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- AdminLTE & Bootstrap -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6/css/all.min.css">
    
    <style>
        :root { --main-sidebar-width: 270px; }
        body { font-family: 'Nunito', sans-serif; }
        .brand-link { background: var(--m-brand); display: flex; align-items: center; justify-content: center; gap: .5rem; }

        /* Sidebar */
        .main-sidebar { background: var(--m-ink-deep); }
        .nav-sidebar { padding: 0 .5rem; }
        .nav-sidebar .nav-item { margin-bottom: 2px; }
        .nav-sidebar .nav-link {
            color: #c8c8d4; border-radius: 8px; padding: .65rem .8rem;
            display: flex; align-items: flex-start; gap: .3rem;
            transition: background .12s ease, color .12s ease;
        }
        .nav-sidebar .nav-link .nav-icon {
            width: 22px; text-align: center; margin-right: .5rem; flex-shrink: 0; margin-top: .1rem;
        }
        .nav-sidebar .nav-link p { margin: 0; line-height: 1.3; font-size: .92rem; white-space: normal; }

        /* Hover: sutil, distinto del estado activo */
        .nav-sidebar .nav-link:hover {
            background: rgba(255,255,255,.07) !important; color: #fff !important;
        }
        /* Activo: color de marca sólido + barra indicadora */
        .nav-sidebar .nav-link.active,
        .sidebar-dark-primary .nav-sidebar>.nav-item>.nav-link.active {
            background: var(--m-brand) !important; color: #fff !important;
            box-shadow: inset 3px 0 0 var(--m-brand-soft);
        }

        .nav-sidebar .nav-header {
            color: #7a7a9d; font-size: .68rem; letter-spacing: 1.2px; font-weight: 700;
            margin: 1.1rem .5rem .35rem; padding: 0;
        }
        .nav-sidebar .nav-item:first-child .nav-header,
        .nav-sidebar > .nav-header:first-child { margin-top: .4rem; }

        /* Secciones colapsables del sidebar */
        .nav-sidebar .nav-section { margin-top: .35rem; }
        .nav-header-toggle {
            display: flex; align-items: center; justify-content: space-between;
            color: #7a7a9d; font-size: .68rem; letter-spacing: 1.2px; font-weight: 700;
            padding: .6rem .8rem; border-radius: 8px; cursor: pointer;
            text-decoration: none; transition: background .12s ease, color .12s ease;
        }
        .nav-header-toggle:hover { background: rgba(255,255,255,.06); color: #c8c8d4; text-decoration: none; }
        .nav-header-toggle .chevron { font-size: .65rem; transition: transform .2s ease; }
        .nav-section.open .nav-header-toggle .chevron { transform: rotate(90deg); }
        .nav-section.open .nav-header-toggle { color: #c8c8d4; }
        .nav-section-body { list-style: none; margin: .15rem 0 0; padding: 0; }
        /* Título de sección con ícono (estilo "Catálogos" con sus grupos) */
        .nav-header-toggle > span { display: inline-flex; align-items: center; }
        .nav-header-toggle .sec-icon { width: 22px; text-align: center; margin-right: .5rem; font-size: .85rem; letter-spacing: 0; opacity: .85; }
        /* Estilo de sección desplegada: fondo un poco más oscuro, ítems con sangría y
           subtítulos de grupo ("Comercial", "Inventario") con su línea debajo.
           La sangría va en el padding del enlace, no en margin de la lista: dentro del menú
           flex un margin hacía que algunas secciones calcularan una altura de más al desplegar. */
        #menuLateral .nav-section.open > .nav-section-body { background: rgba(0,0,0,.14); border-radius: 8px; padding: .25rem 0; }
        /* !important porque partials/tema fija el padding de .nav-link con !important; el modo
           colapsado y "Ordenar menú" de tema tienen más especificidad y siguen mandando. */
        #menuLateral .nav-section-body .nav-link { padding-left: 2.2rem !important; }
        body.menu-editando #menuLateral .nav-section-body .nav-item > .nav-link { padding-left: 2.4rem !important; }
        .nav-sidebar .nav-subtitulo { list-style: none; margin: .55rem .6rem .3rem; padding: 0 .1rem .35rem; font-size: .66rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: rgba(255,255,255,.5); border-bottom: 1px solid rgba(255,255,255,.12); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .nav-sidebar .nav-section-body > .nav-subtitulo:first-child { margin-top: .3rem; }
        body.sidebar-collapse #menuLateral .nav-section.open > .nav-section-body { background: none; }
        body.sidebar-collapse #menuLateral .nav-subtitulo { display: none; }
        body.menu-editando #menuLateral .nav-subtitulo { cursor: default; }

        /* Scroll del menú lateral: hace scroll TODO el sidebar (no solo la lista), así el
           encabezado "Muruwasi" se va hacia arriba al bajar en vez de quedarse fijo.
           (AdminLTE fija el encabezado y deja el scroll a su plugin OverlayScrollbars,
           que este sistema no carga.) */
        .layout-fixed .main-sidebar {
            overflow-y: auto; overflow-x: hidden; overscroll-behavior: contain;
            scrollbar-width: thin; scrollbar-color: rgba(255,255,255,.18) transparent;
        }
        .layout-fixed .main-sidebar::-webkit-scrollbar { width: 6px; }
        .layout-fixed .main-sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,.18); border-radius: 3px; }
        .layout-fixed .wrapper .main-sidebar .sidebar {
            height: auto !important; margin-top: 0 !important; overflow: visible !important;
            padding-bottom: 1rem;
        }

        /* ===== Menú contraído (botón ☰) en PC: barra de solo íconos, como la de YouTube =====
           - Encabezado: solo el ícono del pan, centrado (antes quedaba el bloque naranja vacío).
           - Se ven los íconos de TODOS los módulos; cada sección se separa con una línea fina.
           - El nombre aparece en una etiqueta al pasar el mouse (ver script "tooltips del menú").
           - Las alertas de stock bajo quedan como un numerito sobre el ícono. */
        @media (min-width: 992px) {
            body.sidebar-collapse .main-sidebar,
            body.sidebar-collapse .main-sidebar::before { width: 4.6rem; }
            body.sidebar-collapse .main-sidebar { scrollbar-width: none; }
            body.sidebar-collapse .main-sidebar::-webkit-scrollbar { display: none; }

            body.sidebar-collapse .main-sidebar .brand-link {
                width: 4.6rem; padding-left: 0; padding-right: 0; justify-content: center; gap: 0;
            }
            body.sidebar-collapse .main-sidebar .brand-link .brand-text { display: none; }
            body.sidebar-collapse .main-sidebar .brand-link i { margin: 0 !important; font-size: 1.35rem; }

            body.sidebar-collapse .main-sidebar .sidebar { padding-left: 0; padding-right: 0; }
            body.sidebar-collapse #menuLateral { padding: 0 .6rem; }
            body.sidebar-collapse #menuLateral .nav-item { width: 100%; }
            body.sidebar-collapse #menuLateral .nav-link {
                width: 100%; justify-content: center; align-items: center; gap: 0;
                padding: .62rem 0; position: relative;
            }
            body.sidebar-collapse #menuLateral .nav-link .nav-icon {
                margin: 0 !important; width: auto; font-size: 1.08rem;
            }
            /* El texto del ítem se oculta, pero su numerito (badge) sigue visible */
            body.sidebar-collapse #menuLateral .nav-link p {
                font-size: 0; width: 0; margin: 0; position: static; overflow: visible;
                visibility: visible; animation: none;
            }
            body.sidebar-collapse #menuLateral .nav-link p .badge {
                position: absolute; top: 3px; right: 4px; font-size: .58rem; line-height: 1;
                padding: .18em .38em; border-radius: 8px;
            }
            body.sidebar-collapse #menuLateral .nav-link.active { box-shadow: none; }

            /* Títulos de sección -> línea separadora; las secciones siempre desplegadas */
            body.sidebar-collapse #menuLateral .nav-section { margin-top: 0; }
            body.sidebar-collapse #menuLateral .nav-header-toggle {
                display: block; height: 1px; padding: 0; margin: .5rem .35rem; overflow: hidden;
                font-size: 0; background: rgba(255,255,255,.12); pointer-events: none;
            }
            body.sidebar-collapse #menuLateral .nav-header-toggle > * { display: none; }
            body.sidebar-collapse #menuLateral .nav-section-body { display: block !important; margin: 0; }
            body.sidebar-collapse .menu-orden-bar { display: none !important; }
        }
        /* Etiqueta con el nombre del ícono (menú contraído) */
        .tooltip.menu-tip .tooltip-inner {
            background: #2a2a44; color: #fff; font-weight: 600; font-size: .8rem;
            padding: .35rem .65rem; border-radius: 6px; box-shadow: 0 4px 14px rgba(0,0,0,.3);
        }
        .tooltip.menu-tip .arrow::before { border-right-color: #2a2a44 !important; }

        /* ===== Ordenar menú (arrastrar y soltar) ===== */
        .menu-orden-bar { padding: .6rem .5rem 0; }
        .menu-orden-btn {
            background: transparent; border: 1px solid rgba(255,255,255,.12); color: #9a9ab8;
            font-size: .75rem; font-weight: 700; border-radius: 6px; padding: .3rem .6rem;
            cursor: pointer; transition: background .12s ease, color .12s ease;
        }
        .menu-orden-btn:hover { background: rgba(255,255,255,.07); color: #fff; }
        .menu-orden-btn:focus-visible { outline: 2px solid var(--m-brand-soft); outline-offset: 1px; }
        #menuOrdenEditar { width: 100%; }
        .menu-orden-btn-ok { background: var(--m-brand); border-color: var(--m-brand); color: #fff; }
        .menu-orden-btn-ok:hover { background: var(--m-brand-hover); }
        .menu-orden-edicion { display: none; }
        .menu-orden-ayuda { color: var(--m-brand-soft); font-size: .75rem; margin-bottom: .4rem; }
        .menu-orden-acciones { display: flex; gap: .3rem; }
        .menu-orden-acciones .menu-orden-btn-ok { flex: 1; }
        .menu-orden-estado { color: #7fd8a6; font-size: .72rem; min-height: 0; }
        .menu-orden-estado:not(:empty) { margin-top: .35rem; }
        .menu-orden-estado.error { color: var(--m-danger-text); }
        /* Con el sidebar contraído (solo íconos) no hay espacio para la barra */
        body.sidebar-collapse .main-sidebar:not(:hover) .menu-orden-bar { display: none; }

        /* Modo edición: agarraderas visibles, enlaces sin navegar, todo desplegado */
        body.menu-editando #menuOrdenEditar { display: none; }
        body.menu-editando .menu-orden-edicion { display: block; }
        body.menu-editando #menuLateral [data-menu-id] { position: relative; }
        body.menu-editando #menuLateral .nav-item > .nav-link,
        body.menu-editando #menuLateral .nav-header-toggle {
            cursor: grab; padding-left: 1.7rem; outline: 1px dashed rgba(255,255,255,.12);
        }
        body.menu-editando #menuLateral .nav-item > .nav-link:hover,
        body.menu-editando #menuLateral .nav-header-toggle:hover { outline-color: rgba(255,216,194,.5); }
        body.menu-editando #menuLateral .nav-item > .nav-link.active { box-shadow: none; }
        .menu-grip {
            display: none; position: absolute; left: .55rem; top: .65rem; z-index: 1;
            color: #6c6c8a; font-size: .8rem; pointer-events: none;
        }
        body.menu-editando .menu-grip { display: block; }
        body.menu-editando .nav-section > .menu-grip { top: .6rem; }
        /* En modo edición: todas las secciones abiertas, salvo las que se plieguen
           ("Solo títulos" o clic en el título de una sección) */
        body.menu-editando .nav-section > .nav-section-body { display: block !important; min-height: 6px; }
        body.menu-editando .nav-section.editar-plegada > .nav-section-body { display: none !important; }
        body.menu-editando .nav-section .chevron { transform: rotate(90deg); }
        body.menu-editando .nav-section.editar-plegada .chevron { transform: none; }
        body.menu-editando .nav-section.editar-plegada > .nav-header-toggle { color: #c8c8d4; }
        /* La barra Listo/Cancelar queda pegada arriba mientras se ordena */
        body.menu-editando .menu-orden-bar {
            position: sticky; top: 0; z-index: 5; background: var(--m-ink-deep);
            padding-bottom: .55rem; box-shadow: 0 6px 10px -6px rgba(0,0,0,.6);
        }
        .menu-orden-check {
            display: flex; align-items: center; gap: .4rem; margin: 0 0 .45rem;
            color: #c8c8d4; font-size: .78rem; font-weight: 600; cursor: pointer; user-select: none;
        }
        .menu-orden-check input { accent-color: var(--m-brand-text); width: 15px; height: 15px; cursor: pointer; }
        /* Cómo se ve el ítem mientras se arrastra */
        .menu-arrastrando-fantasma { opacity: .35; }
        .menu-arrastrando-fantasma > .nav-link,
        .menu-arrastrando-fantasma > .nav-header-toggle { background: color-mix(in srgb, var(--m-brand) 35%, transparent) !important; }
        .menu-arrastrando, .menu-arrastrando * { cursor: grabbing !important; }
        .menu-arrastrando-clon { opacity: .95 !important; z-index: 2000; list-style: none; }
        .menu-arrastrando-clon > .nav-link,
        .menu-arrastrando-clon > .nav-header-toggle {
            background: #2a2a44 !important; color: #fff !important; box-shadow: 0 6px 18px rgba(0,0,0,.45);
        }
        .menu-arrastrando-clon .nav-section-body { display: none !important; } /* al mover una sección, solo se ve su título */
        body.menu-arrastrando { user-select: none; }

        .card { border: none; box-shadow: 0 2px 10px rgba(0,0,0,.08); border-radius: 12px; }

        /* ===== Modal "Ver detalle": sin el borde duro de Bootstrap, con sombra suave
           y un fondo con leve contraste para que las tarjetas de adentro no se
           vean planas/vacías pegadas contra un fondo blanco idéntico. ===== */
        #detalleModal .modal-content { border: none; border-radius: 18px; box-shadow: 0 20px 60px rgba(20,20,30,.25); overflow: hidden; }
        #detalleModal .modal-header { background: var(--m-surface); border-bottom: 1px solid var(--m-border); padding: 1.1rem 1.5rem; }
        #detalleModal .modal-title { font-weight: 800; color: var(--m-text); }
        #detalleModal .modal-body { background: var(--m-surface-2); padding: 1.5rem; }
        body.dark-mode #detalleModal .modal-header { background: var(--m-surface); }
        body.dark-mode #detalleModal .modal-title { color: var(--m-text); }
        body.dark-mode #detalleModal .modal-body { background: var(--m-bg); }
        .detalle-divider { border: none; border-top: 1px solid var(--m-border); margin: 1rem 0; }
        body.dark-mode .detalle-divider { border-top-color: var(--m-surface-3); }
        .card-header { border-radius: 12px 12px 0 0 !important; font-weight: 700; }
        .btn { border-radius: 8px; font-weight: 600; }
        .badge { border-radius: 6px; }
        .small-box { border-radius: 12px; overflow: hidden; }
        .table thead th { border-top: none; font-size: 0.8rem; letter-spacing: 0.5px; color: var(--m-muted); }
        .content-header h1 { font-weight: 700; }

        /* ===== Interruptor Modo oscuro ===== */
        .dark-switch { position: relative; display: inline-block; width: 40px; height: 22px; }
        .dark-switch input { opacity: 0; width: 0; height: 0; }
        .dark-switch-slider { position: absolute; cursor: pointer; inset: 0; background: #ccc; border-radius: 22px; transition: background .2s ease; }
        .dark-switch-slider::before { content: ""; position: absolute; height: 16px; width: 16px; left: 3px; top: 3px; background: #fff; border-radius: 50%; transition: transform .2s ease; box-shadow: 0 1px 3px rgba(0,0,0,.3); }
        .dark-switch input:checked + .dark-switch-slider { background: var(--m-brand); }
        .dark-switch input:checked + .dark-switch-slider::before { transform: translateX(18px); }
        #darkModeItem:hover { background: var(--m-surface-3); }

        /* ===== Modo oscuro ===== */
        body.dark-mode { color: var(--m-text-2); }
        body.dark-mode .content-wrapper { background: var(--m-bg); }
        body.dark-mode .card { background: var(--m-surface); color: var(--m-text); }
        body.dark-mode .card-header { background: var(--m-surface-2); border-bottom: 1px solid var(--m-border); color: var(--m-text); }
        body.dark-mode .card-body { color: var(--m-text-2); }
        body.dark-mode .card-footer { background: var(--m-surface-2); border-top: 1px solid var(--m-border); color: var(--m-text-2); }
        body.dark-mode .table { color: var(--m-text-2); background: transparent; }
        body.dark-mode .table thead th { color: var(--m-muted); border-bottom-color: var(--m-border); }
        body.dark-mode .table td, body.dark-mode .table th { border-color: var(--m-border); color: var(--m-text-2); }
        body.dark-mode .table-hover tbody tr:hover { background: var(--m-surface-2); color: #fff; }
        body.dark-mode .table-striped tbody tr:nth-of-type(odd) { background: var(--m-surface); }
        body.dark-mode .navbar-white { background: var(--m-ink-deep) !important; border-bottom: 1px solid var(--m-border); }
        body.dark-mode .navbar-light .nav-link { color: var(--m-text) !important; }
        body.dark-mode .content-header { background: transparent; }
        body.dark-mode .content-header h1,
        body.dark-mode h1, body.dark-mode h2, body.dark-mode h3,
        body.dark-mode h4, body.dark-mode h5, body.dark-mode h6 { color: var(--m-text); }
        body.dark-mode .text-dark { color: var(--m-text) !important; }
        body.dark-mode .text-muted { color: var(--m-muted) !important; }
        body.dark-mode .text-secondary { color: var(--m-muted) !important; }
        body.dark-mode .breadcrumb-item a { color: var(--m-text-2); }
        body.dark-mode .breadcrumb-item.active { color: var(--m-muted); }
        body.dark-mode .main-footer { background: var(--m-ink-deep); color: var(--m-muted); border-top: 1px solid var(--m-border); }
        body.dark-mode .form-control { background: var(--m-surface-2); border-color: var(--m-border); color: var(--m-text); }
        body.dark-mode .form-control:focus { background: var(--m-surface-2); color: var(--m-text); }
        body.dark-mode .form-control::placeholder { color: var(--m-muted-2); }
        body.dark-mode select.form-control option { background: var(--m-surface-2); color: var(--m-text); }
        body.dark-mode .input-group-text { background: var(--m-surface-2); border-color: var(--m-border); color: var(--m-text-2); }
        body.dark-mode .modal-content { background: var(--m-surface); color: var(--m-text); }
        body.dark-mode .modal-header, body.dark-mode .modal-footer { border-color: var(--m-border); }
        body.dark-mode .close { color: var(--m-text); text-shadow: none; }
        body.dark-mode .dropdown-menu { background: var(--m-surface); border-color: var(--m-border); }
        .nav-usuario { display: flex; align-items: center; gap: .55rem; padding-top: .3rem; padding-bottom: .3rem; }
        .nav-usuario-txt { display: flex; flex-direction: column; line-height: 1.1; }
        .nav-usuario-txt .nu-nombre { font-weight: 700; font-size: .9rem; }
        .nav-usuario-txt .nu-apodo { font-size: .72rem; color: var(--m-muted); }
        @media (max-width: 576px) { .nav-usuario-txt { display: none; } }
        .avatar-usuario { border-radius: 50%; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center;
            font-weight: 800; color: #fff; background: linear-gradient(135deg, var(--m-ink-mid), var(--m-ink-deep)); overflow: hidden; }
        .avatar-usuario img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .clave-temporal { display: flex; flex-direction: column; gap: .35rem; }
        .clave-temporal .ct-clave { align-self: flex-start; font-size: 1.35rem; padding: .25rem .8rem; border-radius: 8px;
            background: var(--m-surface); color: var(--m-text); user-select: all; }
        body.dark-mode .dropdown-item { color: var(--m-text); }
        body.dark-mode .dropdown-item:hover { background: var(--m-surface-2); color: #fff; }
        body.dark-mode .dropdown-divider { border-color: var(--m-border); }
        body.dark-mode #darkModeItem:hover { background: var(--m-surface-2); }
        body.dark-mode .small-box { background: var(--m-surface); color: var(--m-text); }
        body.dark-mode .small-box .small-box-footer { background: rgba(0,0,0,.2); color: var(--m-text-2); }
        body.dark-mode .info-box { background: var(--m-surface); color: var(--m-text); box-shadow: 0 2px 10px rgba(0,0,0,.3); }
        body.dark-mode .info-box-text, body.dark-mode .info-box-number { color: var(--m-text); }
        body.dark-mode .description-block .description-header { color: var(--m-text); }
        body.dark-mode .description-block .description-text { color: var(--m-muted); }
        body.dark-mode hr { border-color: var(--m-border); }
        body.dark-mode .badge-light { background: var(--m-border); color: var(--m-text); }
        body.dark-mode .pagination .page-link { background: var(--m-surface); border-color: var(--m-border); color: var(--m-text-2); }
        body.dark-mode .pagination .page-item.disabled .page-link { background: var(--m-bg); color: var(--m-muted-2); }
        body.dark-mode .pagination .page-item.active .page-link { background: var(--m-brand); border-color: var(--m-brand); color: #fff; }
        body.dark-mode .nav-tabs { border-color: var(--m-border); }
        body.dark-mode .nav-tabs .nav-link { color: var(--m-text-2); }
        body.dark-mode .nav-tabs .nav-link.active { background: var(--m-surface); border-color: var(--m-border) var(--m-border) var(--m-surface); color: #fff; }

        /* Utilidades de Bootstrap que usan !important y ganaban al modo oscuro */
        body.dark-mode .bg-white { background-color: var(--m-surface) !important; }
        body.dark-mode .bg-light { background-color: var(--m-surface-2) !important; color: var(--m-text-2); }
        body.dark-mode .text-dark { color: var(--m-text) !important; }
        body.dark-mode .list-group-item { background: var(--m-surface); border-color: var(--m-border); color: var(--m-text-2); }

        /* ===== Impresión: solo el contenido, sin sidebar/navbar/botones ===== */
        @media print {
            .main-header, .main-sidebar, .content-header, .main-footer,
            .no-print, .alert, .cart-fab, .cart-overlay, .cart-drawer { display: none !important; }
            .wrapper { min-height: 0 !important; }
            .content-wrapper, .content, .container-fluid { padding: 0 !important; margin: 0 !important; }
            a[href]::after { content: "" !important; }

            /* Blanco y negro siempre, incluso si quedó en modo oscuro:
               un recibo con fondo oscuro y texto negro sería ilegible. */
            * { background: var(--m-surface) !important; color: #000 !important; box-shadow: none !important; border-color: #ccc !important; }
            .badge-soft-success, .badge-soft-danger, .badge-soft-warning,
            .badge-soft-info, .badge-soft-secondary, .badge-soft-primary {
                background: var(--m-surface) !important; border: 1px solid #999 !important;
            }
            .card, .table-card { border: 1px solid #ddd !important; }

            /* Si el detalle se abrió como modal (clic en "Ver detalle" desde un
               listado, sin recargar la página), la página de fondo NO debe
               imprimirse: solo el contenido del modal. */
            body.modal-open .wrapper { display: none !important; }
            .modal-backdrop { display: none !important; }
            .modal.show { position: static !important; }
            .modal-dialog { max-width: 100% !important; margin: 0 !important; }
            .modal-content { border: none !important; }
            #detalleModal .modal-header { display: none !important; }

            /* ===== Modo "Boleta / Ticket": para impresoras térmicas angostas
               (58-80mm), activado por JS (ver imprimirDetalle) antes de llamar a
               window.print(). Convierte cualquier detalle (venta, compra,
               producción) en un formato de una sola columna, compacto y sin
               decoración, en vez de ocupar una hoja A4 completa. ===== */
            html.modo-boleta .col-lg-8,
            html.modo-boleta .col-md-8,
            html.modo-boleta [class*="print-col"] {
                width: 100% !important; max-width: 100% !important; flex: 0 0 100% !important;
                padding: 0 !important; margin: 0 !important;
            }
            html.modo-boleta .prod-form-card { border: none !important; box-shadow: none !important; border-radius: 0 !important; margin: 0 !important; }
            html.modo-boleta [class$="-topbar"] { display: none !important; }
            html.modo-boleta [class$="-head"] {
                flex-direction: column !important; align-items: center !important; text-align: center !important;
                padding: .3rem 0 .5rem !important; gap: .2rem !important;
            }
            html.modo-boleta [class$="-head"] .ch-icon { display: none !important; }
            html.modo-boleta [class$="-head"] h5 { font-size: 13px !important; }
            html.modo-boleta [class$="-head"] p { font-size: 10px !important; }
            html.modo-boleta [class$="-head"] .badge-soft { font-size: 9px !important; margin-top: .2rem !important; }
            html.modo-boleta .info-strip {
                grid-template-columns: 1fr !important; gap: .15rem !important; padding: 0 .3rem .4rem !important;
            }
            html.modo-boleta .info-strip .is-item {
                border-left: none !important; padding-left: 0 !important; border-bottom: 1px dashed #ccc !important;
                display: flex !important; justify-content: space-between !important; align-items: baseline !important; padding-bottom: .1rem !important;
            }
            html.modo-boleta .info-strip .is-label { font-size: 9px !important; }
            html.modo-boleta .info-strip .is-value { font-size: 10px !important; }
            html.modo-boleta body, html.modo-boleta table { font-size: 10px !important; }
            html.modo-boleta .table-card { border: none !important; box-shadow: none !important; margin: 0 !important; }
            html.modo-boleta .table-modern th, html.modo-boleta .table-modern td { padding: .2rem .25rem !important; }
            html.modo-boleta .table-modern thead th { font-size: 8px !important; }
        }

        /* Componentes personalizados reutilizados en varias vistas (dashboard, catálogo, etc.) */
        body.dark-mode .dash-greeting h2,
        body.dark-mode .cat-toolbar h2,
        body.dark-mode .section-heading,
        body.dark-mode .cat-name,
        body.dark-mode .cat-count strong,
        body.dark-mode .stat-card .value,
        body.dark-mode .kpi-card .kpi-title { color: var(--m-text); }

        body.dark-mode .dash-greeting p,
        body.dark-mode .cat-toolbar p,
        body.dark-mode .cat-desc,
        body.dark-mode .cat-count,
        body.dark-mode .stat-card .label,
        body.dark-mode .kpi-card .kpi-desc,
        body.dark-mode .section-heading small,
        body.dark-mode .empty-state { color: var(--m-muted); }

        body.dark-mode .stat-card,
        body.dark-mode .kpi-card,
        body.dark-mode .cat-card { background: var(--m-surface); box-shadow: 0 2px 12px rgba(0,0,0,.3); }
        body.dark-mode .cat-card:hover { border-color: var(--m-brand); box-shadow: 0 6px 20px rgba(0,0,0,.4); }
        body.dark-mode .cat-meta { border-top-color: var(--m-border); }
        body.dark-mode .estado-switch .txt { color: var(--m-muted); }
        body.dark-mode .estado-switch.activa .txt { color: var(--m-success-text); }
        body.dark-mode .kpi-card .kpi-ring { border-color: var(--m-border); }
        body.dark-mode .kpi-card .kpi-ring.neutral { color: var(--m-muted); }

        body.dark-mode .alert-banner.ok { background: var(--m-success-soft); border-color: rgba(46,204,113,.3); color: var(--m-success-text); }
        body.dark-mode .alert-banner.warn { background: var(--m-warning-soft); border-color: rgba(243,156,18,.3); color: var(--m-warning-text); }
        body.dark-mode .alert-banner .ab-text strong { color: inherit; }

        /* ══════════════════════════════════════════════════════
           KIT DE ESTILO COMPARTIDO — usado en todas las pantallas
           de listado (toolbar, badges suaves, botones de acción,
           tablas modernas, estados vacíos, barra de filtros)
           ══════════════════════════════════════════════════════ */

        /* Toolbar de cabecera de página */
        .page-toolbar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: .75rem; margin-bottom: 1.5rem; }
        .page-toolbar h2 { font-weight: 800; margin: 0; color: var(--m-text); font-size: 1.4rem; }
        .page-toolbar p { margin: .15rem 0 0; color: var(--m-muted); font-size: .88rem; }
        .page-toolbar .toolbar-actions { display: flex; gap: .5rem; flex-wrap: wrap; }
        body.dark-mode .page-toolbar h2 { color: var(--m-text); }
        body.dark-mode .page-toolbar p { color: var(--m-muted); }

        /* Badges suaves (más legibles que los sólidos de Bootstrap) */
        .badge-soft { font-weight: 700; font-size: .74rem; padding: .35em .7em; border-radius: 20px; }
        .badge-soft-success { background: var(--m-success-soft); color: var(--m-success-text); }
        .badge-soft-danger  { background: var(--m-danger-soft);  color: var(--m-danger-text); }
        .badge-soft-warning { background: var(--m-warning-soft); color: var(--m-warning-text); }
        .badge-soft-info    { background: var(--m-info-soft); color: var(--m-info-text); }
        .badge-soft-secondary { background: var(--m-surface-3); color: var(--m-muted); }
        .badge-soft-primary { background: color-mix(in srgb, var(--m-brand) 12%, transparent); color: var(--m-brand-text); }
        body.dark-mode .badge-soft-success { background: var(--m-success-soft); color: var(--m-success-text); }
        body.dark-mode .badge-soft-danger  { background: var(--m-danger-soft);  color: var(--m-danger-text); }
        body.dark-mode .badge-soft-warning { background: var(--m-warning-soft); color: var(--m-warning-text); }
        body.dark-mode .badge-soft-info    { background: var(--m-info-soft); color: var(--m-info-text); }
        body.dark-mode .badge-soft-secondary { background: var(--m-surface-3); color: var(--m-muted); }
        body.dark-mode .badge-soft-primary { background: color-mix(in srgb, var(--m-brand) 22%, transparent); color: var(--m-brand-text); }

        /* Filas de lista (transaccional: compras, ventas, movimientos, kardex) */
        .list-rows { display: flex; flex-direction: column; gap: .6rem; }
        .list-row {
            background: var(--m-surface); border-radius: 12px; padding: .9rem 1.2rem; box-shadow: 0 2px 10px rgba(0,0,0,.04);
            display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; transition: box-shadow .12s ease;
        }
        .list-row:hover { box-shadow: 0 4px 16px rgba(0,0,0,.08); }
        body.dark-mode .list-row { background: var(--m-surface); box-shadow: 0 2px 10px rgba(0,0,0,.25); }
        body.dark-mode .list-row:hover { box-shadow: 0 4px 16px rgba(0,0,0,.4); }

        .lr-icon {
            width: 42px; height: 42px; border-radius: 11px; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center; font-size: 1.05rem; color: #fff;
            background: linear-gradient(135deg, var(--m-ink-deep), var(--m-brand));
        }
        .lr-icon.success { background: var(--m-success); }
        .lr-icon.danger  { background: var(--m-danger); }
        .lr-icon.warning { background: var(--m-maiz); }
        .lr-icon.info    { background: var(--m-info); }

        .lr-main { min-width: 180px; flex: 1 1 220px; }
        .lr-title { font-weight: 800; color: var(--m-text); font-size: .92rem; }
        .lr-subtitle { font-size: .78rem; color: var(--m-muted); margin-top: .1rem; }
        body.dark-mode .lr-title { color: var(--m-text); }
        body.dark-mode .lr-subtitle { color: var(--m-muted); }

        .lr-meta { display: flex; gap: 1.6rem; flex-wrap: wrap; }
        .lr-meta .lm-item { text-align: left; min-width: 80px; }
        .lr-meta .lm-label { font-size: .66rem; color: var(--m-muted-2); font-weight: 700; display: block; }
        .lr-meta .lm-value { font-size: .88rem; font-weight: 700; color: var(--m-text); }
        body.dark-mode .lr-meta .lm-value { color: var(--m-text); }

        .lr-side { margin-left: auto; display: flex; align-items: center; gap: .8rem; flex-shrink: 0; }
        .lr-amount { font-size: 1.05rem; font-weight: 800; color: var(--m-text); }
        body.dark-mode .lr-amount { color: var(--m-text); }

        @media (max-width: 767px) {
            .list-row { flex-direction: column; align-items: flex-start; }
            .lr-side { margin-left: 0; width: 100%; justify-content: space-between; }
        }

        /* Botones de acción circulares (editar / eliminar / ver / etc.) */
        .btn-icon {
            width: 32px; height: 32px; padding: 0; border-radius: 8px; border: none;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: .82rem; transition: transform .12s ease, box-shadow .12s ease; flex-shrink: 0;
        }
        .btn-icon:hover { transform: translateY(-1px); }
        .btn-icon[disabled] { cursor: not-allowed; opacity: .4; transform: none; }
        .btn-icon.is-locked, .cat-actions .btn.is-locked { cursor: not-allowed; opacity: .45; }
        .btn-icon.is-locked:hover, .cat-actions .btn.is-locked:hover { transform: none; }
        .btn-icon-group { display: flex; gap: .35rem; align-items: center; justify-content: center; }

        /* Cuando el producto/categoría está inactivo, el botón Eliminar resalta en rojo */
        .is-inactive .btn-icon.btn-danger,
        .inactiva .btn-icon.btn-danger,
        .inactiva .cat-actions .btn-danger {
            background: var(--m-danger); box-shadow: 0 0 0 3px rgba(231,76,60,.18);
        }
        .is-inactive .btn-icon.btn-danger:hover,
        .inactiva .cat-actions .btn-danger:hover { background: var(--m-danger); }

        /* Switch de estado activo/inactivo (usado en Categorías, Productos, etc.) */
        .estado-switch { display: flex; align-items: center; gap: .4rem; cursor: pointer; border: none; background: none; padding: 0; }
        .estado-switch .track {
            width: 34px; height: 18px; border-radius: 20px; background: var(--m-border-strong); position: relative; transition: background .15s; flex-shrink: 0;
        }
        .estado-switch .track::after {
            content: ''; position: absolute; top: 2px; left: 2px; width: 14px; height: 14px; border-radius: 50%;
            background: var(--m-surface); transition: left .15s;
        }
        .estado-switch.activa .track { background: var(--m-success); }
        .estado-switch.activa .track::after { left: 18px; }
        .estado-switch .txt { font-size: .74rem; font-weight: 700; color: var(--m-muted); white-space: nowrap; }
        .estado-switch.activa .txt { color: var(--m-success-text); }

        /* Tarjeta contenedora de tabla, con cabecera consistente */
        .table-card { background: var(--m-surface); border-radius: 14px; box-shadow: 0 2px 12px rgba(0,0,0,.05); overflow: hidden; }
        body.dark-mode .table-card { background: var(--m-surface); box-shadow: 0 2px 12px rgba(0,0,0,.3); }
        .table-modern { margin-bottom: 0; }
        .table-modern thead th {
            background: var(--m-surface-2); border-top: none; border-bottom: 2px solid var(--m-border) !important;
            font-size: .72rem; color: var(--m-muted); font-weight: 800;
            padding: .85rem 1rem;
        }
        .table-modern tbody td { padding: .8rem 1rem; vertical-align: middle; }
        .table-modern tbody tr { transition: background .1s ease; }
        .table-modern tbody tr:hover { background: var(--m-surface-2); }
        body.dark-mode .table-modern thead th { background: var(--m-surface-2); border-bottom-color: var(--m-border) !important; color: var(--m-muted); }
        body.dark-mode .table-modern tbody tr:hover { background: var(--m-surface-2); }

        /* Icono/avatar circular al inicio de una fila (nombre de producto, insumo, etc.) */
        .row-icon {
            width: 38px; height: 38px; border-radius: 10px; flex-shrink: 0;
            background: linear-gradient(135deg, var(--m-ink-deep), var(--m-brand)); color: #fff;
            display: inline-flex; align-items: center; justify-content: center; font-size: 1rem;
        }
        .row-title { font-weight: 700; color: var(--m-text); }
        .row-subtitle { font-size: .78rem; color: var(--m-muted); }
        body.dark-mode .row-title { color: var(--m-text); }
        body.dark-mode .row-subtitle { color: var(--m-muted); }

        /* Estado vacío (reutilizable en toda pantalla de listado) */
        .empty-state { text-align: center; padding: 4rem 1rem; color: var(--m-muted-2); }
        .empty-state i { font-size: 2.6rem; margin-bottom: .8rem; opacity: .5; display: block; }
        .empty-state p { margin: 0 0 1rem; }

        /* Barra de filtros/búsqueda */
        .filter-bar {
            background: var(--m-surface); border-radius: 14px; padding: 1rem 1.25rem; margin-bottom: 1.25rem;
            box-shadow: 0 2px 12px rgba(0,0,0,.05); display: flex; flex-wrap: wrap; gap: .6rem; align-items: center;
        }
        .filter-bar .form-control, .filter-bar select.form-control { border-radius: 8px; }
        /* Listas desplegables: flecha propia con espacio reservado, así el texto elegido
           ("Galletas y dulces") nunca queda tapado por la flecha en ningún navegador */
        select.form-control:not([multiple]):not([size]) {
            -webkit-appearance: none; -moz-appearance: none; appearance: none;
            padding-right: 2.4rem; text-overflow: ellipsis; white-space: nowrap;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 8'%3E%3Cpath fill='none' stroke='%238a8a9d' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round' d='M1 1.5l5 5 5-5'/%3E%3C/svg%3E");
            background-repeat: no-repeat; background-position: right .8rem center; background-size: 11px 8px;
        }
        select.form-control-sm:not([multiple]):not([size]) { padding-right: 1.8rem; background-position: right .6rem center; }
        select.form-control::-ms-expand { display: none; }
        body.dark-mode select.form-control:not([multiple]):not([size]) {
            background-color: var(--m-surface-2);
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 8'%3E%3Cpath fill='none' stroke='%23a9a9c6' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round' d='M1 1.5l5 5 5-5'/%3E%3C/svg%3E");
            background-repeat: no-repeat; background-position: right .8rem center; background-size: 11px 8px;
        }
        .filter-bar select.form-control { flex-shrink: 0; max-width: 100%; }
        /* ── Barra de acciones fija abajo (conteo físico, órdenes automáticas): no se mueve al bajar,
              el pie de página queda encima de ella ── */
        .barra-fija { position: fixed !important; bottom: 0; z-index: 1030; margin: 0 !important; border-radius: 14px 14px 0 0 !important; }
        @media print { .barra-fija { position: static !important; } }
        /* ── Sugerencias de los buscadores (data-sugerencias) ── */
        .sug-wrap { position: relative; display: inline-block; }
        .sug-lista { position: absolute; top: calc(100% + 6px); left: 0; z-index: 1060; min-width: 100%; width: max(100%, 320px); max-width: 92vw;
            background: var(--m-surface); color: var(--m-text); border: 1px solid var(--m-border); border-radius: 12px; box-shadow: 0 12px 32px rgba(26,26,46,.16); overflow: hidden; display: none; }
        .sug-lista.abierta { display: block; }
        .search-box .sug-lista i { position: static; transform: none; left: auto; top: auto; color: inherit; font-size: inherit; }
        .sug-cab { display: flex; justify-content: space-between; align-items: center; padding: .45rem .85rem; font-size: .7rem; font-weight: 800; color: var(--m-muted); background: var(--m-surface-2); border-bottom: 1px solid var(--m-border); }
        .sug-items { max-height: 300px; overflow-y: auto; padding: .25rem; }
        .sug-item { display: flex; align-items: center; gap: .65rem; padding: .45rem .6rem; border-radius: 8px; cursor: pointer; }
        .sug-item .si-ic { width: 28px; height: 28px; border-radius: 8px; background: var(--m-surface-3); color: var(--m-brand-text); display: flex; align-items: center; justify-content: center; font-size: .75rem; flex-shrink: 0; }
        .sug-item .si-t { font-size: .88rem; font-weight: 600; color: var(--m-text); line-height: 1.2; }
        .sug-item .si-s { font-size: .72rem; color: var(--m-muted); }
        .sug-item mark { background: rgba(243,156,18,.28); color: inherit; padding: 0 1px; border-radius: 3px; }
        .sug-item:hover, .sug-item.activo { background: var(--m-brand-soft); }
        .sug-item.activo .si-ic { background: var(--m-brand); color: #fff; }
        .sug-vacio { padding: .9rem; text-align: center; font-size: .82rem; color: var(--m-muted); }
        .sug-pie { padding: .4rem .85rem; font-size: .7rem; color: var(--m-muted-2); border-top: 1px solid var(--m-border); background: var(--m-surface-2); }
        body.dark-mode .sug-lista { background: var(--m-surface); color: var(--m-text); border-color: var(--m-border); box-shadow: 0 12px 32px rgba(0,0,0,.45); }
        body.dark-mode .sug-cab, body.dark-mode .sug-pie { background: var(--m-surface-2); border-color: var(--m-border); }
        body.dark-mode .sug-item .si-t { color: var(--m-text); }
        body.dark-mode .sug-item .si-ic { background: var(--m-surface-3); color: var(--m-brand-text); }
        body.dark-mode .sug-item:hover, body.dark-mode .sug-item.activo { background: var(--m-surface-2); }
        /* Cada etiqueta queda pegada a su filtro (no se separa al saltar de línea) */
        .filter-bar .fb-par { display: inline-flex; align-items: center; gap: .4rem; flex-shrink: 0; max-width: 100%; }
        .filter-bar label.fb-label { font-size: .76rem; font-weight: 700; color: var(--m-muted); margin: 0 .2rem 0 0; }
        body.dark-mode .filter-bar { background: var(--m-surface); box-shadow: 0 2px 12px rgba(0,0,0,.3); }
        body.dark-mode .filter-bar .fb-label { color: var(--m-muted); }

        /* Búsqueda con icono */
        .search-box { position: relative; }
        .search-box i { position: absolute; left: .8rem; top: 50%; transform: translateY(-50%); color: var(--m-muted-2); font-size: .85rem; }
        .search-box input { padding-left: 2.1rem; border-radius: 8px; }

        /* ══════════════════════════════════════════════════════
           GRID DE TARJETAS — alternativa a table-modern para
           pantallas de catálogo (productos, insumos, etc.)
           ══════════════════════════════════════════════════════ */
        .card-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(255px, 1fr)); gap: 1.1rem; }

        .item-card {
            background: var(--m-surface); border-radius: 14px; overflow: hidden; box-shadow: 0 2px 12px rgba(0,0,0,.05);
            border: 1.5px solid transparent; transition: all .15s ease; display: flex; flex-direction: column;
        }
        .item-card:hover { box-shadow: 0 10px 26px rgba(0,0,0,.09); border-color: var(--m-border-strong); transform: translateY(-2px); }
        .item-card.is-inactive { border-color: var(--m-danger-soft); }
        .item-card.is-inactive .item-card-media { filter: grayscale(.3); }
        body.dark-mode .item-card { background: var(--m-surface); box-shadow: 0 2px 12px rgba(0,0,0,.3); }
        body.dark-mode .item-card:hover { border-color: #45304f; }

        .item-card-media {
            height: 108px; background: linear-gradient(135deg, var(--m-ink-deep), var(--m-brand)); position: relative;
            display: flex; align-items: center; justify-content: center; color: rgba(255,255,255,.9); font-size: 2.1rem; overflow: hidden;
        }
        .item-card-media img { width: 100%; height: 100%; object-fit: cover; }
        .item-card-media .ic-badge { position: absolute; top: .55rem; right: .55rem; }
        /* El badge de "Stock bajo" va siempre sobre un fondo oscuro (foto o degradado del
           ícono), así que necesita colores propios y sólidos: los badge-soft normales usan
           fondo traslúcido + texto oscuro pensados para tarjetas blancas, y ahí quedaban
           casi invisibles tanto en modo claro como oscuro. */
        .ic-badge .badge-soft-danger {
            background: var(--m-danger); color: #fff; box-shadow: 0 1px 5px rgba(0,0,0,.4);
        }
        .ic-badge .badge-soft-secondary {
            background: rgba(15,15,25,.65); color: #fff; box-shadow: 0 1px 5px rgba(0,0,0,.4);
        }
        body.dark-mode .ic-badge .badge-soft-danger { background: #ff5b48; color: #1a0a08; }
        body.dark-mode .ic-badge .badge-soft-secondary { background: rgba(0,0,0,.55); color: var(--m-text); }

        .item-card-body { padding: 1rem 1.1rem .2rem; flex: 1; }
        .item-card-cat { font-size: .72rem; font-weight: 700; color: var(--m-brand-text); }
        body.dark-mode .item-card-cat { color: var(--m-brand-text); }
        .item-card-title { font-weight: 800; color: var(--m-text); font-size: 1rem; margin: .15rem 0 .5rem; line-height: 1.25; }
        body.dark-mode .item-card-title { color: var(--m-text); }
        .item-card-price { font-size: 1.35rem; font-weight: 800; color: var(--m-success-text); }
        body.dark-mode .item-card-price { color: var(--m-success-text); }
        .item-card-price .ic-cost { font-size: .72rem; font-weight: 600; color: var(--m-muted-2); margin-left: .4rem; }

        .item-card-stockrow { display: flex; align-items: center; justify-content: space-between; margin: .6rem 0 .9rem; font-size: .78rem; color: var(--m-muted); }
        body.dark-mode .item-card-stockrow { color: var(--m-muted); }

        .item-card-footer {
            padding: .7rem 1.1rem; border-top: 1px solid var(--m-border); display: flex; align-items: center; justify-content: space-between;
        }
        body.dark-mode .item-card-footer { border-top-color: var(--m-border); }

        /* ══════════════════════════════════════════════════════
           PAGINACIÓN — reemplaza la vista Tailwind por defecto
           ══════════════════════════════════════════════════════ */
        .pg-nav { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .8rem; margin-top: 1rem; }
        .pg-list { display: flex; align-items: center; gap: .3rem; list-style: none; margin: 0; padding: 0; }
        .pg-item .pg-link {
            display: flex; align-items: center; justify-content: center; min-width: 34px; height: 34px; padding: 0 .5rem;
            border-radius: 9px; font-size: .82rem; font-weight: 700; color: var(--m-text-2); background: var(--m-surface);
            border: 1.5px solid var(--m-border); text-decoration: none; transition: all .12s ease;
        }
        .pg-item a.pg-link:hover { border-color: var(--m-brand); color: var(--m-brand-text); background: var(--m-brand-soft); }
        .pg-item.active .pg-link { background: var(--m-brand); border-color: var(--m-brand); color: #fff; }
        .pg-item.disabled .pg-link { color: var(--m-muted-2); cursor: not-allowed; background: var(--m-surface-2); }
        .pg-item .pg-dots { border: none; background: transparent; }
        .pg-summary { font-size: .78rem; color: var(--m-muted); }
        body.dark-mode .pg-item .pg-link { background: var(--m-surface); border-color: var(--m-border); color: var(--m-text-2); }
        body.dark-mode .pg-item a.pg-link:hover { border-color: var(--m-brand-text); color: var(--m-brand-text); background: var(--m-surface-2); }
        body.dark-mode .pg-item.active .pg-link { background: var(--m-brand); border-color: var(--m-brand); color: #fff; }
        body.dark-mode .pg-item.disabled .pg-link { background: var(--m-bg); color: var(--m-border-strong); }
        body.dark-mode .pg-summary { color: var(--m-muted); }
        @media (max-width: 576px) { .pg-nav { justify-content: center; text-align: center; } }

        /* Medidor visual de nivel de stock (barra), usado en tarjetas de insumos */
        .stock-gauge { margin: .55rem 0 .8rem; }
        .stock-gauge .sg-track { height: 8px; border-radius: 6px; background: #eef0f3; overflow: hidden; }
        .stock-gauge .sg-fill { height: 100%; border-radius: 6px; transition: width .2s ease; }
        .stock-gauge .sg-fill.ok   { background: var(--m-success); }
        .stock-gauge .sg-fill.bajo { background: var(--m-danger); }
        .stock-gauge .sg-labels { display: flex; justify-content: space-between; font-size: .72rem; color: var(--m-muted); margin-top: .35rem; }
        .stock-gauge .sg-labels strong { color: var(--m-text); }
        body.dark-mode .stock-gauge .sg-track { background: var(--m-border); }
        body.dark-mode .stock-gauge .sg-labels { color: var(--m-muted); }
        body.dark-mode .stock-gauge .sg-labels strong { color: var(--m-text); }

        /* ── Tarjetas y filas que se abren con un toque (data-href) ── */
        [data-href] { cursor: pointer; -webkit-tap-highlight-color: color-mix(in srgb, var(--m-brand) 8%, transparent); }
        .clic-tarjeta { position: relative; transition: transform .14s ease, box-shadow .14s ease, border-color .14s ease, background-color .14s ease !important; }
        .clic-tarjeta:hover { transform: translateY(-3px); box-shadow: 0 10px 26px rgba(26,26,46,.13) !important; }
        .clic-tarjeta:active { transform: translateY(-1px) scale(.992); }
        .clic-tarjeta:focus-visible { outline: 2.5px solid var(--m-brand); outline-offset: 3px; }
        .clic-tarjeta:hover .item-card-title, .clic-tarjeta:hover .item-card-title a, .clic-tarjeta:hover .cat-name a, .clic-tarjeta:hover .pv-nombre { color: var(--m-brand-text) !important; }
        .clic-tarjeta .clic-ver { position: absolute; top: .55rem; right: .55rem; z-index: 3; background: rgba(255,255,255,.95); color: var(--m-brand-text); border-radius: 20px;
            font-size: .7rem; font-weight: 800; padding: .2rem .6rem; box-shadow: 0 2px 8px rgba(0,0,0,.12); opacity: 0; transform: translateY(-3px);
            transition: opacity .14s, transform .14s; pointer-events: none; white-space: nowrap; }
        .clic-tarjeta:hover .clic-ver, .clic-tarjeta:focus-visible .clic-ver { opacity: 1; transform: none; }
        body.dark-mode .clic-tarjeta .clic-ver { background: var(--m-surface-3); color: var(--m-brand-text); }
        @media (hover: none) { .clic-tarjeta .clic-ver { display: none; } }
        .clic-fila { transition: background-color .12s ease, box-shadow .12s ease; }
        .clic-fila:hover { background-color: var(--m-surface-2) !important; box-shadow: inset 3px 0 0 var(--m-brand); }
        .clic-fila:active { background-color: var(--m-brand-soft) !important; }
        .clic-fila:focus-visible { outline: 2px solid var(--m-brand); outline-offset: -2px; }
        body.dark-mode .clic-fila:hover { background-color: var(--m-surface-2) !important; }
        tr.clic-fila:hover > td { background-color: transparent; }
        .clic-fila .clic-chev { color: var(--m-muted-2); transition: color .12s, transform .12s; }
        .clic-fila:hover .clic-chev { color: var(--m-brand-text); transform: translateX(2px); }
    </style>
    @stack('styles')
    @include('partials.tema')
    <script>
        // Cantidades sin ceros de sobra (25.000 → 25, 0.500 → 0.5), igual que App\Support\Cantidad
        window.fmtCant = function (n, dec) {
            var x = Number(n); if (!isFinite(x)) return n;
            return x.toLocaleString('en-US', { maximumFractionDigits: dec === undefined ? 3 : dec });
        };
        // Con unidad y pasando a la más cómoda: 0.5 L → 500 mL, 0.25 kg → 250 g, 1500 mL → 1.5 L
        window.fmtCantU = function (n, u, conSigno) {
            var x = Number(n), un = (u || '').trim(), k = un.toLowerCase(), a = Math.abs(x);
            if (isFinite(x) && a > 0 && a < 1) {
                if (['l','lt','lts','litro','litros'].indexOf(k) >= 0) { x *= 1000; un = 'mL'; }
                else if (['kg','kilo','kilos','kilogramo','kilogramos'].indexOf(k) >= 0) { x *= 1000; un = 'g'; }
            } else if (isFinite(x) && a >= 1000) {
                if (['ml','mililitro','mililitros'].indexOf(k) >= 0) { x /= 1000; un = 'L'; }
                else if (['g','gr','gramo','gramos'].indexOf(k) >= 0) { x /= 1000; un = 'kg'; }
            }
            return ((conSigno && x > 0) ? '+' : '') + fmtCant(x) + (un ? ' ' + un : '');
        };
    </script>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<script>try { if (localStorage.getItem('panaderia_dark_mode') === '1') document.body.classList.add('dark-mode'); } catch (e) {}</script>
{{-- Recordar si el menú quedó contraído (botón ☰) y aplicarlo antes de pintar, sin parpadeo.
     Solo en PC: en celular el menú siempre arranca oculto. --}}
<script>
    try {
        if (window.innerWidth >= 992 && localStorage.getItem('panaderia_menu_mini') === '1') {
            document.body.classList.add('sidebar-collapse');
        }
    } catch (e) {}
</script>
<div class="wrapper">

    <!-- Navbar -->
    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
        <ul class="navbar-nav">
            <li class="nav-item"><a class="nav-link" data-widget="pushmenu" href="#" role="button" title="Mostrar / ocultar menú" aria-label="Mostrar u ocultar el menú"><i class="fas fa-bars"></i></a></li>
        </ul>
        {{-- Dónde estoy: Inicio / sección / pantalla (sale de @section('breadcrumb') de cada vista) --}}
        <ol class="m-migas d-none d-sm-flex" aria-label="Estás en">
            @if(!request()->routeIs('dashboard'))<li><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i></a></li>@endif
            @hasSection('breadcrumb')
                @yield('breadcrumb')
            @else
                <li class="active">@yield('title', 'Inicio')</li>
            @endif
        </ol>
        <ul class="navbar-nav ml-auto">
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle nav-usuario" href="#" data-toggle="dropdown">
                    @include('usuarios.partials._avatar', ['u' => auth()->user(), 'tam' => 30])
                    <span class="nav-usuario-txt">
                        <span class="nu-nombre">{{ auth()->user()->nombre ?? 'Usuario' }}</span>
                        @if(auth()->user()->apodo)<span class="nu-apodo">{{ auth()->user()->apodo }}</span>@endif
                    </span>
                </a>
                <div class="dropdown-menu dropdown-menu-right p-0" style="min-width: 230px; overflow: hidden;">
                    <a href="{{ route('perfil.edit') }}" class="dropdown-item py-2">
                        <i class="fas fa-user-cog mr-2" style="width: 16px;"></i>Mi perfil
                    </a>
                    <div class="dropdown-divider m-0"></div>
                    <div class="dropdown-item d-flex align-items-center justify-content-between py-2" id="darkModeItem" style="cursor: pointer;">
                        <span>
                            <i class="fas fa-moon mr-2" style="width: 16px;"></i>Modo oscuro
                        </span>
                        <label class="dark-switch mb-0">
                            <input type="checkbox" id="darkModeSwitch">
                            <span class="dark-switch-slider"></span>
                        </label>
                    </div>

                    <div class="dropdown-divider m-0"></div>

                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger py-2">
                            <i class="fas fa-sign-out-alt mr-2" style="width: 16px;"></i>Cerrar sesión
                        </button>
                    </form>
                </div>
            </li>
        </ul>
    </nav>

    <!-- Sidebar -->
    {{-- sidebar-no-expand: contraído, el menú NO se despliega al pasar el mouse
         (se ven solo los íconos, con su nombre en una etiqueta). --}}
    <aside class="main-sidebar sidebar-dark-primary elevation-4 sidebar-no-expand">
        <a href="{{ route('dashboard') }}" class="brand-link text-center">
            <img src="{{ \App\Support\Marca::logoUrl() }}" alt="Logo de Muruwasi" class="brand-logo" width="38" height="38">
            <span class="brand-text font-weight-bold">Muruwasi</span>
        </a>
        <div class="sidebar">
            {{-- Ordenar menú: arrastrar y soltar secciones e ítems (como una playlist).
                 Solo para el admin; el orden se guarda en configuraciones ("orden_menu")
                 y se aplica a TODOS los usuarios (MenuController). --}}
            @if(auth()->user()->isAdmin())
            <div class="menu-orden-bar" id="menuOrdenBar">
                <button type="button" class="menu-orden-btn" id="menuOrdenEditar" title="Arrastra secciones e ítems para cambiar el orden del menú de todos los usuarios">
                    <i class="fas fa-sort"></i> Ordenar menú
                </button>
                <div class="menu-orden-edicion">
                    <div class="menu-orden-ayuda"><i class="fas fa-hand-pointer mr-1"></i>Arrastra para ordenar · aplica a todos los usuarios</div>
                    <label class="menu-orden-check" title="Oculta los ítems para mover las secciones más fácil. Clic en un título para abrir o cerrar solo esa sección.">
                        <input type="checkbox" id="menuOrdenCompacto"> Solo títulos
                    </label>
                    <div class="menu-orden-acciones">
                        <button type="button" class="menu-orden-btn menu-orden-btn-ok" id="menuOrdenGuardar"><i class="fas fa-check"></i> Listo</button>
                        <button type="button" class="menu-orden-btn" id="menuOrdenCancelar">Cancelar</button>
                        <button type="button" class="menu-orden-btn" id="menuOrdenReset" title="Volver al orden original del sistema"><i class="fas fa-undo"></i></button>
                    </div>
                </div>
                <div class="menu-orden-estado" id="menuOrdenEstado" role="status" aria-live="polite"></div>
            </div>
            @endif
            <nav class="mt-2">
                <ul class="nav nav-pills nav-sidebar flex-column" role="menu" id="menuLateral">

                    <li class="nav-item" data-menu-id="dashboard">
                        <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-tachometer-alt"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>

@php
                        $yo = auth()->user();
                        // ── Principales: los catálogos del día a día ──
                        $rutaProductos = $yo->hasPermiso('catalogo.productos') ? 'productos.index'
                            : ($yo->hasPermiso('produccion.produccion') ? 'produccion.index' : 'produccion.recetas');
                        $veProductos    = $yo->hasPermiso('catalogo.productos') || $yo->hasModulo('produccion');
                        $veProveedores  = $yo->hasPermiso('compras.proveedores');
                        $veClientes     = $yo->hasModulo('clientes');
                        $veCategorias   = $yo->hasPermiso('catalogo.categorias');
                        $veMateria      = $yo->hasPermiso('inventario.materia_prima');
                        // El conteo físico se abre con el botón de Materia prima; solo sale en el menú si no se tiene esa pantalla
                        $veConteo       = $yo->hasPermiso('inventario.conteo') && !$veMateria;
                        $grupoComercial = $veProductos || $veProveedores || $veClientes;
                        $grupoInsumos   = $veCategorias || $veMateria || $veConteo;
                        // ── Ventas y compras: las operaciones (no estaban en el esquema; se agrupan aparte) ──
                        $veVentas       = $yo->hasModulo('ventas');
                        $veCompras      = $yo->hasPermiso('compras.compras');
                        // Las órdenes automáticas se abren con el botón de Compras; solo salen si no se tiene esa pantalla
                        $veOrdenes      = $yo->hasPermiso('compras.ordenes') && !$veCompras;
                        // ── Movimientos ──
                        $veMovMateria   = $yo->hasPermiso('inventario.movimientos');
                        $veMovProductos = $yo->hasPermiso('inventario.kardex');
                    @endphp

                    @if($grupoComercial || $grupoInsumos)
                    @php $abierta = request()->routeIs('productos.*', 'produccion.*', 'proveedores.*', 'clientes.*', 'categorias.*', 'materia-prima.*', 'conteo-fisico.*'); @endphp
                    <li data-menu-id="sec-principales" class="nav-section {{ $abierta ? 'open' : '' }}">
                        <a href="#" class="nav-header-toggle">
                            <span><i class="fas fa-folder-open sec-icon"></i>Principales</span>
                            <i class="fas fa-chevron-right chevron"></i>
                        </a>
                        <ul class="nav-section-body" data-menu-lista="sec-principales" style="{{ $abierta ? '' : 'display:none;' }}">
                            {{-- Subtítulos de grupo: cambia el texto aquí si prefieres otro nombre --}}
                            @if($grupoComercial)
                            <li class="nav-subtitulo" data-menu-id="sub-comercial" role="presentation">Comercial</li>
                            @endif
                            @if($veProductos)
                            <li class="nav-item" data-menu-id="productos">
                                <a href="{{ route($rutaProductos) }}" class="nav-link {{ request()->routeIs('productos.*', 'produccion.*') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-bread-slice"></i><p>
                                        Productos
                                        @if($stockBajoProductosCount > 0)
                                            <span class="badge badge-danger right">{{ $stockBajoProductosCount }}</span>
                                        @endif
                                    </p>
                                </a>
                            </li>
                            @endif
                            @if($veProveedores)
                            <li class="nav-item" data-menu-id="proveedores">
                                <a href="{{ route('proveedores.index') }}" class="nav-link {{ request()->routeIs('proveedores.*') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-truck"></i><p>Proveedores</p>
                                </a>
                            </li>
                            @endif
                            @if($veClientes)
                            <li class="nav-item" data-menu-id="clientes">
                                <a href="{{ route('clientes.index') }}" class="nav-link {{ request()->routeIs('clientes.*') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-user-friends"></i><p>Clientes</p>
                                </a>
                            </li>
                            @endif
                            @if($grupoInsumos)
                            <li class="nav-subtitulo" data-menu-id="sub-inventario" role="presentation">Inventario</li>
                            @endif
                            @if($veCategorias)
                            <li class="nav-item" data-menu-id="categorias">
                                <a href="{{ route('categorias.index') }}" class="nav-link {{ request()->routeIs('categorias.*') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-tags"></i><p>Categorías</p>
                                </a>
                            </li>
                            @endif
                            @if($veMateria)
                            <li class="nav-item" data-menu-id="materia-prima">
                                <a href="{{ route('materia-prima.index') }}" class="nav-link {{ request()->routeIs('materia-prima.*', 'conteo-fisico.*') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-boxes"></i><p>
                                        Materia prima
                                        @if($stockBajoMateriaPrimaCount > 0)
                                            <span class="badge badge-danger right">{{ $stockBajoMateriaPrimaCount }}</span>
                                        @endif
                                    </p>
                                </a>
                            </li>
                            @endif
                            @if($veConteo)
                            <li class="nav-item" data-menu-id="conteo-fisico">
                                <a href="{{ route('conteo-fisico.index') }}" class="nav-link {{ request()->routeIs('conteo-fisico.*') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-clipboard-check"></i><p>Conteo físico</p>
                                </a>
                            </li>
                            @endif
                        </ul>
                    </li>
                    @endif

                    @if($veVentas || $veCompras || $veOrdenes)
                    @php $abierta = request()->routeIs('ventas.*', 'compras.*', 'ordenes-automaticas.*'); @endphp
                    <li data-menu-id="sec-ventas-compras" class="nav-section {{ $abierta ? 'open' : '' }}">
                        <a href="#" class="nav-header-toggle">
                            {{-- Si Ventas está apagado o sin permiso, la sección se llama "Abastecimiento" --}}
                            <span><i class="fas {{ $veVentas ? 'fa-cash-register' : 'fa-shopping-cart' }} sec-icon"></i>{{ $veVentas ? 'Ventas y compras' : 'Abastecimiento' }}</span>
                            <i class="fas fa-chevron-right chevron"></i>
                        </a>
                        <ul class="nav-section-body" data-menu-lista="sec-ventas-compras" style="{{ $abierta ? '' : 'display:none;' }}">
                            @if($veVentas)
                            <li class="nav-item" data-menu-id="ventas">
                                <a href="{{ route('ventas.index') }}" class="nav-link {{ request()->routeIs('ventas.*') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-cash-register"></i><p>Ventas</p>
                                </a>
                            </li>
                            @endif
                            @if($veCompras)
                            <li class="nav-item" data-menu-id="compras">
                                <a href="{{ route('compras.index') }}" class="nav-link {{ request()->routeIs('compras.*', 'ordenes-automaticas.*') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-shopping-cart"></i><p>Compras</p>
                                </a>
                            </li>
                            @endif
                            @if($veOrdenes)
                            <li class="nav-item" data-menu-id="ordenes-automaticas">
                                <a href="{{ route('ordenes-automaticas.index') }}" class="nav-link {{ request()->routeIs('ordenes-automaticas.*') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-robot"></i><p>Órdenes automáticas</p>
                                </a>
                            </li>
                            @endif
                        </ul>
                    </li>
                    @endif

                    @if($veMovMateria || $veMovProductos)
                    @php $abierta = request()->routeIs('movimientos.*', 'kardex.*'); @endphp
                    <li data-menu-id="sec-movimientos" class="nav-section {{ $abierta ? 'open' : '' }}">
                        <a href="#" class="nav-header-toggle">
                            <span><i class="fas fa-exchange-alt sec-icon"></i>Movimientos</span>
                            <i class="fas fa-chevron-right chevron"></i>
                        </a>
                        <ul class="nav-section-body" data-menu-lista="sec-movimientos" style="{{ $abierta ? '' : 'display:none;' }}">
                            @if($veMovMateria)
                            <li class="nav-item" data-menu-id="movimientos-mp">
                                <a href="{{ route('movimientos.index') }}" class="nav-link {{ request()->routeIs('movimientos.*') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-dolly"></i><p>Movimientos de materia prima</p>
                                </a>
                            </li>
                            @endif
                            @if($veMovProductos)
                            <li class="nav-item" data-menu-id="movimientos-productos">
                                <a href="{{ route('kardex.index') }}" class="nav-link {{ request()->routeIs('kardex.*') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-book-open"></i><p>Movimientos de productos</p>
                                </a>
                            </li>
                            @endif
                        </ul>
                    </li>
                    @endif


                    @if(auth()->user()->hasModulo('reportes'))
                    @php $abierta = request()->routeIs('reportes.*'); @endphp
                    <li data-menu-id="sec-reportes" class="nav-section {{ $abierta ? 'open' : '' }}">
                        <a href="#" class="nav-header-toggle">
                            <span><i class="fas fa-chart-pie sec-icon"></i>Reportes</span>
                            <i class="fas fa-chevron-right chevron"></i>
                        </a>
                        <ul class="nav-section-body" data-menu-lista="sec-reportes" style="{{ $abierta ? '' : 'display:none;' }}">
                            @if(auth()->user()->hasPermiso('reportes.resumen'))
                            <li class="nav-item" data-menu-id="reportes-resumen">
                                <a href="{{ route('reportes.index') }}" class="nav-link {{ request()->routeIs('reportes.index') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-chart-pie"></i><p>Resumen general</p>
                                </a>
                            </li>
                            @endif
                            @if(auth()->user()->hasPermiso('reportes.cierre'))
                            <li class="nav-item" data-menu-id="reportes-cierre">
                                <a href="{{ route('reportes.cierre') }}" class="nav-link {{ request()->routeIs('reportes.cierre*') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-calendar-check"></i><p>Cierre diario</p>
                                </a>
                            </li>
                            @endif
                            @if(auth()->user()->hasPermiso('reportes.stock'))
                            <li class="nav-item" data-menu-id="reportes-stock">
                                <a href="{{ route('reportes.stock') }}" class="nav-link {{ request()->routeIs('reportes.stock*') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-warehouse"></i><p>Reporte de stock</p>
                                </a>
                            </li>
                            @endif
                            @if(auth()->user()->hasPermiso('reportes.kardex'))
                            <li class="nav-item" data-menu-id="reportes-kardex">
                                <a href="{{ route('reportes.kardex') }}" class="nav-link {{ request()->routeIs('reportes.kardex*') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-file-invoice"></i><p>Reporte de kardex</p>
                                </a>
                            </li>
                            @endif
                            @if(auth()->user()->hasPermiso('reportes.mermas'))
                            <li class="nav-item" data-menu-id="reportes-mermas">
                                <a href="{{ route('reportes.mermas') }}" class="nav-link {{ request()->routeIs('reportes.mermas*') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-trash-alt"></i><p>Reporte de mermas</p>
                                </a>
                            </li>
                            @endif
                            @if(auth()->user()->hasPermiso('reportes.compras'))
                            <li class="nav-item" data-menu-id="reportes-compras">
                                <a href="{{ route('reportes.compras') }}" class="nav-link {{ request()->routeIs('reportes.compras*') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-shopping-basket"></i><p>Reporte de compras</p>
                                </a>
                            </li>
                            @endif
                            @if(auth()->user()->hasPermiso('reportes.ventas'))
                            <li class="nav-item" data-menu-id="reportes-ventas">
                                <a href="{{ route('reportes.ventas') }}" class="nav-link {{ request()->routeIs('reportes.ventas*') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-chart-line"></i><p>Reporte de ventas</p>
                                </a>
                            </li>
                            @endif
                        </ul>
                    </li>
                    @endif

                    @if(auth()->user()->isAdmin())
                    @php $abierta = request()->routeIs('usuarios.*', 'actividad.*', 'backups.*'); @endphp
                    <li data-menu-id="sec-seguridad" class="nav-section {{ $abierta ? 'open' : '' }}">
                        <a href="#" class="nav-header-toggle">
                            <span><i class="fas fa-shield-alt sec-icon"></i>Seguridad</span>
                            <i class="fas fa-chevron-right chevron"></i>
                        </a>
                        <ul class="nav-section-body" data-menu-lista="sec-seguridad" style="{{ $abierta ? '' : 'display:none;' }}">
                            <li class="nav-item" data-menu-id="usuarios">
                                <a href="{{ route('usuarios.index') }}" class="nav-link {{ request()->routeIs('usuarios.*', 'actividad.*') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-users"></i><p>Usuarios</p>
                                </a>
                            </li>
                            <li class="nav-item" data-menu-id="respaldos">
                                <a href="{{ route('backups.index') }}" class="nav-link {{ request()->routeIs('backups.*') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-database"></i><p>Respaldos</p>
                                </a>
                            </li>
                        </ul>
                    </li>

                    @php $abierta = request()->routeIs('apariencia.*'); @endphp
                    <li data-menu-id="sec-configuracion" class="nav-section {{ $abierta ? 'open' : '' }}">
                        <a href="#" class="nav-header-toggle">
                            <span><i class="fas fa-cog sec-icon"></i>Configuración</span>
                            <i class="fas fa-chevron-right chevron"></i>
                        </a>
                        <ul class="nav-section-body" data-menu-lista="sec-configuracion" style="{{ $abierta ? '' : 'display:none;' }}">
                            <li class="nav-item" data-menu-id="apariencia">
                                <a href="{{ route('apariencia.index') }}" class="nav-link {{ request()->routeIs('apariencia.*') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-palette"></i><p>Apariencia</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                    @endif

                </ul>
                {{-- Aplica el orden guardado del usuario ANTES de que se pinte la página
                     (script en línea, justo después del menú), así no se ve "saltar". --}}
                <script>
                    window.MenuOrden = (function () {
                        var raiz = document.getElementById('menuLateral');
                        function listas() {
                            var r = [{ id: null, ul: raiz }];
                            raiz.querySelectorAll('[data-menu-lista]').forEach(function (ul) {
                                r.push({ id: ul.getAttribute('data-menu-lista'), ul: ul });
                            });
                            return r;
                        }
                        function hijos(ul) {
                            return Array.prototype.filter.call(ul.children, function (li) { return li.hasAttribute('data-menu-id'); });
                        }
                        // Ordena los <li> de una lista según "ids". Los que no estén en la lista
                        // guardada (p. ej. un módulo nuevo) quedan al final en su orden original.
                        function ordenarLista(ul, ids) {
                            ids = Array.isArray(ids) ? ids : [];
                            hijos(ul).map(function (li) {
                                var i = ids.indexOf(li.getAttribute('data-menu-id'));
                                return { li: li, clave: i >= 0 ? i : ids.length + Number(li.getAttribute('data-orden-base')) };
                            }).sort(function (a, b) { return a.clave - b.clave; })
                              .forEach(function (x) { ul.appendChild(x.li); });
                        }
                        function aplicar(orden) {
                            listas().forEach(function (l) {
                                if (!orden) {
                                    ordenarLista(l.ul, []); // sin orden guardado = orden original
                                } else {
                                    ordenarLista(l.ul, l.id === null ? orden.secciones : (orden.items || {})[l.id]);
                                }
                            });
                        }
                        function leer() {
                            var orden = { secciones: [], items: {} };
                            listas().forEach(function (l) {
                                var ids = hijos(l.ul).map(function (li) { return li.getAttribute('data-menu-id'); });
                                if (l.id === null) orden.secciones = ids; else orden.items[l.id] = ids;
                            });
                            return orden;
                        }
                        // Recordar el orden original (el del código) para poder restablecerlo.
                        listas().forEach(function (l) {
                            hijos(l.ul).forEach(function (li, i) { li.setAttribute('data-orden-base', i); });
                        });
                        var guardado = @json(\App\Models\Configuracion::obtener(\App\Http\Controllers\MenuController::CLAVE));
                        if (guardado) aplicar(guardado);
                        // Las secciones que dejaste abiertas siguen abiertas al cambiar de página
                        try {
                            JSON.parse(localStorage.getItem('panaderia_menu_abiertas') || '[]').forEach(function (id) {
                                var sec = raiz.querySelector('.nav-section[data-menu-id="' + id + '"]');
                                if (!sec) return;
                                sec.classList.add('open');
                                var cuerpo = sec.querySelector('.nav-section-body');
                                if (cuerpo) cuerpo.style.display = '';
                            });
                        } catch (e) {}
                        // El menú queda en la misma posición al cambiar de página (antes volvía
                        // arriba: cada página nueva dibuja el menú desde cero con scroll 0).
                        // Se guarda al elegir un ítem y se aplica aquí, antes de pintar.
                        var lateral = raiz.closest('.main-sidebar');
                        if (lateral) {
                            var CLAVE_SCROLL = 'panaderia_menu_scroll';
                            var guardarScroll = function () {
                                try { sessionStorage.setItem(CLAVE_SCROLL, String(lateral.scrollTop)); } catch (e) {}
                            };
                            var y = null;
                            try { y = sessionStorage.getItem(CLAVE_SCROLL); } catch (e) {}
                            if (y !== null) {
                                lateral.scrollTop = parseInt(y, 10) || 0;
                            } else {
                                var activo = raiz.querySelector('.nav-link.active');
                                if (activo) activo.scrollIntoView({ block: 'nearest' });
                            }
                            raiz.addEventListener('click', function (e) { if (e.target.closest('a[href]')) guardarScroll(); });
                            window.addEventListener('pagehide', guardarScroll);
                        }
                        return { aplicar: aplicar, leer: leer, listas: listas };
                    })();
                </script>
            </nav>
        </div>
    </aside>

    <!-- Content -->
    <div class="content-wrapper">
        <section class="content" style="padding-top: 1.25rem;">
            <div class="container-fluid">

                {{-- Alertas --}}
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
                        <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                    </div>
                @endif
                @if(session('warning'))
                    <div class="alert alert-warning">
                        <i class="fas fa-key mr-2"></i>{{ session('warning') }}
                    </div>
                @endif
                @if(session('clave_temporal'))
                    <div class="alert alert-info clave-temporal">
                        <div><i class="fas fa-key mr-2"></i>Contraseña nueva de <strong>{{ session('clave_temporal.nombre') }}</strong>
                            (usuario <strong>{{ session('clave_temporal.usuario') }}</strong>):</div>
                        <code class="ct-clave">{{ session('clave_temporal.clave') }}</code>
                        <small>Dásela a la persona. Solo se muestra esta vez; anótala en un lugar seguro.</small>
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-triangle mr-2"></i>{{ session('error') }}
                        <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                    </div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-circle mr-2"></i>
                        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                        <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                    </div>
                @endif

                @yield('content')
            </div>
        </section>
    </div>

    <footer class="main-footer text-center text-muted small">
        Sistema de gestión &mdash; Muruwasi &copy; {{ date('Y') }}
    </footer>
</div>

{{-- Modal de confirmación reutilizable: cualquier <form class="js-confirm" data-confirm="mensaje">
     dispara este modal en vez del confirm() nativo del navegador. --}}
<div class="modal fade" id="confirmModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-body text-center pt-4 pb-2">
                <div class="mb-3" style="width:56px;height:56px;border-radius:50%;background:var(--m-danger-soft);display:flex;align-items:center;justify-content:center;margin:0 auto;">
                    <i class="fas fa-exclamation-triangle" style="color:var(--m-danger);font-size:1.4rem;"></i>
                </div>
                <h5 class="font-weight-bold mb-2" id="confirmModalTitle">¿Estás seguro?</h5>
                <p class="text-muted mb-0" id="confirmModalText">Esta acción no se puede deshacer.</p>
            </div>
            <div class="modal-footer border-0 justify-content-center pb-4">
                <button type="button" class="btn btn-light px-4" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger px-4" id="confirmModalAccept">Sí, continuar</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal informativo: para botones "bloqueados" (ej. Eliminar cuando el registro tiene
     historial). En vez de un <button disabled> mudo, el botón queda clickeable con la
     clase "js-blocked" y explica en este modal por qué no se puede hacer la acción. --}}
<div class="modal fade" id="blockedModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-body text-center pt-4 pb-2">
                <div class="mb-3" style="width:56px;height:56px;border-radius:50%;background:var(--m-info-soft);display:flex;align-items:center;justify-content:center;margin:0 auto;">
                    <i class="fas fa-info-circle" style="color: var(--m-info-text);font-size:1.4rem;"></i>
                </div>
                <h5 class="font-weight-bold mb-2" id="blockedModalTitle">No se puede eliminar</h5>
                <p class="text-muted mb-0" id="blockedModalText"></p>
            </div>
            <div class="modal-footer border-0 justify-content-center pb-4">
                <button type="button" class="btn btn-primary px-4" data-dismiss="modal">Entendido</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal de "Ver detalle": se llena por AJAX con el fragmento que devuelve el
     controlador (compras, ventas, clientes, producción), así el usuario ve el
     detalle sin que la página se recargue. Los enlaces llevan la clase "js-ver-detalle". --}}
<div class="modal fade" id="detalleModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="detalleModalTitle">Detalle</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="detalleModalBody">
                <div class="text-center py-5 text-muted"><i class="fas fa-spinner fa-spin fa-2x"></i></div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.6/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>

<script>
    // Buscadores con sugerencias: al hacer clic muestran toda la lista y, mientras
    // se escribe, se va achicando. Elegir una sugerencia busca al instante.
    (function () {
        var cache = {};
        var quitarTildes = function (t) { return (t || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase(); };
        var esc = function (t) { return String(t).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
        // Resalta lo escrito sin importar tildes ni mayúsculas
        var resaltar = function (texto, palabras) {
            var base = quitarTildes(texto), marcas = new Array(texto.length).fill(false);
            palabras.forEach(function (p) { var i = base.indexOf(p); while (p && i >= 0) { for (var k = i; k < i + p.length; k++) marcas[k] = true; i = base.indexOf(p, i + p.length); } });
            var out = '', abierto = false;
            for (var i = 0; i < texto.length; i++) {
                if (marcas[i] && !abierto) { out += '<mark>'; abierto = true; }
                if (!marcas[i] && abierto) { out += '</mark>'; abierto = false; }
                out += esc(texto[i]);
            }
            return out + (abierto ? '</mark>' : '');
        };

        document.querySelectorAll('input[data-sugerencias]').forEach(function (input) {
            var fuente = input.dataset.sugerencias;
            var form = input.form;
            var cont = input.parentElement;
            if (getComputedStyle(cont).position === 'static' || cont.tagName === 'FORM') {
                var w = document.createElement('span'); w.className = 'sug-wrap';
                input.parentNode.insertBefore(w, input); w.appendChild(input); cont = w;
            }
            var lista = document.createElement('div');
            lista.className = 'sug-lista'; lista.setAttribute('role', 'listbox');
            cont.appendChild(lista);
            input.setAttribute('role', 'combobox'); input.setAttribute('aria-autocomplete', 'list');
            var datos = null, visibles = [], activo = -1;

            var destino = input.dataset.sugerenciasValor ? document.querySelector(input.dataset.sugerenciasValor) : null;
            function cargar() {
                if (datos) return Promise.resolve(datos);
                if (input.dataset.sugerenciasLista) {   // lista ya incluida en la página
                    var d = JSON.parse(document.getElementById(input.dataset.sugerenciasLista).textContent);
                    datos = d.map(function (x) { x._b = quitarTildes(x.t + ' ' + (x.s || '') + ' ' + (x.k || '')); return x; });
                    return Promise.resolve(datos);
                }
                if (!cache[fuente]) {
                    cache[fuente] = fetch('{{ url('sugerencias') }}/' + fuente, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                        .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
                        .then(function (d) { return d.map(function (x) { x._b = quitarTildes(x.t + ' ' + (x.s || '') + ' ' + (x.k || '')); return x; }); });
                }
                return cache[fuente].then(function (d) { datos = d; return d; });
            }
            var tocado = false;
            function pintar() {
                var palabras = (destino && !tocado) ? [] : quitarTildes(input.value).split(/\s+/).filter(Boolean);
                visibles = datos.filter(function (x) { return palabras.every(function (p) { return x._b.indexOf(p) >= 0; }); });
                activo = -1;
                var muestra = visibles.slice(0, 80);
                var html = '<div class="sug-cab"><span>' + (palabras.length ? 'Coincidencias' : 'Todos') + '</span><span>' + visibles.length + ' de ' + datos.length + '</span></div>';
                if (!muestra.length) {
                    html += '<div class="sug-vacio"><i class="fas fa-search mr-1"></i>Nada coincide con "' + esc(input.value) + '"</div>';
                } else {
                    html += '<div class="sug-items">' + muestra.map(function (x, i) {
                        return '<div class="sug-item" role="option" data-i="' + i + '"><span class="si-ic"><i class="fas ' + esc(x.i || 'fa-search') + '"></i></span>'
                            + '<span><span class="si-t d-block">' + resaltar(x.t, palabras) + '</span>' + (x.s ? '<span class="si-s">' + resaltar(x.s, palabras) + '</span>' : '') + '</span></div>';
                    }).join('') + '</div>';
                    if (visibles.length > muestra.length) html += '<div class="sug-pie">Sigue escribiendo para ver los demás (' + (visibles.length - muestra.length) + ' más)</div>';
                    else html += '<div class="sug-pie">↑ ↓ para moverte · Enter para buscar · Esc para cerrar</div>';
                }
                lista.innerHTML = html;
                lista.classList.add('abierta');
                input.setAttribute('aria-expanded', 'true');
            }
            function cerrar() { lista.classList.remove('abierta'); input.setAttribute('aria-expanded', 'false'); activo = -1; }
            function marcar(n) {
                var items = lista.querySelectorAll('.sug-item');
                if (!items.length) return;
                activo = (n + items.length) % items.length;
                items.forEach(function (el, i) { el.classList.toggle('activo', i === activo); });
                items[activo].scrollIntoView({ block: 'nearest' });
            }
            function elegir(i) {
                var x = visibles[i]; if (!x) return;
                input.value = x.t; cerrar();
                if (destino) destino.value = x.v;   // el valor real viaja en un campo oculto
                if (form) form.submit();
            }
            function abrir() { cargar().then(pintar).catch(function () { /* sin sugerencias: el buscador sigue funcionando normal */ }); }

            input.addEventListener('focus', function () { if (destino) input.select(); abrir(); });
            input.addEventListener('click', abrir);
            input.addEventListener('input', function () { tocado = true; if (datos) pintar(); else abrir(); });
            input.addEventListener('keydown', function (e) {
                if (!lista.classList.contains('abierta')) { if (e.key === 'ArrowDown') { abrir(); e.preventDefault(); } return; }
                if (e.key === 'ArrowDown') { marcar(activo + 1); e.preventDefault(); }
                else if (e.key === 'ArrowUp') { marcar(activo - 1); e.preventDefault(); }
                else if (e.key === 'Enter' && activo >= 0) { e.preventDefault(); elegir(activo); }
                else if (e.key === 'Enter' && destino) { e.preventDefault(); if (visibles.length === 1) elegir(0); }
                else if (e.key === 'Escape') { cerrar(); }
            });
            lista.addEventListener('mousedown', function (e) {
                var it = e.target.closest('.sug-item'); if (!it) return;
                e.preventDefault(); elegir(+it.dataset.i);
            });
            document.addEventListener('click', function (e) { if (!cont.contains(e.target)) cerrar(); });
            input.addEventListener('blur', function () { setTimeout(cerrar, 150); });
        });
    })();

    // Barra fija abajo: se alinea con el contenido (con o sin menú lateral) y deja espacio
    // para que el pie de página se vea encima de ella al llegar al final.
    (function () {
        var barras = document.querySelectorAll('.barra-fija');
        var cont = document.querySelector('.content-wrapper'), pie = document.querySelector('.main-footer');
        if (!barras.length || !cont) return;
        function ajustar() {
            var r = cont.getBoundingClientRect(), margen = window.innerWidth < 576 ? 8 : 16, alto = 0;
            barras.forEach(function (b) {
                b.style.left = (r.left + margen) + 'px';
                b.style.right = (document.documentElement.clientWidth - r.right + margen) + 'px';
                alto = Math.max(alto, b.offsetHeight);
            });
            // el pie crece por debajo (mismo color) en vez de dejar un hueco gris detrás de la barra
            if (pie) pie.style.setProperty('--barra', alto + 'px'); else cont.style.paddingBottom = alto + 'px';
        }
        ajustar();
        window.addEventListener('resize', ajustar);
        if (window.ResizeObserver) { var ro = new ResizeObserver(ajustar); ro.observe(cont); barras.forEach(function (b) { ro.observe(b); }); }
        document.addEventListener('collapsed.lte.pushmenu', function () { setTimeout(ajustar, 320); });
        document.addEventListener('shown.lte.pushmenu', function () { setTimeout(ajustar, 320); });
        if (window.jQuery) jQuery(document).on('collapsed.lte.pushmenu shown.lte.pushmenu', function () { setTimeout(ajustar, 320); });
    })();

    // Filtros: junta cada etiqueta ("CATEGORÍA") con su lista para que no queden separadas
    document.querySelectorAll('.filter-bar label.fb-label').forEach(function (l) {
        var campo = l.nextElementSibling;
        if (!campo || !/^(SELECT|INPUT)$/.test(campo.tagName) || l.parentElement.classList.contains('fb-par')) return;
        var par = document.createElement('span');
        par.className = 'fb-par';
        l.parentNode.insertBefore(par, l);
        par.appendChild(l); par.appendChild(campo);
    });

    // Menú contraído (botón ☰): recordar el estado y mostrar el nombre de cada ícono
    // en una etiqueta al pasar el mouse (solo en PC y solo con el menú contraído).
    (function () {
        if (typeof $ === 'undefined' || !$.fn.tooltip) return;
        const KEY = 'panaderia_menu_mini';
        const esMini = function () {
            return document.body.classList.contains('sidebar-collapse') && window.innerWidth >= 992;
        };
        // Nombre del ítem = texto del <p> sin el numerito del badge
        function nombre(enlace) {
            const p = enlace.querySelector('p');
            if (!p) return '';
            return Array.prototype.filter.call(p.childNodes, function (n) { return n.nodeType === 3; })
                .map(function (n) { return n.textContent; }).join(' ').replace(/\s+/g, ' ').trim();
        }
        $('#menuLateral .nav-item > .nav-link').each(function () {
            $(this).tooltip({
                title: nombre(this), placement: 'right', trigger: 'hover focus',
                container: 'body', boundary: 'window', template:
                    '<div class="tooltip menu-tip" role="tooltip"><div class="arrow"></div><div class="tooltip-inner"></div></div>',
            });
        }).on('show.bs.tooltip', function (e) {
            if (!esMini()) e.preventDefault(); // con el menú abierto no hace falta etiqueta
        });

        $(document).on('collapsed.lte.pushmenu shown.lte.pushmenu', function (e) {
            $('#menuLateral .nav-link').tooltip('hide');
            if (window.innerWidth >= 992) {
                try { localStorage.setItem(KEY, e.type === 'collapsed' ? '1' : '0'); } catch (err) {}
            }
        });
    })();
</script>
@if(auth()->user()->isAdmin())
{{-- Solo el admin ordena el menú: los demás usuarios no cargan esta librería ni este script --}}
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>

<script>
    // "Ordenar menú": modo edición con arrastrar y soltar (SortableJS).
    //  - Las secciones se ordenan entre sí, y los ítems dentro de su sección.
    //  - "Listo" guarda el orden en la base de datos (por usuario).
    //  - "Cancelar" (o Esc) deshace lo que se movió; el botón ↺ vuelve al orden original.
    (function () {
        const menu      = document.getElementById('menuLateral');
        const btnEditar = document.getElementById('menuOrdenEditar');
        if (!menu || !btnEditar || !window.MenuOrden) return;

        const btnGuardar  = document.getElementById('menuOrdenGuardar');
        const btnCancelar = document.getElementById('menuOrdenCancelar');
        const btnReset    = document.getElementById('menuOrdenReset');
        const estado      = document.getElementById('menuOrdenEstado');
        const csrf        = document.querySelector('meta[name="csrf-token"]').content;
        const URL_ORDEN   = @json(route('menu.orden.guardar'));
        const zonaScroll  = document.querySelector('.main-sidebar') || true;
        const chkCompacto = document.getElementById('menuOrdenCompacto');
        const KEY_COMPACTO = 'panaderia_menu_solo_titulos';
        let recienArrastrado = false;

        function secciones() { return menu.querySelectorAll('.nav-section[data-menu-id]'); }

        // "Solo títulos": pliega o despliega todas las secciones a la vez
        function plegarTodas(plegar) {
            secciones().forEach(function (s) { s.classList.toggle('editar-plegada', plegar); });
            actualizarCheck();
        }
        // El check refleja el estado: marcado si todas están plegadas, a medias si solo algunas
        function actualizarCheck() {
            const total = secciones().length;
            const plegadas = menu.querySelectorAll('.nav-section.editar-plegada').length;
            chkCompacto.checked = total > 0 && plegadas === total;
            chkCompacto.indeterminate = plegadas > 0 && plegadas < total;
        }
        chkCompacto.addEventListener('change', function () {
            plegarTodas(chkCompacto.checked);
            try { localStorage.setItem(KEY_COMPACTO, chkCompacto.checked ? '1' : '0'); } catch (e) {}
        });

        let instancias = [];
        let ordenAntes = null;
        let timerEstado = null;

        function avisar(texto, esError) {
            clearTimeout(timerEstado);
            estado.textContent = texto;
            estado.classList.toggle('error', !!esError);
            if (!esError) timerEstado = setTimeout(function () { estado.textContent = ''; }, 2500);
        }

        function crearSortables() {
            if (instancias.length || typeof Sortable === 'undefined') return;
            // Agarradera visual en cada sección e ítem
            // (los subtítulos de grupo, como "Comercial", quedan fijos: sin agarradera)
            menu.querySelectorAll('[data-menu-id]:not(.nav-subtitulo)').forEach(function (li) {
                const grip = document.createElement('span');
                grip.className = 'menu-grip';
                grip.innerHTML = '<i class="fas fa-grip-vertical"></i>';
                li.insertBefore(grip, li.firstChild);
            });
            window.MenuOrden.listas().forEach(function (l) {
                instancias.push(Sortable.create(l.ul, {
                    group: 'menu-' + (l.id || 'raiz'), // cada lista con su propio grupo: no se mezclan
                    draggable: '[data-menu-id]',
                    // Los subtítulos ("Comercial", "Inventario") no se arrastran
                    filter: '.nav-subtitulo',
                    preventOnFilter: false,
                    // ...y nada se puede poner encima del primer subtítulo de la sección
                    onMove: function (e) {
                        const r = e.related;
                        return !(r && r.classList.contains('nav-subtitulo') && !e.willInsertAfter && r === e.to.firstElementChild);
                    },
                    animation: 150,
                    // Arrastre propio de Sortable (no el nativo del navegador): permite
                    // que el menú haga scroll solo al acercarse al borde y también con
                    // la rueda del mouse mientras se arrastra.
                    forceFallback: true,
                    fallbackOnBody: false, // la copia flotante queda dentro del menú y conserva su estilo
                    fallbackClass: 'menu-arrastrando-clon',
                    fallbackTolerance: 3,
                    scroll: zonaScroll,
                    forceAutoScrollFallback: true,
                    scrollSensitivity: 90, // px desde el borde donde empieza a bajar/subir
                    scrollSpeed: 14,
                    bubbleScroll: true,
                    swapThreshold: 0.65,
                    delay: 150, delayOnTouchOnly: true, // en celular: mantener presionado para arrastrar
                    ghostClass: 'menu-arrastrando-fantasma',
                    disabled: true,
                    onStart: function () { document.body.classList.add('menu-arrastrando'); },
                    onEnd:   function () {
                        document.body.classList.remove('menu-arrastrando');
                        // Al soltar, el navegador puede disparar un "clic" sobre el título:
                        // lo ignoramos para que no se abra/cierre la sección sin querer.
                        recienArrastrado = true;
                        setTimeout(function () { recienArrastrado = false; }, 80);
                    },
                }));
            });
        }

        function modoEdicion(activo) {
            document.body.classList.toggle('menu-editando', activo);
            instancias.forEach(function (s) { s.option('disabled', !activo); });
            if (activo) {
                // Por defecto entra con "Solo títulos" (se recuerda la última elección)
                let soloTitulos = true;
                try { soloTitulos = localStorage.getItem(KEY_COMPACTO) !== '0'; } catch (e) {}
                plegarTodas(soloTitulos);
            } else {
                secciones().forEach(function (s) { s.classList.remove('editar-plegada'); });
            }
        }

        btnEditar.addEventListener('click', function () {
            if (typeof Sortable === 'undefined') {
                avisar('No se pudo cargar la librería para ordenar (¿sin internet?).', true);
                return;
            }
            crearSortables();
            ordenAntes = window.MenuOrden.leer();
            estado.textContent = '';
            modoEdicion(true);
        });

        function cancelar() {
            if (ordenAntes) window.MenuOrden.aplicar(ordenAntes);
            modoEdicion(false);
        }
        btnCancelar.addEventListener('click', cancelar);
        // Si se contrae el menú (☰) a mitad de ordenar, se cancela (la barra no se ve contraída)
        if (typeof $ !== 'undefined') {
            $(document).on('collapsed.lte.pushmenu', function () {
                if (document.body.classList.contains('menu-editando')) cancelar();
            });
        }
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && document.body.classList.contains('menu-editando')) cancelar();
        });

        function enviar(metodo, cuerpo) {
            return fetch(URL_ORDEN, {
                method: metodo,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                body: cuerpo ? JSON.stringify(cuerpo) : null,
            }).then(function (r) {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.json();
            });
        }

        btnGuardar.addEventListener('click', function () {
            btnGuardar.disabled = true;
            enviar('POST', window.MenuOrden.leer())
                .then(function () { modoEdicion(false); avisar('✓ Orden guardado'); })
                .catch(function (err) { avisar('No se pudo guardar (' + err.message + '). Intenta de nuevo.', true); })
                .finally(function () { btnGuardar.disabled = false; });
        });

        btnReset.addEventListener('click', function () {
            btnReset.disabled = true;
            enviar('DELETE')
                .then(function () { window.MenuOrden.aplicar(null); modoEdicion(false); avisar('✓ Orden original restablecido'); })
                .catch(function (err) { avisar('No se pudo restablecer (' + err.message + ').', true); })
                .finally(function () { btnReset.disabled = false; });
        });

        // En modo edición los enlaces no navegan (así un arrastre no abre la página),
        // y un clic en el título de una sección la abre o la cierra para ver sus ítems.
        menu.addEventListener('click', function (e) {
            if (!document.body.classList.contains('menu-editando')) return;
            const enlace = e.target.closest('a');
            if (!enlace) return;
            e.preventDefault();
            e.stopImmediatePropagation();
            if (recienArrastrado) return;
            if (enlace.classList.contains('nav-header-toggle')) {
                enlace.closest('.nav-section').classList.toggle('editar-plegada');
                actualizarCheck();
            }
        }, true);
    })();
</script>
@endif

<script>
    (function () {
        document.querySelectorAll('.nav-header-toggle').forEach(function (toggle) {
            toggle.addEventListener('click', function (e) {
                e.preventDefault();
                const section = this.closest('.nav-section');
                const body = section.querySelector('.nav-section-body');
                const abrir = !section.classList.contains('open');
                section.classList.toggle('open', abrir);
                body.style.display = abrir ? 'block' : 'none';
                // Recordar qué secciones quedaron abiertas (para la próxima página)
                try {
                    const abiertas = Array.prototype.map.call(document.querySelectorAll('#menuLateral .nav-section.open'), function (x) { return x.getAttribute('data-menu-id'); });
                    localStorage.setItem('panaderia_menu_abiertas', JSON.stringify(abiertas));
                } catch (err) {}
            });
        });
    })();
</script>

<script>
    (function () {
        const STORAGE_KEY = 'panaderia_dark_mode';
        const body = document.body;
        const switchInput = document.getElementById('darkModeSwitch');
        const darkItem = document.getElementById('darkModeItem');

        // Aplicar preferencia guardada al cargar la página
        if (localStorage.getItem(STORAGE_KEY) === '1') {
            body.classList.add('dark-mode');
            if (switchInput) switchInput.checked = true;
        }

        function toggleDarkMode() {
            const activo = body.classList.toggle('dark-mode');
            localStorage.setItem(STORAGE_KEY, activo ? '1' : '0');
            if (switchInput) switchInput.checked = activo;
        }

        if (switchInput) {
            switchInput.addEventListener('click', function (e) {
                e.stopPropagation();
            });
            switchInput.addEventListener('change', function (e) {
                const activo = this.checked;
                body.classList.toggle('dark-mode', activo);
                localStorage.setItem(STORAGE_KEY, activo ? '1' : '0');
            });
        }

        // Permitir hacer clic en toda la fila (no solo en el switch) sin cerrar el menú
        if (darkItem) {
            darkItem.addEventListener('click', function (e) {
                if (e.target !== switchInput) {
                    e.preventDefault();
                    e.stopPropagation();
                    toggleDarkMode();
                }
            });
        }
    })();
</script>

<script>
    // Ventanas una encima de otra (por ejemplo, "¿Eliminar?" desde el detalle de una producción):
    // la que se abre último siempre queda ADELANTE, con su propio fondo oscuro, y al cerrarla
    // la de atrás sigue funcionando (scroll y foco).
    (function () {
        if (!window.$) return;
        $(document).on('show.bs.modal', '.modal', function () {
            const abiertas = $('.modal.show').not(this).length;
            const z = 1050 + 20 * abiertas;
            $(this).css('z-index', z);
            setTimeout(function () {
                $('.modal-backdrop').not('.apilado').last().css('z-index', z - 1).addClass('apilado');
            }, 0);
        });
        $(document).on('hidden.bs.modal', '.modal', function () {
            $(this).css('z-index', '');
            if ($('.modal.show').length) $('body').addClass('modal-open');
        });
    })();
</script>

<script>
    // Modal de confirmación reutilizable para formularios de eliminar/desactivar/etc.
    (function () {
        let formPendiente = null;
        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (!form.classList || !form.classList.contains('js-confirm')) return;
            e.preventDefault();
            formPendiente = form;
            document.getElementById('confirmModalTitle').textContent = form.dataset.confirmTitle || '¿Estás seguro?';
            document.getElementById('confirmModalText').textContent = form.dataset.confirm || 'Esta acción no se puede deshacer.';
            $('#confirmModal').modal('show');
        });
        document.getElementById('confirmModalAccept').addEventListener('click', function () {
            $('#confirmModal').modal('hide');
            if (formPendiente) { formPendiente.submit(); formPendiente = null; }
        });
    })();
</script>

<script>
    // Botones "bloqueados" (ej. Eliminar cuando el registro tiene historial): en vez de un
    // <button disabled> que no responde al clic, este botón sí es clickeable y muestra
    // el motivo en el modal informativo.
    (function () {
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.js-blocked');
            if (!btn) return;
            e.preventDefault();
            document.getElementById('blockedModalTitle').textContent = btn.dataset.blockedTitle || 'No se puede realizar esta acción';
            document.getElementById('blockedModalText').textContent = btn.dataset.blockedMessage || '';
            $('#blockedModal').modal('show');
        });
    })();
</script>

<script>
    // "Ver detalle" por AJAX: en vez de navegar a la página de detalle (lo que
    // recarga todo el sitio), interceptamos el clic, pedimos el fragmento por
    // AJAX y lo mostramos en un modal. Si el enlace se abre en pestaña nueva,
    // con clic derecho, o si algo falla, sigue funcionando como enlace normal.
    // Usa fetch() nativo (no depende de que el bundle de Vite/axios haya
    // cargado) para que funcione siempre, incluso si "npm run build" no se
    // ejecutó todavía.
    (function () {
        const modalBody  = document.getElementById('detalleModalBody');
        const modalTitle = document.getElementById('detalleModalTitle');
        const LOADING_HTML = '<div class="text-center py-5 text-muted"><i class="fas fa-spinner fa-spin fa-2x"></i></div>';

        document.addEventListener('click', function (e) {
            const link = e.target.closest('.js-ver-detalle');
            if (!link) return;
            if (e.ctrlKey || e.metaKey || e.shiftKey) return; // dejar que abra en pestaña nueva si el usuario quiere

            e.preventDefault();
            modalTitle.textContent = link.dataset.tituloDetalle || 'Detalle';
            modalBody.innerHTML = LOADING_HTML;
            $('#detalleModal').modal('show');

            fetch(link.href, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html',
                },
                credentials: 'same-origin',
            })
                .then(function (respuesta) {
                    if (!respuesta.ok) throw new Error('HTTP ' + respuesta.status);
                    return respuesta.text();
                })
                .then(function (html) {
                    modalBody.innerHTML = html;
                })
                .catch(function (error) {
                    modalBody.innerHTML = '<div class="alert alert-danger mb-0">No se pudo cargar el detalle (' + error.message + '). Intenta nuevamente.</div>';
                });
        });
    })();
</script>

<script>
    // Imprimir el detalle de una venta/compra/producción de dos formas:
    //  - 'a4': impresión normal, tal cual se ve en pantalla (impresora de oficina).
    //  - 'boleta': fuerza un ancho de página angosto (80mm, como una impresora
    //    térmica de tickets) y compacta el contenido a una sola columna.
    // Está en el layout (no en cada vista) porque el detalle a veces se carga
    // dentro del modal "Ver detalle" vía innerHTML, y las etiquetas <script>
    // inyectadas así no se ejecutan; una función global sí queda disponible.
    window.imprimirDetalle = function (modo) {
        document.documentElement.classList.remove('modo-boleta');
        const estiloPrevio = document.getElementById('boletaPrintStyle');
        if (estiloPrevio) estiloPrevio.remove();

        if (modo === 'boleta') {
            document.documentElement.classList.add('modo-boleta');
            const estilo = document.createElement('style');
            estilo.id = 'boletaPrintStyle';
            estilo.textContent = '@page { size: 80mm auto; margin: 3mm; }';
            document.head.appendChild(estilo);
        }

        window.print();
    };

    window.addEventListener('afterprint', function () {
        document.documentElement.classList.remove('modo-boleta');
        const estilo = document.getElementById('boletaPrintStyle');
        if (estilo) estilo.remove();
    });
</script>

<script>
    // Tarjetas y filas con data-href: se abren tocando cualquier parte (no solo el nombre).
    // Los botones, enlaces, interruptores y formularios de adentro siguen haciendo lo suyo.
    // data-clic=".selector" usa un enlace de adentro (por ejemplo, el que abre el detalle en ventana).
    (function () {
        const INTERNOS = 'a, button, input, select, textarea, label, form, summary, details, [data-toggle], [data-no-clic]';
        function abrir(el, nuevaPestana) {
            const obj = el.dataset.clic ? el.querySelector(el.dataset.clic) : null;
            if (obj && !nuevaPestana) { obj.click(); return; }
            if (nuevaPestana) window.open(el.dataset.href, '_blank'); else location.href = el.dataset.href;
        }
        document.addEventListener('click', function (e) {
            const el = e.target.closest('[data-href]');
            if (!el) return;
            const interno = e.target.closest(INTERNOS);
            if (interno && el.contains(interno) && interno !== el) return;
            if (window.getSelection && String(window.getSelection()).length > 2) return;   // estaba seleccionando texto
            abrir(el, e.ctrlKey || e.metaKey);
        });
        document.addEventListener('auxclick', function (e) {
            const el = e.target.closest('[data-href]');
            if (el && e.button === 1 && !e.target.closest(INTERNOS)) { e.preventDefault(); window.open(el.dataset.href, '_blank'); }
        });
        document.addEventListener('keydown', function (e) {
            const el = e.target.closest && e.target.closest('[data-href]');
            if (el && e.target === el && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); abrir(el, false); }
        });
    })();
</script>
@include('partials.tabla-interactiva')
@include('partials.acciones-bloqueadas')
{{-- ventanas que agregan las pantallas (fuera del contenido, para que se vean encima de todo) --}}
@stack('modals')
@stack('scripts')
</body>
</html>
