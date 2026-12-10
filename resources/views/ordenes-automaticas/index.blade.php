@extends('layouts.app')
@section('title', 'Órdenes automáticas')
@section('breadcrumb')
    @if(auth()->user()->hasPermiso('compras.compras'))<li class="breadcrumb-item"><a href="{{ route('compras.index') }}">Compras</a></li>@endif
    <li class="breadcrumb-item active">Órdenes automáticas</li>
@endsection

@include('partials.compras-estilos')

@push('styles')
<style>
    /* ── Cómo funciona (3 pasos) ── */
    .oa-pasos { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .75rem; margin-bottom: 1.1rem; }
    .oa-paso { display: flex; gap: .7rem; align-items: flex-start; background: var(--m-surface); border: 1px solid var(--m-border); border-radius: 14px; padding: .8rem .95rem; }
    .oa-paso .op-n { flex: 0 0 30px; height: 30px; border-radius: 50%; display: grid; place-items: center; font-weight: 800; font-size: .85rem;
                     background: var(--m-brand-soft); color: var(--m-brand-text); }
    .oa-paso b { display: block; font-size: .88rem; color: var(--m-text); }
    .oa-paso span { display: block; font-size: .78rem; color: var(--m-muted); line-height: 1.4; }
    @media (max-width: 767px) { .oa-pasos { grid-template-columns: 1fr; } }

    /* ── Pestañas con su explicación ── */
    .oa-tabs { display: flex; gap: .5rem; flex-wrap: wrap; margin-bottom: .45rem; }
    .oa-tab-desc { font-size: .8rem; color: var(--m-muted); margin-bottom: 1rem; }

    /* ── Cada proveedor = una orden de compra (como un documento) ── */
    .od { background: var(--m-surface); border: 1px solid var(--m-border); border-top: 4px solid var(--m-brand); border-radius: 14px; margin-bottom: 1.25rem;
          box-shadow: 0 6px 22px rgba(20, 24, 50, .06); overflow: hidden; transition: box-shadow .25s; }
    .od.od-sin { border-top-color: var(--m-danger); }
    .od.vacio { display: none; }
    .od-cab { display: flex; align-items: center; gap: .9rem; padding: 1rem 1.2rem .9rem; border-bottom: 1px dashed var(--m-border); flex-wrap: wrap; }
    .od-cab .pv-avatar { width: 46px; height: 46px; font-size: 1rem; }
    .od-prov { flex: 1 1 260px; min-width: 0; }
    .od-tipo { display: block; font-size: .72rem; font-weight: 700; color: var(--m-brand-text); }
    .od-nombre { font-weight: 800; font-size: 1.08rem; color: var(--m-text); line-height: 1.25; }
    .od-meta { display: flex; gap: .3rem 1rem; flex-wrap: wrap; font-size: .76rem; color: var(--m-muted); margin-top: .15rem; }
    .od-meta i { margin-right: .3rem; opacity: .7; }
    .od-fecha { text-align: right; font-size: .8rem; color: var(--m-muted); }
    .od-fecha small { display: block; font-size: .68rem; font-weight: 700; }
    .od-fecha b { display: block; color: var(--m-text); font-size: .9rem; }
    .od-n { display: inline-block; margin-top: .3rem; font-size: .72rem; font-weight: 700; background: var(--m-brand-soft); color: var(--m-brand-text); border-radius: 999px; padding: .1rem .6rem; }

    .oa-fila, .oa-tit { display: grid; grid-template-columns: 22px minmax(190px, 1.3fr) minmax(250px, 1.5fr) 140px 108px 100px 34px; gap: .9rem; align-items: center; padding: .7rem 1.2rem; }
    .oa-tit { padding-top: .5rem; padding-bottom: .5rem; font-size: .7rem; font-weight: 700; color: var(--m-muted); background: var(--m-surface-2); }
    .oa-tit .t-der { text-align: right; }
    .oa-fila { border-top: 1px solid var(--m-surface-2); transition: background .6s; align-items: start; }
    /* Todo arriba en la misma línea: el selector y la cantidad a la misma altura; las notas debajo no los mueven */
    .oa-fila > :first-child { padding-top: .4rem; }
    .oa-fila .of-nombre { padding-top: .1rem; }
    .oa-fila .of-pu, .oa-fila .of-costo { padding-top: .15rem; }
    .oa-fila .of-costo { padding-top: .35rem; }
    .oa-filas > .oa-fila:first-child { border-top: none; }
    .oa-fila.desmarcada { opacity: .5; }
    .oa-fila.se-va { background: var(--m-info-soft); }
    .oa-destino { display: flex; align-items: center; gap: .35rem; min-width: 0; font-size: .74rem; font-weight: 600; color: var(--m-info-text); background: var(--m-info-soft); border-radius: 8px; padding: .25rem .55rem; }
    .oa-destino span { min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .oa-fila input[type=checkbox] { width: 18px; height: 18px; accent-color: var(--m-brand-text); }
    .of-nombre a, .of-nombre b { font-weight: 700; color: var(--m-text); }
    .of-stock { display: flex; align-items: center; gap: .5rem; margin-top: .25rem; }
    .of-stock .sg-track { flex: 0 0 56px; height: 6px; border-radius: 6px; background: var(--m-surface-3); overflow: hidden; }
    .of-stock .sg-fill { height: 100%; border-radius: 6px; background: var(--m-danger); }
    .of-stock small { font-size: .72rem; color: var(--m-muted); line-height: 1.3; }
    .of-stock .urg { font-weight: 700; color: var(--m-muted); }
    .of-stock .urg.text-danger { color: var(--m-danger-text) !important; }
    .of-cant .input-group { flex-wrap: nowrap; }
    .of-cant small { font-size: .7rem; }
    .of-pu { text-align: right; line-height: 1.25; }
    .of-pu b { display: block; color: var(--m-text); font-size: .9rem; }
    .of-pu small { display: block; font-size: .68rem; color: var(--m-muted); }
    .of-costo { text-align: right; font-weight: 800; color: var(--m-text); }
    .oa-prov { font-size: .8rem; }
    /* Debajo del proveedor: a qué compra irá y si otro lo vende más barato, cada cosa en una sola línea */
    .of-prov { display: flex; flex-direction: column; gap: .35rem; min-width: 0; }
    .oa-pista { display: flex; align-items: center; gap: .5rem; font-size: .74rem; line-height: 1.3; min-width: 0; }
    .oa-pista > span { flex: 1 1 auto; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .oa-pista > i { flex: 0 0 auto; }
    .oa-pista .op-txt { flex: 1 1 auto; min-width: 0; display: flex; flex-direction: column; }
    .oa-pista .op-txt span { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .oa-pista .op-txt small { font-size: .7rem; opacity: .85; }
    .oa-pista.ahorro { color: var(--m-success-text); background: var(--m-success-soft); border-radius: 8px; padding: .25rem .3rem .25rem .55rem; }
    .oa-pista.ok { color: var(--m-muted); }
    .oa-pista .btn { flex: 0 0 auto; padding: .1rem .55rem; font-size: .72rem; font-weight: 700; line-height: 1.4; }
    .oa-ya { font-size: .68rem; font-weight: 800; background: var(--m-success-soft); color: var(--m-success-text); border-radius: 10px; padding: .05rem .45rem; margin-left: .3rem; }
    .oa-quitar { width: 32px; height: 32px; padding: 0; display: grid; place-items: center; }

    .od-pie { display: flex; gap: 1.2rem; align-items: flex-end; justify-content: space-between; flex-wrap: wrap; padding: .9rem 1.2rem 1.1rem; border-top: 1px dashed var(--m-border); background: var(--m-surface-2); }
    .od-nota { flex: 1 1 280px; font-size: .78rem; color: var(--m-muted); display: flex; flex-direction: column; align-items: flex-start; gap: .5rem; }
    .od-nota p { margin: 0; max-width: 46ch; }
    .od-totales { display: grid; grid-template-columns: auto auto; gap: .2rem 1.5rem; align-items: center; min-width: 260px; }
    .od-totales > div { display: contents; }
    .od-totales span { font-size: .8rem; color: var(--m-muted); }
    .od-totales b { text-align: right; color: var(--m-text); font-size: .88rem; }
    .od-totales .od-total span { font-weight: 800; color: var(--m-text); font-size: .9rem; padding-top: .35rem; border-top: 1px solid var(--m-border); }
    .od-totales .od-total b { font-size: 1.2rem; color: var(--m-brand-text); padding-top: .35rem; border-top: 1px solid var(--m-border); }
    .od-totales .oa-solo { grid-column: 1 / -1; margin-top: .55rem; }
    .of-mov-et { display: none; font-size: .68rem; font-weight: 700; color: var(--m-muted); margin-bottom: .15rem; }
    @media (max-width: 1199px) {
        .oa-tit { display: none; }
        .oa-fila { grid-template-columns: 22px 1fr 1fr auto; row-gap: .7rem; align-items: start; }
        .oa-fila .of-nombre { grid-column: 2 / 4; }
        .oa-fila .of-x { grid-column: 4; grid-row: 1; }
        .oa-fila .of-prov { grid-column: 2 / -1; }
        .oa-fila .of-cant { grid-column: 2 / -1; }
        .oa-fila .of-pu { grid-column: 2; text-align: left; }
        .oa-fila .of-costo { grid-column: 3 / -1; }
        .of-mov-et { display: block; }
        .od-fecha { text-align: left; }
    }

    /* ── Barra de abajo ── */
    .oa-pie { z-index: 20; background: var(--m-ink-deep); color: #fff; border-radius: 14px; padding: .8rem 1.1rem; display: flex; gap: 1.2rem; align-items: center; flex-wrap: wrap; box-shadow: 0 -4px 20px rgba(0,0,0,.15); }
    .oa-pie b { font-size: 1.1rem; }
    .oa-pie small { opacity: .7; display: block; font-size: .7rem; }
    .oa-pie .btn { margin-left: auto; }
    .oa-pie-det { font-size: .76rem; opacity: .8; flex: 1 1 200px; min-width: 0; }
</style>
@endpush

@section('content')
@php
    $C = \App\Support\Cantidad::class;
    $puedeInsumo = auth()->user()->hasPermiso('inventario.materia_prima');
    $tabs = ['pendiente' => ['Por decidir', 'fa-clock'], 'convertida' => ['Ya son compras', 'fa-check'], 'descartada' => ['Descartadas', 'fa-ban'], 'todas' => ['Todas', 'fa-layer-group']];
    $tabDesc = [
        'pendiente'  => 'Insumos que llegaron a su mínimo y esperan que decidas cuánto pedir y a quién.',
        'convertida' => 'Órdenes que ya se convirtieron en compra. Recíbelas en Compras cuando llegue el pedido.',
        'descartada' => 'Órdenes que decidiste no pedir. Vuelven a aparecer si el stock sigue bajando.',
        'todas'      => 'Todo el historial de órdenes automáticas.',
    ];
@endphp

<div class="page-toolbar">
    <div>
        <h2><i class="fas fa-robot mr-2 text-secondary"></i>Órdenes automáticas</h2>
        <p>Cuando un insumo llega a su stock mínimo, el sistema arma aquí el pedido por ti</p>
    </div>
    <div class="toolbar-actions">
        @if(auth()->user()->hasPermiso('compras.compras'))
            <a href="{{ route('compras.index') }}" class="btn btn-light"><i class="fas fa-arrow-left mr-1"></i>Compras</a>
        @endif
        <form action="{{ route('ordenes-automaticas.generar') }}" method="POST">
            @csrf
            <button class="btn btn-outline-secondary" title="Busca ahora los insumos que llegaron a su mínimo (también se hace solo cada vez que entras)"><i class="fas fa-sync-alt mr-1"></i>Revisar stock ahora</button>
        </form>
    </div>
</div>

@if($nuevas > 0)
    <div class="alert alert-info"><i class="fas fa-bell mr-1"></i>Se detectaron <b>{{ $nuevas }}</b> insumo{{ $nuevas == 1 ? '' : 's' }} que llegaron a su mínimo: ya están en la lista.</div>
@endif

<div class="oa-pasos" aria-label="Cómo funciona">
    <div class="oa-paso"><span class="op-n">1</span><div><b>El sistema detecta</b><span>Cuando un insumo llega a su mínimo, aparece aquí solo, con una cantidad sugerida.</span></div></div>
    <div class="oa-paso"><span class="op-n">2</span><div><b>Tú decides</b><span>Revisa cuánto pedir y a qué proveedor. Si otro lo vende más barato, te lo indica.</span></div></div>
    <div class="oa-paso"><span class="op-n">3</span><div><b>Se crean las compras</b><span>Una compra por proveedor, "por recibir". El stock sube cuando llega el pedido.</span></div></div>
</div>

<div class="inv-chips oa-tabs">
    @foreach($tabs as $clave => [$texto, $icono])
        <a href="{{ route('ordenes-automaticas.index', ['estado' => $clave]) }}" class="inv-chip {{ $estado === $clave ? 'activo' : '' }}">
            <i class="fas {{ $icono }} mr-1"></i>{{ $texto }}
            @if($clave !== 'todas')<b class="ml-1">{{ $conteos[$clave] }}</b>@endif
        </a>
    @endforeach
</div>
<p class="oa-tab-desc">{{ $tabDesc[$estado] ?? '' }}</p>

@if($estado === 'pendiente')
    @if($grupos->isEmpty())
        <div class="empty-state">
            <i class="fas fa-check-circle" style="color: var(--m-success-text);opacity:1"></i>
            <p><b>Todo al día.</b> Ningún insumo está en su mínimo sin compra en camino.</p>
        </div>
    @else
        <form action="{{ route('ordenes-automaticas.convertir-varias') }}" method="POST" id="formOrdenes" class="js-confirm" data-confirm-title="¿Crear las compras?" data-confirm="">
            @csrf
            <div id="oaDocs">
            @foreach($grupos as $idProv => $grupo)
                @php $prov = $grupo->first()->proveedor; $sinProv = !$idProv || !$prov || $prov->estado !== 'activo'; @endphp
                <section class="oa-grupo od {{ $sinProv ? 'od-sin' : '' }}" data-grupo="{{ $sinProv ? 0 : $prov->id }}" aria-label="{{ $sinProv ? 'Insumos sin proveedor' : 'Orden de compra a ' . $prov->nombre }}">
                    @include('ordenes-automaticas._doc-cab', ['p' => $sinProv ? null : $prov])
                    <div class="oa-filas">
                    @foreach($grupo as $o)
                        @php
                            $m = $o->materia; $u = $m->unidad->abreviatura ?? '';
                            $porDia = $consumo[$m->id] ?? null;
                            $dias = $m->diasCobertura($porDia);
                            $repuesto = $m->stock_actual > $m->stock_minimo;
                            $pct = min(100, round($m->stock_actual / max($m->stock_minimo * 2, 0.001) * 100));
                            $pp = ($precios[$m->id] ?? collect())->filter(fn ($x) => $x['activo'] && $proveedores->contains('id', $x['id_proveedor']));
                            $mejor = $pp->sortBy('precio')->first();
                            $barato = $mejor['precio'] ?? null;
                            $elegido = $sinProv ? null : $prov->id;
                        @endphp
                        <div class="oa-fila" data-costo-prom="{{ (float) $m->costo_unitario }}" data-u="{{ $u }}" data-nombre="{{ $m->nombre }}"
                             @if($mejor) data-varios="{{ $pp->count() > 1 ? 1 : 0 }}" data-mejor-id="{{ $mejor['id_proveedor'] }}" data-mejor-precio="{{ $mejor['precio'] }}" data-mejor-nombre="{{ $mejor['nombre'] }}" @endif>
                            <div>
                                <input type="checkbox" name="ordenes[]" value="{{ $o->id }}" class="oa-check" {{ $repuesto || !$elegido ? '' : 'checked' }} {{ $elegido ? '' : 'disabled' }} aria-label="Pedir {{ $m->nombre }}">
                            </div>
                            <div class="of-nombre">
                                @if($puedeInsumo)<a href="{{ route('materia-prima.show', $m) }}#precios">{{ $m->nombre }}</a>@else<b>{{ $m->nombre }}</b>@endif
                                @if($repuesto)<span class="oa-ya">ya se repuso</span>@endif
                                <div class="of-stock">
                                    <div class="sg-track"><div class="sg-fill bajo" style="width: {{ $pct }}%;"></div></div>
                                    <small>Hay <b>{{ $C::conUnidad($m->stock_actual, $u) }}</b> · mín. {{ $C::conUnidad($m->stock_minimo, $u) }} ·
                                        <span class="urg {{ $m->stock_actual <= 0 ? 'text-danger' : ($dias !== null && $dias <= 2 ? 'text-danger' : '') }}">@if($m->stock_actual <= 0) agotado @elseif($dias !== null) alcanza {{ $dias < 1 ? 'menos de 1 día' : $dias . ' día' . ($dias == 1 ? '' : 's') }} @else sin consumo reciente @endif</span>
                                    </small>
                                </div>
                            </div>
                            <div class="of-prov">
                                <span class="of-mov-et">Pedir a</span>
                                <select name="proveedores[{{ $o->id }}]" class="form-control form-control-sm oa-prov" aria-label="Proveedor para {{ $m->nombre }}">
                                    @unless($elegido)<option value="">— Elige a quién pedirlo —</option>@endunless
                                    @if($pp->count())
                                        <optgroup label="Con precio conocido">
                                            @foreach($pp as $x)
                                                @php $pv = $proveedores->firstWhere('id', $x['id_proveedor']); @endphp
                                                <option value="{{ $pv->id }}" data-precio="{{ $x['precio'] }}" data-origen="{{ $x['origen'] }}" data-nombre="{{ $pv->nombre }}" {{ $elegido == $pv->id ? 'selected' : '' }}>
                                                    {{ $pv->nombre }} · S/ {{ number_format($x['precio'], 2) }}/{{ $u }}{{ $x['precio'] == $barato && $pp->count() > 1 ? ' ★ más barato' : '' }}{{ $pv->id == $m->id_proveedor ? ' (principal)' : '' }}
                                                </option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                    <optgroup label="{{ $pp->count() ? 'Sin precio conocido' : 'Proveedores' }}">
                                        @foreach($proveedores as $pv)
                                            @unless($pp->contains('id_proveedor', $pv->id))
                                                <option value="{{ $pv->id }}" data-precio="" data-origen="" data-nombre="{{ $pv->nombre }}" {{ $elegido == $pv->id ? 'selected' : '' }}>
                                                    {{ $pv->nombre }}{{ $pv->id == $m->id_proveedor ? ' (principal)' : '' }}
                                                </option>
                                            @endunless
                                        @endforeach
                                    </optgroup>
                                </select>
                                <div class="oa-pista" hidden></div>
                            </div>
                            <div class="of-cant">
                                <span class="of-mov-et">Cantidad</span>
                                <div class="input-group input-group-sm">
                                    <input type="number" step="any" min="0.001" class="form-control oa-cant" id="cant{{ $o->id }}" name="cantidades[{{ $o->id }}]" value="{{ $o->cantidad_sugerida }}" aria-label="Cantidad de {{ $m->nombre }}">
                                    <div class="input-group-append"><span class="input-group-text">{{ $u }}</span></div>
                                </div>
                                <small class="text-muted oa-queda" data-stock="{{ (float) $m->stock_actual }}" data-u="{{ $u }}"></small>
                            </div>
                            <div class="of-pu"><span class="of-mov-et">Precio unit.</span><b class="oa-pu-n">—</b><small class="oa-pu"></small></div>
                            <div class="of-costo"><span class="of-mov-et">Subtotal</span><span class="oa-sub">S/ 0.00</span></div>
                            <div class="of-x">
                                <button type="submit" form="descartar{{ $o->id }}" class="btn btn-sm btn-light text-muted oa-quitar" title="Descartar: no pedir este insumo por ahora" aria-label="Descartar la orden de {{ $m->nombre }}"><i class="fas fa-times"></i></button>
                            </div>
                        </div>
                    @endforeach
                    </div>
                    @unless($sinProv)
                        @include('ordenes-automaticas._doc-pie', ['p' => $prov])
                    @endunless
                </section>
            @endforeach
            </div>


            <div class="oa-pie barra-fija">
                <div><small>Insumos marcados</small><b id="pMarcadas">0</b></div>
                <div><small>Compras que se crearán</small><b id="pCompras">0</b></div>
                <div><small>Costo estimado (con IGV)</small><b id="pTotal">S/ 0.00</b></div>
                <div class="oa-pie-det" id="pDetalle"></div>
                <button type="submit" class="btn btn-success" id="btnConvertir"><i class="fas fa-shopping-cart mr-1"></i>Crear las compras</button>
            </div>
        </form>


        {{-- Formularios de "descartar" (fuera del formulario principal) --}}
        @foreach($grupos->flatten(1) as $o)
            <form id="descartar{{ $o->id }}" action="{{ route('ordenes-automaticas.descartar', $o) }}" method="POST" class="js-confirm d-none"
                  data-confirm-title="¿Descartar la orden?" data-confirm="No se pedirá {{ $o->materia->nombre }} por ahora. No se volverá a sugerir mientras su stock no siga bajando.">@csrf</form>
        @endforeach
    @endif
@else
    @include('ordenes-automaticas._lista')
@endif
@endsection

@push('scripts')
<script>
(function () {
    const form = document.getElementById('formOrdenes');
    if (!form) return;
    const docs = document.getElementById('oaDocs');
    const soles = n => 'S/ ' + (Math.round(n * 100) / 100).toFixed(2);
    const esc = t => String(t ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    const IGV = 0.18;

    // Precio de la fila según el proveedor elegido: el que ofrece o el que cobró la última vez; si no se sabe, el costo promedio.
    // Debajo del proveedor se avisa si otro lo vende más barato (con un botón para pedírselo a él).
    function precioFila(f) {
        const sel = f.querySelector('.oa-prov'), op = sel.selectedOptions[0];
        const pr = op && op.dataset.precio ? +op.dataset.precio : null;
        f.dataset.costo = pr !== null ? pr : f.dataset.costoProm;
        const de = pr === null ? 'costo promedio' : (op.dataset.origen === 'cotizacion' ? 'precio ofrecido' : 'última compra');
        f.querySelector('.oa-pu-n').textContent = sel.value ? 'S/ ' + (+f.dataset.costo).toFixed(2) : '—';
        f.querySelector('.oa-pu').textContent = sel.value ? 'por ' + f.dataset.u + ' · ' + de : 'elige el proveedor';

        const pista = f.querySelector('.oa-pista'), mid = f.dataset.mejorId;
        if (!pista) return;
        if (!mid || !sel.value) { pista.hidden = true; return; }
        if (sel.value === mid) {
            if (f.dataset.varios !== '1') { pista.hidden = true; return; }
            pista.className = 'oa-pista ok';
            pista.innerHTML = '<span><i class="fas fa-check-circle mr-1"></i>Es el más barato</span>';
            pista.hidden = false; return;
        }
        const mp = +f.dataset.mejorPrecio, ref = pr !== null ? pr : +f.dataset.costoProm;   // sin precio conocido, se compara con el costo promedio
        if (mp < ref) {
            const ahorro = pr !== null ? ' · ahorras S/ ' + (pr - mp).toFixed(2) : '';
            pista.className = 'oa-pista ahorro';
            pista.title = f.dataset.mejorNombre + ' lo vende a S/ ' + mp.toFixed(2) + ' por ' + f.dataset.u + ahorro;
            pista.innerHTML = '<i class="fas fa-piggy-bank"></i><div class="op-txt"><span>Más barato en <b>' + esc(f.dataset.mejorNombre) + '</b></span>'
                + '<small>S/ ' + mp.toFixed(2) + ' por ' + esc(f.dataset.u) + esc(ahorro) + '</small></div>'
                + '<button type="button" class="btn btn-sm btn-success oa-usar" title="Pedírselo a ' + esc(f.dataset.mejorNombre) + '">Cambiar</button>';
            pista.hidden = false;
        } else pista.hidden = true;
    }

    // Al cambiar el proveedor el insumo se queda en su lugar (no salta): solo se marca a qué compra irá.
    function destino(f) {
        const sel = f.querySelector('.oa-prov'), id = sel.value, chk = f.querySelector('.oa-check');
        const vacia = sel.querySelector('option[value=""]');
        if (id && vacia) vacia.remove();
        if (!id) { chk.disabled = true; chk.checked = false; }
        else if (chk.disabled) { chk.disabled = false; chk.checked = true; }
        const aqui = f.closest('.od').dataset.grupo, otro = !!id && id !== aqui;
        let tag = f.querySelector('.oa-destino');
        if (otro && !tag) { tag = document.createElement('span'); tag.className = 'oa-destino'; sel.insertAdjacentElement('afterend', tag); }
        if (tag) {
            tag.hidden = !otro;
            if (otro) { const n = sel.selectedOptions[0].dataset.nombre; tag.title = 'Irá en la compra a ' + n; tag.innerHTML = '<i class="fas fa-share"></i><span>Irá en la compra a <b>' + esc(n) + '</b></span>'; }
        }
        f.classList.toggle('se-va', otro);
    }

    function mensajeWsp(g, filas) {
        const w = g.querySelector('.od-wsp'); if (!w || !w.dataset.wsp) return;
        const hola = w.dataset.contacto ? 'Hola ' + w.dataset.contacto.split(' ')[0] : 'Hola';
        const lineas = filas.map(f => '• ' + f.dataset.nombre + ': ' + fmtCantU(parseFloat(f.querySelector('.oa-cant').value) || 0, f.dataset.u));
        const txt = hola + ', le escribimos de Panadería Muruwasi. Quisiéramos hacer este pedido:\n' + lineas.join('\n') + '\n¿Nos confirma precio y fecha de entrega? Gracias.';
        w.href = 'https://wa.me/' + w.dataset.wsp + '?text=' + encodeURIComponent(txt);
        w.classList.toggle('disabled', !filas.length);
    }

    function pintar() {
        const porProv = {};   // id proveedor => { nombre, filas, sub }
        form.querySelectorAll('.oa-fila').forEach(f => {
            const chk = f.querySelector('.oa-check'), inp = f.querySelector('.oa-cant'), sel = f.querySelector('.oa-prov');
            const cant = parseFloat(inp.value) || 0, s = cant * (+f.dataset.costo || 0);
            f.querySelector('.oa-sub').textContent = soles(s);
            const q = f.querySelector('.oa-queda');
            q.textContent = cant > 0 ? 'quedará ' + fmtCantU(+q.dataset.stock + cant, q.dataset.u) : '';
            const on = chk && chk.checked && !chk.disabled && !!sel.value;
            f.classList.toggle('desmarcada', !on);
            if (on) {
                const d = porProv[sel.value] = porProv[sel.value] || { nombre: sel.selectedOptions[0].dataset.nombre, filas: [], sub: 0 };
                d.filas.push(f); d.sub += s;
            }
        });
        // Cada orden muestra lo que se le pedirá a su proveedor (aunque algún insumo esté en otra orden)
        docs.querySelectorAll('.od').forEach(g => {
            const d = porProv[g.dataset.grupo] || { filas: [], sub: 0 };
            const et = g.querySelector('[data-n-grupo]');
            if (et) et.textContent = g.classList.contains('od-sin')
                ? g.querySelectorAll('.oa-fila:not(.se-va)').length + ' sin proveedor'
                : (d.filas.length ? d.filas.length + ' insumo' + (d.filas.length === 1 ? '' : 's') + ' en esta compra' : 'Nada para pedir');
            const put = (sel, v) => { const e = g.querySelector(sel); if (e) e.textContent = soles(v); };
            put('[data-sub-grupo]', d.sub); put('[data-igv-grupo]', d.sub * IGV); put('[data-total-grupo]', d.sub * (1 + IGV));
            const solo = g.querySelector('.oa-solo'); if (solo) solo.disabled = !d.filas.length;
            mensajeWsp(g, d.filas);
        });
        const lista = Object.values(porProv);
        const marcadas = lista.reduce((a, d) => a + d.filas.length, 0), total = lista.reduce((a, d) => a + d.sub, 0);
        document.getElementById('pMarcadas').textContent = marcadas;
        document.getElementById('pCompras').textContent = lista.length;
        document.getElementById('pTotal').textContent = soles(total * (1 + IGV));
        document.getElementById('pDetalle').textContent = lista.map(d => d.nombre + ' (' + d.filas.length + ')').join(' · ');
        document.getElementById('btnConvertir').disabled = !marcadas;
        form.dataset.confirm = 'Se crearán ' + lista.length + ' compra(s), una por proveedor: ' + lista.map(d => d.nombre + ' (' + d.filas.length + ' insumo' + (d.filas.length === 1 ? '' : 's') + ', ' + soles(d.sub * (1 + IGV)) + ')').join('; ')
            + '. Total: ' + soles(total * (1 + IGV)) + '. Quedan por recibir.';
    }

    form.addEventListener('input', pintar);
    form.addEventListener('change', e => {
        if (e.target.classList.contains('oa-prov')) { const f = e.target.closest('.oa-fila'); precioFila(f); destino(f); }
        pintar();
    });
    form.addEventListener('click', e => {
        const usar = e.target.closest('.oa-usar');
        if (usar) {
            const f = usar.closest('.oa-fila'), sel = f.querySelector('.oa-prov');
            sel.value = f.dataset.mejorId; sel.dispatchEvent(new Event('change', { bubbles: true }));
            return;
        }
        // "Crear esta compra": envía solo lo marcado en esta orden
        const b = e.target.closest('.oa-solo'); if (!b) return;
        const id = b.closest('.od').dataset.grupo;
        form.querySelectorAll('.oa-fila').forEach(f => { if (f.querySelector('.oa-prov').value !== id) f.querySelector('.oa-check').checked = false; });
        pintar();
        if (form.querySelector('.oa-check:checked')) form.requestSubmit ? form.requestSubmit() : form.submit();
    });
    form.querySelectorAll('.oa-fila').forEach(f => { precioFila(f); destino(f); });
    // Las cantidades y proveedores de lo desmarcado no se envían
    form.addEventListener('submit', () => form.querySelectorAll('.oa-fila').forEach(f => {
        const c = f.querySelector('.oa-check'), on = !!(c && c.checked && !c.disabled);
        f.querySelector('.oa-cant').disabled = !on; f.querySelector('.oa-prov').disabled = !on;
    }), true);
    pintar();
})();
</script>
@endpush
