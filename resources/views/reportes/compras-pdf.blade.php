@extends('reportes.pdf-base')
@php $C = \App\Support\Cantidad::class; @endphp
@section('titulo', 'Reporte de compras')
@section('subtitulo', 'Periodo: ' . $textoPeriodo . ($idProveedor ? ' · Proveedor: ' . ($proveedores->firstWhere('id', $idProveedor)->nombre ?? '') : ''))
@section('contenido')
@php
    $ver = fn ($c) => ! isset($cols) || in_array($c, $cols, true);
    $despuesGasto = count(array_filter(['promedio', 'minmax', 'primero', 'variacion'], $ver));
@endphp
    @if($ver('resumen'))
    <table class="resumen"><tr>
        <td><div class="lbl">Gastado con IGV (S/)</div><div class="val">{{ number_format($tot['total'], 2) }}</div></td>
        <td><div class="lbl">Sin IGV (S/)</div><div class="val">{{ number_format($tot['subtotal'], 2) }}</div></td>
        <td><div class="lbl">Compras</div><div class="val">{{ $tot['n'] }}</div></td>
        <td><div class="lbl">Promedio por compra</div><div class="val">{{ number_format($tot['promedio'], 2) }}</div></td>
        <td><div class="lbl">Por recibir (S/)</div><div class="val">{{ number_format($tot['pendiente'], 2) }}</div></td>
    </tr></table>
    @endif

    @if($compras->isEmpty())
        <p>No hubo compras en este periodo.</p>
    @else
    @if($ver('sec_proveedor'))
    <div class="seccion">Por proveedor</div>
    <table class="reporte angosta">
        <thead><tr><th>Proveedor</th><th class="num">Compras</th><th class="num">Total (S/)</th><th class="num">% del gasto</th></tr></thead>
        <tbody>@foreach($porProveedor as $p)<tr><td>{{ $p['nombre'] }}</td><td class="num">{{ $p['n'] }}</td><td class="num">{{ number_format($p['total'], 2) }}</td><td class="num">{{ $tot['total'] > 0 ? round($p['total'] / $tot['total'] * 100) : 0 }}%</td></tr>@endforeach</tbody>
        <tfoot><tr><td>Total</td><td class="num">{{ $tot['n'] }}</td><td class="num">{{ number_format($tot['total'], 2) }}</td><td></td></tr></tfoot>
    </table>
    @endif

    @if($ver('sec_insumo'))
    <div class="seccion">Por insumo (precios sin IGV)</div>
    <table class="reporte">
        <thead><tr>
            <th>Insumo</th>
            @if($ver('cantidad'))<th class="num">Comprado</th>@endif
            @if($ver('gasto'))<th class="num">Gasto (S/)</th>@endif
            @if($ver('promedio'))<th class="num">Precio prom.</th>@endif
            @if($ver('minmax'))<th class="num">Mín. – máx.</th>@endif
            @if($ver('primero'))<th class="num">Primero a último</th>@endif
            @if($ver('variacion'))<th class="num">Var.</th>@endif
        </tr></thead>
        <tbody>@foreach($porInsumo as $i)<tr>
            <td>{{ $i['nombre'] }}</td>
            @if($ver('cantidad'))<td class="num">{{ $C::conUnidad($i['cantidad'], $i['unidad']) }}</td>@endif
            @if($ver('gasto'))<td class="num">{{ number_format($i['gasto'], 2) }}</td>@endif
            @if($ver('promedio'))<td class="num">{{ number_format($i['promedio'], 2) }}</td>@endif
            @if($ver('minmax'))<td class="num">{{ number_format($i['min'], 2) }} – {{ number_format($i['max'], 2) }}</td>@endif
            @if($ver('primero'))<td class="num">{{ number_format($i['primero'], 2) }} a {{ number_format($i['ultimo'], 2) }}</td>@endif
            @if($ver('variacion'))<td class="num {{ ($i['variacion'] ?? 0) > 0 ? 'menos' : (($i['variacion'] ?? 0) < 0 ? 'mas' : '') }}">{{ $i['variacion'] !== null ? ($i['variacion'] > 0 ? '+' : '') . $i['variacion'] . '%' : '—' }}</td>@endif
        </tr>@endforeach</tbody>
        @if($ver('gasto'))
        <tfoot><tr><td colspan="{{ $ver('cantidad') ? 2 : 1 }}">Total sin IGV</td><td class="num">{{ number_format($porInsumo->sum('gasto'), 2) }}</td>@if($despuesGasto)<td colspan="{{ $despuesGasto }}"></td>@endif</tr></tfoot>
        @endif
    </table>
    @endif

    @if($ver('sec_lista'))
    <div class="seccion">Lista de compras</div>
    <table class="reporte">
        <thead><tr><th>Compra</th><th>Fecha</th><th>Proveedor</th><th>Factura</th><th>Estado</th><th class="num">Total (S/)</th></tr></thead>
        <tbody>@foreach($compras->sortByDesc('fecha_compra') as $c)<tr>
            <td>{{ $c->codigo }}</td><td>{{ $c->fecha_compra->format('d/m/Y') }}</td><td>{{ $c->proveedor->nombre ?? '—' }}</td><td>{{ $c->numero_doc ?: '—' }}</td>
            <td>{{ $c->estado === 'pendiente' ? 'Por recibir' : 'Recibida' }}</td><td class="num">{{ number_format($c->total, 2) }}</td>
        </tr>@endforeach</tbody>
    </table>
    @endif
    @endif
@endsection
