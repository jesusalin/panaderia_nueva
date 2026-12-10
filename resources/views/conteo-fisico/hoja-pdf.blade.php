{{-- Hoja para contar a mano en el almacén. Sin el stock del sistema, para contar a ciegas. --}}
@extends('reportes.pdf-base')
@section('titulo', $titulo)
@section('subtitulo', $materias->count() . ' insumos · anota lo que hay de verdad, luego pásalo al sistema en Conteo físico')
@section('estilos')
<style>
    .datos td { padding: 0 10px 8px 0; font-size: 10px; color: #444; }
    .datos .linea { display: inline-block; border-bottom: 1px solid #888; width: 170px; height: 12px; }
    table.hoja td { height: 26px; }
    table.hoja td.caja { border: 1px solid #b9bfd3; background: #fff; }
    table.hoja td.num, table.hoja th.num { color: #9aa0b5; text-align: center; width: 22px; }
    .ayuda { margin-top: 10px; font-size: 9px; color: #666; }
</style>
@endsection
@section('contenido')
    <table class="datos"><tr>
        <td>Fecha: <span class="linea"></span></td>
        <td>Contó: <span class="linea"></span></td>
        <td>Hora de inicio: <span class="linea" style="width:80px"></span></td>
    </tr></table>

    <table class="reporte hoja">
        <thead><tr>
            <th class="num">#</th>
            <th>Insumo</th>
            <th>Unidad</th>
            @if($conSistema)<th style="text-align:right">Sistema</th>@endif
            <th style="width: 120px">Cantidad contada</th>
            <th style="width: 190px">Nota (si algo se ve raro)</th>
        </tr></thead>
        <tbody>
        @foreach($materias as $i => $m)
            @php $u = $m->unidad->abreviatura ?? ''; $sub = \App\Http\Controllers\ProduccionController::subunidad($u); @endphp
            <tr>
                <td class="num">{{ $i + 1 }}</td>
                <td><b>{{ $m->nombre }}</b></td>
                <td>{{ $u }}{{ $sub ? ' o ' . $sub : '' }}</td>
                @if($conSistema)<td style="text-align:right">{{ \App\Support\Cantidad::conUnidad($m->stock_actual, $u) }}</td>@endif
                <td class="caja"></td>
                <td class="caja"></td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <p class="ayuda">
        Cuenta todo lo que está en el almacén, incluso lo abierto. Si un saco está empezado, pésalo.
        @unless($conSistema)Esta hoja no trae lo que dice el sistema, para que el conteo sea a ciegas y el PER salga real.@endunless
    </p>
@endsection
