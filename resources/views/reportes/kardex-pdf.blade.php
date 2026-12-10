@extends('reportes.pdf-base')
@section('titulo', 'Kardex: ' . $item->nombre)
@section('subtitulo')
Ficha de entradas, salidas y saldo · Periodo:
@if($periodo === 'personalizado'){{ $desde ? $desde->format('d/m/Y') : 'inicio' }} a {{ $hasta ? $hasta->format('d/m/Y') : 'hoy' }}@else{{ \App\Http\Controllers\ReportesController::PERIODOS[$periodo] ?? 'Últimos 30 días' }}@endif
@endsection
@section('contenido')
    @if(! $cuadra || $stockBajo || $filtroTabla)
    <div class="nota">
        @if(! $cuadra)<b class="menos">El kardex no cuadra en este periodo.</b> @endif
        @if($stockBajo)<b class="aj">Este ítem tiene stock bajo.</b> @endif
        @if($filtroTabla)Filtro de la tabla: <b>{{ $filtroTabla }}</b> ({{ $movimientosVista->count() }} de {{ $movimientos->count() }} movimientos).@endif
    </div>
    @endif
@php
    $ver = fn ($c) => ! isset($cols) || in_array($c, $cols, true);
    $antesSaldo = 1 + count(array_filter(['tipo', 'motivo', 'entrada', 'salida'], $ver));
    $despuesSaldo = count(array_filter(['usuario', 'detalle'], $ver));
    $totalCols = $antesSaldo + ($ver('saldo') ? 1 : 0) + $despuesSaldo;
@endphp
    @if($ver('resumen'))
    <table class="resumen"><tr>
        <td width="25%"><div class="lbl">Saldo inicial</div><div class="val">{{ \App\Support\Cantidad::conUnidad($saldoInicial, $unidad) }}</div></td>
        <td width="25%"><div class="lbl">Entradas</div><div class="val mas">+{{ \App\Support\Cantidad::conUnidad($totalEntradas, $unidad) }}</div></td>
        <td width="25%"><div class="lbl">Salidas</div><div class="val menos">-{{ \App\Support\Cantidad::conUnidad($totalSalidas, $unidad) }}</div></td>
        <td width="25%"><div class="lbl">Saldo actual</div><div class="val">{{ \App\Support\Cantidad::conUnidad($item->stock_actual, $unidad) }}</div></td>
    </tr></table>
    @endif

    <table class="reporte">
        <thead>
            <tr>
                <th>Fecha</th>
                @if($ver('tipo'))<th>Tipo</th>@endif
                @if($ver('motivo'))<th>Motivo</th>@endif
                @if($ver('entrada'))<th class="num">Entrada</th>@endif
                @if($ver('salida'))<th class="num">Salida</th>@endif
                @if($ver('saldo'))<th class="num">Saldo</th>@endif
                @if($ver('usuario'))<th>Usuario</th>@endif
                @if($ver('detalle'))<th>Detalle</th>@endif
            </tr>
        </thead>
        <tbody>
            @if($movimientosVista->isNotEmpty())
            <tr class="sub-fila">
                @if($ver('saldo'))
                <td colspan="{{ $antesSaldo }}">Saldo inicial</td>
                <td class="num">{{ \App\Support\Cantidad::conUnidad($saldoInicial, $unidad) }}</td>
                @if($despuesSaldo)<td colspan="{{ $despuesSaldo }}"></td>@endif
                @else
                <td colspan="{{ $totalCols }}">Saldo inicial: {{ \App\Support\Cantidad::conUnidad($saldoInicial, $unidad) }}</td>
                @endif
            </tr>
            @endif
            @forelse($movimientosVista as $mov)
            <tr>
                <td>{{ $mov->created_at->format('d/m/Y H:i') }}</td>
                @if($ver('tipo'))<td><span class=\"{{ $mov->entrada > 0 ? 'mas' : ($mov->salida > 0 ? 'menos' : '') }}\">{{ $mov->tipo_txt }}</span></td>@endif
                @if($ver('motivo'))<td>{{ $mov->motivo_txt }}</td>@endif
                @if($ver('entrada'))<td class="num">{{ $mov->entrada > 0 ? \App\Support\Cantidad::conUnidad($mov->entrada, $unidad) : '' }}</td>@endif
                @if($ver('salida'))<td class="num">{{ $mov->salida > 0 ? \App\Support\Cantidad::conUnidad($mov->salida, $unidad) : '' }}</td>@endif
                @if($ver('saldo'))<td class="num">{{ \App\Support\Cantidad::conUnidad($mov->stock_despues, $unidad) }}</td>@endif
                @if($ver('usuario'))<td>{{ $mov->usuario_txt }}</td>@endif
                @if($ver('detalle'))<td style="font-size:8.5px;color:#5f6582;">{{ $mov->observacion }}</td>@endif
            </tr>
            @empty
            <tr><td colspan="{{ $totalCols }}" style="text-align:center;color:#8a8fa8;">{{ $filtroTabla ? 'Ningún movimiento coincide con el filtro' : 'Sin movimientos en el periodo seleccionado' }}</td></tr>
            @endforelse
        </tbody>
    </table>

@endsection
