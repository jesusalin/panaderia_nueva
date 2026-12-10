@extends('reportes.pdf-base')
@section('titulo', 'Reporte de stock')
@section('subtitulo', 'Valor del inventario: insumos y productos terminados · ' . $vista)
@section('contenido')
@php
    $cols = $cols ?? \App\Support\Columnas::claves(\App\Http\Controllers\ReportesController::COLUMNAS_STOCK);
    $ver = fn ($c) => in_array($c, $cols, true);
    $antesValorM = 1 + count(array_filter(['referencia', 'stock', 'minimo', 'alcanza', 'costo'], $ver));
    $antesValorP = 1 + count(array_filter(['referencia', 'stock', 'minimo', 'costo'], $ver));
    $despuesValor = count(array_filter(['estado', 'reponer'], $ver));
@endphp
    @if($ver('resumen'))
    @php
        $bajos = $materias->where('nivel', '!=', 'ok')->count() + $productos->where('nivel', '!=', 'ok')->count();
    @endphp
    <table class="resumen"><tr>
        <td width="20%"><div class="lbl">Ítems</div><div class="val">{{ $materias->count() + $productos->count() }}</div></td>
        <td width="20%"><div class="lbl">Necesitan reposición</div><div class="val">{{ $bajos }}</div></td>
        <td width="20%"><div class="lbl">Valor de insumos</div><div class="val">S/ {{ number_format($valorMateria, 2) }}</div></td>
        <td width="20%"><div class="lbl">Valor de productos</div><div class="val">S/ {{ number_format($valorProducto, 2) }}</div></td>
        <td width="20%"><div class="lbl">Valor total</div><div class="val">S/ {{ number_format($valorMateria + $valorProducto, 2) }}</div></td>
    </tr></table>
    @endif

    @if($materias->count() > 0)
    <div class="seccion">Insumos (materia prima)</div>
    <table class="reporte">
        <thead>
            <tr>
                <th>Insumo</th>
                @if($ver('referencia'))<th>Proveedor</th>@endif
                @if($ver('stock'))<th class="num">Stock</th>@endif
                @if($ver('minimo'))<th class="num">Mínimo</th>@endif
                @if($ver('alcanza'))<th class="num">Alcanza</th>@endif
                @if($ver('costo'))<th class="num">Costo unit.</th>@endif
                @if($ver('valor'))<th class="num">Valor total</th>@endif
                @if($ver('estado'))<th>Estado</th>@endif
                @if($ver('reponer'))<th class="num">Reponer</th>@endif
            </tr>
        </thead>
        <tbody>
            @foreach($materias as $m)
            <tr>
                <td>{{ $m->nombre }}</td>
                @if($ver('referencia'))<td>{{ $m->proveedor->nombre ?? '—' }}</td>@endif
                @if($ver('stock'))<td class="num">{{ \App\Support\Cantidad::conUnidad($m->stock_actual, $m->unidad->abreviatura) }}</td>@endif
                @if($ver('minimo'))<td class="num">{{ \App\Support\Cantidad::conUnidad($m->stock_minimo, $m->unidad->abreviatura) }}</td>@endif
                @if($ver('alcanza'))<td class="num">{{ $m->dias === null ? '—' : ($m->dias < 1 ? '< 1 día' : $m->dias . ' d') }}</td>@endif
                @if($ver('costo'))<td class="num">S/ {{ number_format($m->costo_unitario, 2) }}</td>@endif
                @if($ver('valor'))<td class="num">S/ {{ number_format($m->stock_actual * $m->costo_unitario, 2) }}</td>@endif
                @if($ver('estado'))<td>
                    @if($m->nivel === 'agotado')
                        <span class="badge badge-bad">Agotado</span>
                    @elseif($m->nivel === 'bajo')
                        <span class="badge badge-warn">Stock bajo</span>
                    @else
                        <span class="badge badge-ok">Normal</span>
                    @endif
                </td>
                @endif
                @if($ver('reponer'))<td class="num">{{ $m->reponer > 0 ? \App\Support\Cantidad::conUnidad($m->reponer, $m->unidad->abreviatura) : '' }}</td>@endif
            </tr>
            @endforeach
        </tbody>
        @if($ver('valor'))
        <tfoot><tr><td colspan="{{ $antesValorM }}">Total ({{ $materias->count() }} insumos)</td><td class="num">S/ {{ number_format($valorMateria, 2) }}</td>@if($despuesValor)<td colspan="{{ $despuesValor }}"></td>@endif</tr></tfoot>
        @endif
    </table>
    @endif

    @if($productos->count() > 0)
    <div class="seccion">Productos terminados</div>
    <table class="reporte">
        <thead>
            <tr>
                <th>Producto</th>
                @if($ver('referencia'))<th>Categoría</th>@endif
                @if($ver('stock'))<th class="num">Stock</th>@endif
                @if($ver('minimo'))<th class="num">Mínimo</th>@endif
                @if($ver('costo'))<th class="num">Costo unit.</th>@endif
                @if($ver('valor'))<th class="num">Valor total</th>@endif
                @if($ver('estado'))<th>Estado</th>@endif
                @if($ver('reponer'))<th class="num">Reponer</th>@endif
            </tr>
        </thead>
        <tbody>
            @foreach($productos as $p)
            <tr>
                <td>{{ $p->nombre }}</td>
                @if($ver('referencia'))<td>{{ $p->categoria->nombre ?? '—' }}</td>@endif
                @if($ver('stock'))<td class="num">{{ $p->stock_actual }} uds</td>@endif
                @if($ver('minimo'))<td class="num">{{ $p->stock_minimo }}</td>@endif
                @if($ver('costo'))<td class="num">S/ {{ number_format($p->costo_produccion ?? 0, 2) }}</td>@endif
                @if($ver('valor'))<td class="num">S/ {{ number_format($p->stock_actual * ($p->costo_produccion ?? 0), 2) }}</td>@endif
                @if($ver('estado'))<td>
                    @if($p->nivel === 'agotado')
                        <span class="badge badge-bad">Agotado</span>
                    @elseif($p->nivel === 'bajo')
                        <span class="badge badge-warn">Stock bajo</span>
                    @else
                        <span class="badge badge-ok">Normal</span>
                    @endif
                </td>
                @endif
                @if($ver('reponer'))<td class="num">{{ $p->reponer > 0 ? \App\Support\Cantidad::fmt($p->reponer) . ' uds' : '' }}</td>@endif
            </tr>
            @endforeach
        </tbody>
        @if($ver('valor'))
        <tfoot><tr><td colspan="{{ $antesValorP }}">Total ({{ $productos->count() }} productos)</td><td class="num">S/ {{ number_format($valorProducto, 2) }}</td>@if($despuesValor)<td colspan="{{ $despuesValor }}"></td>@endif</tr></tfoot>
        @endif
    </table>
    @endif

@endsection
