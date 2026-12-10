{{--
    Plantilla común de todos los reportes en PDF: encabezado con el logo y los datos del reporte,
    resúmenes en cajas, tablas en el azul del sistema y pie con quién lo generó y el número de página.
    Secciones: titulo, subtitulo, contenido (y estilos, si un reporte necesita algo propio).
--}}
@php
    try { $logoPdf = \App\Support\Marca::logoRuta(); } catch (\Throwable $e) { $logoPdf = public_path('img/logo-muruwasi.jpg'); }
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>@yield('titulo')</title>
<style>
    @page { margin: 26px 30px 46px; }
    body { font-family: Helvetica, Arial, sans-serif; color: #1c2140; font-size: 10px; line-height: 1.35; }

    /* Encabezado: logo, nombre de la panadería, título y datos del reporte */
    .encabezado { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
    .encabezado td { vertical-align: middle; padding: 0; }
    .encabezado .logo { width: 52px; }
    .encabezado .logo img { width: 44px; height: 44px; border-radius: 22px; }
    .encabezado .marca { font-size: 9px; color: #9a6a0b; font-weight: bold; }
    .encabezado h1 { font-size: 18px; margin: 1px 0 2px; color: #1b2350; }
    .encabezado .sub { font-size: 9.5px; color: #5f6582; margin: 0; }
    .encabezado .fecha { text-align: right; font-size: 8.5px; color: #5f6582; width: 150px; }
    .encabezado .fecha b { display: block; font-size: 10px; color: #1c2140; }
    .franja { height: 3px; background: #2e3f99; margin: 8px 0 1px; }
    .franja-oro { height: 1.5px; background: #e0a526; margin-bottom: 12px; }

    /* Cajas de resumen */
    .resumen { width: 100%; border-collapse: separate; border-spacing: 5px 0; margin: 0 -5px 12px; }
    .resumen td { background: #f1f3f9; border-radius: 6px; padding: 7px 9px; vertical-align: top; }
    .resumen .lbl, .resumen .caja .lbl { font-size: 8px; color: #5f6582; }
    .resumen .val, .resumen .caja .val { font-size: 13px; font-weight: bold; color: #1b2350; margin-top: 1px; }
    .resumen .caja { background: transparent; padding: 0; }

    /* Títulos de sección */
    .seccion { font-size: 11.5px; font-weight: bold; color: #1b2350; margin: 14px 0 6px; padding-bottom: 3px; border-bottom: 1px solid #dfe3ee; }

    /* Tablas */
    table.reporte { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
    table.reporte.angosta { width: 62%; }
    table.reporte thead th { background: #2e3f99; color: #fff; text-align: left; padding: 6px 7px; font-size: 8.5px; font-weight: bold; }
    table.reporte th.num, table.reporte td.num { text-align: right; white-space: nowrap; }
    table.reporte tbody td { padding: 5px 7px; border-bottom: 1px solid #e6e9f0; font-size: 9px; vertical-align: middle; }
    table.reporte tbody tr:nth-child(even) td { background: #f7f8fb; }
    table.reporte tfoot td { padding: 6px 7px; font-weight: bold; font-size: 9.5px; background: #e8ebf6; color: #1b2350; border-top: 1.5px solid #2e3f99; }
    table.reporte .sub-fila td { background: #fbf6e8 !important; font-style: italic; font-weight: bold; }

    /* Colores que significan algo */
    .mas { color: #2f7350; } .menos { color: #b42318; } .aj { color: #9a6a0b; } .gris { color: #9aa0b5; }
    .badge { display: inline-block; padding: 1.5px 6px; border-radius: 8px; font-size: 7.5px; font-weight: bold; white-space: nowrap; }
    .badge-bad { background: #fbe9e7; color: #b42318; } .badge-ok { background: #e6f2ea; color: #2f7350; } .badge-warn { background: #fbf0d8; color: #9a6a0b; }

    .nota { font-size: 8.5px; color: #5f6582; background: #f1f3f9; padding: 6px 9px; border-radius: 5px; margin: 4px 0 10px; }
    .aclaracion { font-size: 8px; color: #7a7f96; margin: -6px 0 10px; }

    .firmas { width: 100%; margin-top: 40px; }
    .firmas td { width: 50%; text-align: center; font-size: 9px; color: #5f6582; padding-top: 4px; }
    .firmas .linea { border-top: 1px solid #1c2140; width: 65%; margin: 0 auto 4px; }

    /* Pie de página, en todas las hojas */
    .pie { position: fixed; bottom: -30px; left: 0; right: 0; font-size: 7.5px; color: #8a8fa8; border-top: 1px solid #e0e3ec; padding-top: 5px; }
    .pie .pag { float: right; }
    .pie .pag:after { content: "Página " counter(page); }
</style>
@yield('estilos')
</head>
<body>
    <div class="pie">Panadería Muruwasi · Reporte del sistema de gestión de inventario · Generado por {{ auth()->user()->nombre ?? '—' }} el {{ now()->format('d/m/Y \a \l\a\s H:i') }}<span class="pag"></span></div>

    <table class="encabezado"><tr>
        @if(is_file($logoPdf))<td class="logo"><img src="{{ $logoPdf }}" alt=""></td>@endif
        <td>
            <div class="marca">Panadería Muruwasi</div>
            <h1>@yield('titulo')</h1>
            <p class="sub">@yield('subtitulo')</p>
        </td>
        <td class="fecha"><b>{{ now()->locale('es')->translatedFormat('j \d\e F \d\e Y') }}</b>{{ now()->format('H:i') }} h</td>
    </tr></table>
    <div class="franja"></div>
    <div class="franja-oro"></div>

    @yield('contenido')
</body>
</html>
