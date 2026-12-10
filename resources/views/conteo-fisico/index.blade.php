@extends('layouts.app')
@section('title', 'Conteo físico')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('materia-prima.index') }}">Materia prima</a></li> <li class="breadcrumb-item active">Conteo físico</li> @endsection

@include('partials.inv-estilos')

@push('styles')
<style>
    .cf-modos { display: flex; gap: .5rem; flex-wrap: wrap; margin-bottom: 1rem; }
    .cf-modo { display: flex; align-items: center; gap: .6rem; padding: .7rem 1rem; border-radius: 12px; background: var(--m-surface); border: 2px solid var(--m-border); text-decoration: none; color: var(--m-text-2); min-width: 240px; }
    .cf-modo:hover { border-color: var(--m-brand-light); text-decoration: none; color: var(--m-text); }
    .cf-modo.activo { border-color: var(--m-brand); background: var(--m-brand-soft); }
    .cf-modo i { font-size: 1.2rem; color: var(--m-brand-text); }
    .cf-modo b { display: block; color: var(--m-text); }
    .cf-modo small { color: var(--m-muted); }
    body.dark-mode .cf-modo { background: var(--m-surface); border-color: var(--m-border); color: var(--m-muted); }
    body.dark-mode .cf-modo.activo { background: color-mix(in srgb, var(--m-brand) 12%, transparent); border-color: var(--m-brand); }
    body.dark-mode .cf-modo b { color: var(--m-text); }

    .cf-ayuda { display: flex; gap: .8rem; align-items: flex-start; background: #f1f7fd; border: 1px solid #d6e7f7; color: #2c4a66; border-radius: 12px; padding: .8rem 1rem; font-size: .84rem; margin-bottom: 1rem; }
    .cf-ayuda i { color: var(--m-info); font-size: 1.1rem; margin-top: .1rem; }
    body.dark-mode .cf-ayuda { background: var(--m-info-soft); border-color: var(--m-border); color: var(--m-info-text); }

    .cf-barra { display: flex; gap: .7rem; align-items: center; flex-wrap: wrap; margin-bottom: .8rem; }
    .cf-barra .search-box { flex: 1; min-width: 220px; }
    .cf-buscar { position: relative; flex: 1 1 320px; max-width: 460px; }
    .cf-buscar .sug-lista { width: 100%; min-width: 300px; }
    .sug-item.cf-sug-pendientes .si-ic { background: #eef2f7; color: #6c7a89; }
    .sug-item.cf-sug-ok .si-ic { background: var(--m-success-soft); color: var(--m-success-text); }
    .sug-item.cf-sug-dif .si-ic { background: var(--m-danger-soft); color: var(--m-danger-text); }
    .sug-item.activo .si-ic { background: var(--m-brand); color: #fff; }
    .sug-vacio a { font-weight: 700; color: var(--m-brand-text); }
    .cf-fila.cf-destacada { box-shadow: 0 0 0 3px color-mix(in srgb, var(--m-brand) 35%, transparent); transition: box-shadow .3s; }
    .cf-buscar input { padding-right: 2.2rem; }
    .cf-limpiar { position: absolute; right: .45rem; top: 50%; transform: translateY(-50%); border: none; background: var(--m-surface-3); color: var(--m-muted); width: 24px; height: 24px; border-radius: 50%; font-size: .72rem; display: none; cursor: pointer; }
    .cf-buscar.con-texto .cf-limpiar { display: block; }
    .search-box.cf-buscar .cf-limpiar i { position: static; transform: none; color: inherit; font-size: .72rem; }
    .cf-filtros { display: flex; align-items: center; justify-content: space-between; gap: .6rem; flex-wrap: wrap; margin-bottom: .7rem; }
    .cf-filtros .inv-chips { margin: 0; }
    .cf-filtros .inv-chip { cursor: pointer; }
    .cf-filtros .inv-chip b { margin-left: .2rem; opacity: .75; }
    .cf-info { font-size: .8rem; color: var(--m-muted); }
    .cf-n mark { background: #ffe8a3; color: inherit; padding: 0 1px; border-radius: 3px; }
    body.dark-mode .cf-n mark { background: #6b5410; }
    .cf-vacio { text-align: center; padding: 2rem 1rem; color: var(--m-muted); background: var(--m-surface); border-radius: 14px; }
    .cf-vacio > i { font-size: 1.8rem; opacity: .4; display: block; margin-bottom: .5rem; }
    body.dark-mode .cf-vacio { background: var(--m-surface); }
    .cf-ciego { display: flex; align-items: center; gap: .45rem; font-size: .84rem; color: var(--m-muted); cursor: pointer; margin: 0; }

    .cf-fila { display: grid; grid-template-columns: minmax(0, 1.5fr) 150px minmax(240px, 1.3fr) 130px; gap: .9rem; align-items: center; padding: .7rem 1.1rem; border-bottom: 1px solid var(--m-surface-2); }
    .cf-fila:last-child { border-bottom: none; }
    .cf-fila.contado { background: var(--m-surface-2); }
    .cf-fila.mal { background: var(--m-danger-soft); }
    body.dark-mode .cf-fila { border-bottom-color: var(--m-surface-3); }
    body.dark-mode .cf-fila.contado { background: var(--m-surface); }
    .cf-nombre b { color: var(--m-text); }
    .cf-nombre small { display: block; color: var(--m-muted-2); font-size: .74rem; }
    body.dark-mode .cf-nombre b { color: var(--m-text); }
    .cf-sistema { font-size: .82rem; color: var(--m-muted); }
    .cf-sistema b { color: var(--m-text); font-size: .95rem; }
    body.dark-mode .cf-sistema b { color: var(--m-text); }
    .ciego .cf-sistema .cs-valor { filter: blur(6px); user-select: none; }
    .cf-entrada { display: flex; gap: .4rem; align-items: center; }
    .cf-entrada input { width: 120px; text-align: center; font-weight: 800; font-size: 1rem; }
    .cf-entrada select { width: 76px; }
    .cf-entrada .btn-igual { white-space: nowrap; font-size: .74rem; font-weight: 700; }
    .ciego .btn-igual { display: none; }
    .cf-dif { text-align: right; font-weight: 800; font-size: .88rem; }
    .cf-dif small { display: block; font-weight: 600; font-size: .72rem; color: var(--m-muted-2); }
    .cf-dif.ok { color: var(--m-success-text); } .cf-dif.mal { color: var(--m-danger-text); } .cf-dif.vacio { color: var(--m-muted-2); }
    @media (max-width: 991px) {
        .cf-fila { grid-template-columns: 1fr auto; }
        .cf-entrada { grid-column: 1 / -1; }
    }

    /* Pasos y recordatorio */
    .cf-pasos { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .75rem; margin-bottom: .9rem; }
    .cf-paso { display: flex; gap: .7rem; align-items: flex-start; background: var(--m-surface); border: 1px solid var(--m-border); border-radius: 14px; padding: .8rem .95rem; }
    .cf-paso .cp-n { flex: 0 0 30px; height: 30px; border-radius: 50%; display: grid; place-items: center; font-weight: 800; font-size: .85rem; background: var(--m-brand-soft); color: var(--m-brand-text); }
    .cf-paso b { display: block; font-size: .88rem; color: var(--m-text); }
    .cf-paso span { display: block; font-size: .78rem; color: var(--m-muted); line-height: 1.4; }
    .cf-paso a { font-weight: 700; }
    @media (max-width: 767px) { .cf-pasos { grid-template-columns: 1fr; } }
    .cf-aviso { display: flex; gap: .8rem; align-items: center; flex-wrap: wrap; border-radius: 12px; padding: .7rem 1rem; font-size: .85rem; margin-bottom: 1rem; border: 1px solid var(--m-border); background: var(--m-surface); color: var(--m-text-2); }
    .cf-aviso > i { font-size: 1.1rem; }
    .cf-aviso > div { flex: 1 1 220px; min-width: 0; }
    .cf-aviso.al-dia > i { color: var(--m-success-text); }
    .cf-aviso.toca { background: var(--m-warning-soft); border-color: color-mix(in srgb, var(--m-warning) 35%, transparent); }
    .cf-aviso.toca > i { color: var(--m-warning-text); }
    .cf-aviso .ca-per { margin-left: auto; font-weight: 800; }

    /* Revisión de diferencias (después de contar a ciegas) */
    .cf-revision { display: none; gap: .8rem; align-items: center; border-radius: 12px; padding: .8rem 1rem; margin-bottom: .8rem; font-size: .86rem;
                   background: var(--m-info-soft); color: var(--m-info-text); border: 1px solid color-mix(in srgb, var(--m-info) 30%, transparent); }
    .cf-revision.visible { display: flex; }
    .cf-revision > i { font-size: 1.15rem; }
    .ciego .cf-dif.mal, .ciego .cf-dif.ok { color: var(--m-muted); }
    .cf-causa { grid-column: 1 / -1; display: none; gap: .6rem; align-items: center; flex-wrap: wrap; margin-top: -.2rem; }
    .cf-fila.mal .cf-causa { display: flex; }
    .ciego .cf-fila.mal .cf-causa { display: none; }
    .cf-causa label { margin: 0; font-size: .78rem; font-weight: 700; color: var(--m-danger-text); }
    .cf-causa select { width: auto; min-width: 260px; font-size: .8rem; }
    .cf-causa select.falta { border-color: var(--m-warning); }
    .cf-grande { display: block; font-size: .7rem; font-weight: 700; color: var(--m-warning-text); }
    .ciego .cf-grande { display: none; }

    .cf-pie {  z-index: 5; background: var(--m-surface); border-radius: 14px; box-shadow: 0 -6px 22px rgba(0,0,0,.08); padding: .9rem 1.2rem; margin-top: 1rem;
        display: grid; grid-template-columns: auto auto auto minmax(180px, 1fr) auto; gap: 1.2rem; align-items: center; }
    body.dark-mode .cf-pie { background: var(--m-bg); }
    .cf-pie .cp-dato small { display: block; font-size: .66rem; font-weight: 800; color: var(--m-muted); }
    .cf-pie .cp-dato b { font-size: 1.25rem; color: var(--m-text); }
    body.dark-mode .cf-pie .cp-dato b { color: var(--m-text); }
    .cf-pie .cp-dato b.ok { color: var(--m-success-text); } .cf-pie .cp-dato b.mal { color: var(--m-danger-text); }
    .cf-progreso { height: 6px; border-radius: 6px; background: var(--m-surface-3); overflow: hidden; margin-top: .3rem; width: 120px; }
    .cf-progreso span { display: block; height: 100%; background: var(--m-brand); transition: width .2s; }
    @media (max-width: 991px) { .cf-pie { grid-template-columns: repeat(3, 1fr); } .cf-pie .cp-obs, .cf-pie .cp-btn { grid-column: 1 / -1; } }
    @media (max-width: 576px) { .cf-pie { padding: .55rem .8rem; gap: .35rem .6rem; } .cf-pie .cp-dato small { font-size: .58rem; } .cf-pie .cp-dato b { font-size: 1rem; } .cf-pie .cp-obs { grid-column: 1 / 3; } .cf-pie .cp-btn { grid-column: 3; } .cf-pie .cp-btn .btn { padding: .3rem .5rem; font-size: .8rem; white-space: nowrap; } .cf-pie .cp-btn .btn i { display: none; } }
</style>
@endpush

@section('content')
@php $C = \App\Support\Cantidad::class; @endphp
<div class="page-toolbar">
    <div>
        <h2><i class="fas fa-clipboard-check mr-2 text-info"></i>Conteo físico</h2>
        <p>Cuenta lo que hay en el almacén; el sistema compara, corrige el stock y calcula el PER</p>
    </div>
    <div class="toolbar-actions">
        @if(auth()->user()->hasPermiso('inventario.materia_prima'))
            <a href="{{ route('materia-prima.index') }}" class="btn btn-light"><i class="fas fa-arrow-left mr-1"></i>Materia prima</a>
        @endif
        <a href="{{ route('conteo-fisico.hoja', ['modo' => $modo]) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary" title="Lista para imprimir y contar a mano en el almacén"><i class="fas fa-print mr-1"></i>Hoja para contar</a>
        <a href="{{ route('conteo-fisico.historial') }}" class="btn btn-outline-secondary"><i class="fas fa-history mr-1"></i>Historial y PER</a>
    </div>
</div>

<div class="cf-pasos" aria-label="Cómo se hace">
    <div class="cf-paso"><span class="cp-n">1</span><div><b>Cuenta en el almacén</b><span>Usa la <a href="{{ route('conteo-fisico.hoja', ['modo' => $modo]) }}" target="_blank" rel="noopener">hoja para contar</a> o el celular. Mejor sin mirar lo que dice el sistema.</span></div></div>
    <div class="cf-paso"><span class="cp-n">2</span><div><b>Anota lo que contaste</b><span>Escribe la cantidad real de cada insumo. Deja vacío lo que no cuentes hoy.</span></div></div>
    <div class="cf-paso"><span class="cp-n">3</span><div><b>Revisa y guarda</b><span>El sistema muestra lo que no cuadra; di por qué pasó. Corrige el stock y calcula el PER.</span></div></div>
</div>

<div class="cf-modos">
    <a href="{{ route('conteo-fisico.index', ['modo' => 'control']) }}" class="cf-modo {{ $modo === 'control' ? 'activo' : '' }}">
        <i class="fas fa-bullseye"></i>
        <span><b>Insumos de control</b><small>{{ $hayControl ? 'Conteo rápido para el PER' : 'Marca insumos como "de control" en su ficha' }}</small></span>
    </a>
    <a href="{{ route('conteo-fisico.index', ['modo' => 'todos']) }}" class="cf-modo {{ $modo === 'todos' ? 'activo' : '' }}">
        <i class="fas fa-boxes"></i>
        <span><b>Todos los insumos</b><small>Inventario completo del almacén</small></span>
    </a>
</div>

@php $diasRec = \App\Models\ConteoFisico::DIAS_RECOMENDADOS; @endphp
@if($ultimo)
    <div class="cf-aviso {{ $ultimo->dias > $diasRec ? 'toca' : 'al-dia' }}">
        <i class="fas {{ $ultimo->dias > $diasRec ? 'fa-bell' : 'fa-check-circle' }}"></i>
        <div>
            @if($ultimo->dias > $diasRec)<b>Toca hacer el conteo:</b> el último fue hace {{ $ultimo->dias }} días. Se recomienda cada {{ $diasRec }} días para que el PER muestre cómo va.
            @else Último conteo {{ $ultimo->dias === 0 ? 'hoy' : ($ultimo->dias === 1 ? 'ayer' : 'hace ' . $ultimo->dias . ' días') }} ({{ \Carbon\Carbon::parse($ultimo->fecha)->format('d/m H:i') }}). Se recomienda contar cada {{ $diasRec }} días.@endif
        </div>
        <span class="ca-per" title="Insumos con diferencia ÷ insumos contados × 100. 0 % = todo coincide.">PER del último conteo: {{ $ultimo->per }} %</span>
    </div>
@else
    <div class="cf-aviso toca"><i class="fas fa-bell"></i><div><b>Todavía no hay conteos.</b> El primero sirve de punto de partida para medir el PER.</div></div>
@endif

@if($materias->isEmpty())
    <div class="empty-state"><i class="fas fa-clipboard-check"></i><p>No hay insumos para contar en este modo.</p></div>
@else
<form action="{{ route('conteo-fisico.store') }}" method="POST" id="formConteo" class="js-confirm"
      data-confirm-title="¿Guardar el conteo?" data-confirm="">
    @csrf
    <input type="hidden" name="modo" value="{{ $modo }}">

    <div class="cf-barra">
        <div class="search-box cf-buscar">
            <i class="fas fa-search"></i>
            <input type="text" id="cfBuscar" class="form-control" placeholder="Buscar insumo…" autocomplete="off"
                   value="{{ request('q') }}" aria-label="Buscar insumo en la lista">
            <button type="button" id="cfLimpiar" class="cf-limpiar" title="Borrar búsqueda (Esc)" aria-label="Borrar búsqueda"><i class="fas fa-times"></i></button>
        </div>
        <label class="cf-ciego" title="Para contar sin dejarse influir por lo que dice el sistema">
            <input type="checkbox" id="cfCiego" {{ $modo === 'control' ? 'checked' : '' }}> Contar a ciegas (no mostrar lo que dice el sistema hasta revisar)
        </label>
    </div>
    <div class="cf-filtros">
        <div class="inv-chips" role="group" aria-label="Mostrar">
            <button type="button" class="inv-chip activo" data-f="todos">Todos <b data-n="todos"></b></button>
            <button type="button" class="inv-chip" data-f="pendientes">Por contar <b data-n="pendientes"></b></button>
            <button type="button" class="inv-chip" data-f="contados">Contados <b data-n="contados"></b></button>
            <button type="button" class="inv-chip" data-f="dif">Con diferencia <b data-n="dif"></b></button>
        </div>
        <span class="cf-info" id="cfInfo"></span>
    </div>

    <div class="cf-revision" id="cfRevision" role="status">
        <i class="fas fa-search"></i>
        <div id="cfRevisionTxt"></div>
    </div>

    <div class="inv-lista {{ $modo === 'control' ? 'ciego' : '' }}" id="cfLista">
        @foreach($materias as $m)
            @php $u = $m->unidad->abreviatura ?? ''; $sub = \App\Http\Controllers\ProduccionController::subunidad($u); @endphp
            <div class="cf-fila" data-nombre="{{ mb_strtolower($m->nombre) }}" data-id="{{ $m->id }}" data-sistema="{{ $m->stock_actual }}" data-u="{{ $u }}" data-costo="{{ (float) $m->costo_unitario }}">
                <div class="cf-nombre"><b class="cf-n">{{ $m->nombre }}</b><small>{{ $m->es_control ? 'Insumo de control · ' : '' }}S/ {{ number_format($m->costo_unitario, 2) }} por {{ $u }}</small></div>
                <div class="cf-sistema">Sistema: <b class="cs-valor">{{ $C::conUnidad($m->stock_actual, $u) }}</b></div>
                <div class="cf-entrada">
                    <input type="number" name="conteo[{{ $m->id }}][stock_fisico]" class="form-control cf-input" step="any" min="0" placeholder="—"
                           value="{{ old('conteo.' . $m->id . '.stock_fisico') }}" aria-label="Cantidad contada de {{ $m->nombre }}">
                    <select name="conteo[{{ $m->id }}][unidad]" class="form-control cf-unidad" {{ $sub ? '' : 'hidden' }} aria-label="Unidad">
                        <option value="base">{{ $u }}</option>
                        @if($sub)<option value="sub" {{ $m->stock_actual < 1 ? 'selected' : '' }}>{{ $sub }}</option>@endif
                    </select>
                    @if(!$sub)<span class="text-muted small">{{ $u }}</span>@endif
                    <button type="button" class="btn btn-sm btn-light btn-igual" title="Lo contado coincide con el sistema">= Coincide</button>
                </div>
                <div class="cf-dif vacio">—</div>
                <div class="cf-causa">
                    <label for="causa{{ $m->id }}"><i class="fas fa-question-circle mr-1"></i>¿Por qué no cuadra?</label>
                    <select name="conteo[{{ $m->id }}][causa]" id="causa{{ $m->id }}" class="form-control form-control-sm cf-causa-sel">
                        <option value="">— Elige la causa —</option>
                        @foreach(\App\Models\ConteoFisico::CAUSAS as $k => $t)<option value="{{ $k }}" {{ old('conteo.' . $m->id . '.causa') === $k ? 'selected' : '' }}>{{ $t }}</option>@endforeach
                    </select>
                </div>
            </div>
        @endforeach
    </div>

    <div class="cf-vacio" id="cfVacio" hidden>
        <i class="fas fa-search"></i>
        <p>Ningún insumo coincide con «<b id="cfVacioQ"></b>»<span id="cfVacioFiltro"></span>.</p>
        <button type="button" class="btn btn-sm btn-light" id="cfVerTodo">Ver toda la lista</button>
        @if($modo === 'control')
            <a href="{{ route('conteo-fisico.index', ['modo' => 'todos']) }}" class="btn btn-sm btn-outline-secondary" id="cfEnTodos">Buscar en todos los insumos</a>
            <small class="mt-2 text-muted" id="cfEnTodosAviso" style="display:none">Lo que ya contaste aquí se perdería: guarda este conteo primero.</small>
        @endif
    </div>

    <div class="cf-pie barra-fija">
        <div class="cp-dato"><small>Contados</small><b id="pContados">0</b> / {{ $materias->count() }}<div class="cf-progreso"><span id="pBarra" style="width:0"></span></div></div>
        <div class="cp-dato"><small>Con diferencia</small><b id="pDif">0</b></div>
        <div class="cp-dato"><small>PER</small><b id="pPer">—</b></div>
        <div class="cp-obs"><input type="text" name="observacion_general" maxlength="200" class="form-control form-control-sm" placeholder="Nota del conteo (opcional)" value="{{ old('observacion_general') }}"></div>
        <div class="cp-btn"><button type="submit" class="btn btn-primary" id="btnGuardar" disabled><i class="fas fa-save mr-1"></i>Guardar conteo</button></div>
    </div>
</form>
@endif
@endsection

@push('scripts')
<script>
(function () {
    const form = document.getElementById('formConteo');
    if (!form) return;
    const filas = [...document.querySelectorAll('.cf-fila')];
    const $ = id => document.getElementById(id);
    const fmtS = n => 'S/ ' + Math.abs(n).toFixed(2);

    const ciego = () => $('cfCiego').checked;
    const GRANDE = {{ \App\Models\ConteoFisico::DIFERENCIA_GRANDE }};

    function calcular(fila) {
        const inp = fila.querySelector('.cf-input'), sel = fila.querySelector('.cf-unidad'), dif = fila.querySelector('.cf-dif');
        const sistema = parseFloat(fila.dataset.sistema), u = fila.dataset.u, costo = parseFloat(fila.dataset.costo);
        fila.classList.remove('contado', 'mal');
        if (inp.value === '') { dif.className = 'cf-dif vacio'; dif.textContent = '—'; return null; }
        const f = sel && sel.value === 'sub' ? 1000 : 1;
        const d = +((parseFloat(inp.value) || 0) / f - sistema).toFixed(3);
        fila.classList.add('contado');
        // A ciegas no se dice si coincide: se revela al revisar
        if (ciego()) { dif.className = 'cf-dif ok'; dif.innerHTML = '<i class="fas fa-pen mr-1"></i>Anotado'; return d; }
        if (Math.abs(d) < 0.0005) { dif.className = 'cf-dif ok'; dif.innerHTML = '<i class="fas fa-check mr-1"></i>Coincide'; return 0; }
        fila.classList.add('mal');
        dif.className = 'cf-dif mal';
        const grande = sistema > 0 ? Math.abs(d) / sistema >= GRANDE : true;
        dif.innerHTML = (d > 0 ? 'Sobra ' : 'Falta ') + fmtCantU(Math.abs(d), u) + '<small>' + fmtS(d * costo) + '</small>'
            + (grande ? '<span class="cf-grande"><i class="fas fa-redo mr-1"></i>Diferencia grande: vuelve a contarlo</span>' : '');
        return d;
    }

    function resumen() {
        let contados = 0, conDif = 0, sinCausa = 0;
        filas.forEach(fila => {
            const d = calcular(fila);
            const cs = fila.querySelector('.cf-causa-sel');
            if (d !== null) { contados++; if (d !== 0 && Math.abs(d) >= 0.0005) { conDif++; if (cs && !cs.value) sinCausa++; } }
            if (cs) cs.classList.toggle('falta', fila.classList.contains('mal') && !cs.value);
        });
        const per = contados ? Math.round(conDif / contados * 1000) / 10 : null;
        const aCiegas = ciego();
        $('pContados').textContent = contados;
        $('pBarra').style.width = (contados / filas.length * 100) + '%';
        $('pDif').textContent = aCiegas ? '?' : conDif;
        $('pDif').className = aCiegas ? '' : (conDif ? 'mal' : (contados ? 'ok' : ''));
        $('pPer').textContent = aCiegas ? (contados ? 'al revisar' : '—') : (per === null ? '—' : per + ' %');
        $('pPer').className = aCiegas || per === null ? '' : (per === 0 ? 'ok' : 'mal');
        $('btnGuardar').disabled = contados === 0;
        $('btnGuardar').innerHTML = aCiegas ? '<i class="fas fa-search mr-1"></i>Revisar diferencias' : '<i class="fas fa-save mr-1"></i>Guardar conteo';
        form.dataset.confirm = contados === 0 ? '' :
            `Contaste ${contados} insumo(s): ${conDif ? conDif + ' no coinciden y se corregirá su stock' : 'todos coinciden con el sistema'}. PER de este conteo: ${per} %.`
            + (sinCausa ? ` Falta indicar la causa de ${sinCausa} diferencia(s): quedará como "sin causa".` : '');
    }

    // Contar a ciegas: el botón primero revela lo que no cuadra; luego se guarda
    $('btnGuardar').addEventListener('click', e => {
        if (!ciego()) return;
        e.preventDefault(); e.stopImmediatePropagation();
        $('cfCiego').checked = false;
        $('cfLista').classList.remove('ciego');
        resumen();
        const n = filas.filter(f => f.classList.contains('mal')).length;
        $('cfRevisionTxt').innerHTML = n
            ? '<b>' + n + ' insumo' + (n === 1 ? '' : 's') + ' no cuadra' + (n === 1 ? '' : 'n') + '.</b> Revísalos: si la diferencia es grande, vuelve a contarlo. Elige la causa de cada uno y pulsa <b>Guardar conteo</b>.'
            : '<b>Todo lo que contaste coincide con el sistema.</b> Pulsa <b>Guardar conteo</b> para registrarlo.';
        $('cfRevision').classList.add('visible');
        const chip = document.querySelector('.cf-filtros [data-f="' + (n ? 'dif' : 'contados') + '"]');
        if (chip) chip.click();
        $('cfRevision').scrollIntoView({ behavior: 'smooth', block: 'center' });
    }, true);

    filas.forEach(fila => {
        fila.querySelector('.cf-input').addEventListener('input', resumen);
        const sel = fila.querySelector('.cf-unidad'); if (sel) sel.addEventListener('change', resumen);
        fila.querySelector('.btn-igual').addEventListener('click', () => {
            const s = fila.querySelector('.cf-unidad');
            const f = s && s.value === 'sub' ? 1000 : 1;
            fila.querySelector('.cf-input').value = +(parseFloat(fila.dataset.sistema) * f).toFixed(3);
            resumen();
        });
        // Enter pasa al siguiente insumo en vez de enviar el formulario
        fila.querySelector('.cf-input').addEventListener('keydown', e => {
            if (e.key !== 'Enter') return;
            e.preventDefault();
            const sig = filas.slice(filas.indexOf(fila) + 1).find(x => x.style.display !== 'none');
            if (sig) sig.querySelector('.cf-input').focus();
        });
    });

    // ── Búsqueda: sin tildes, varias palabras, resalta lo encontrado y filtra por estado ──
    const norm = t => (t || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
    const esc = t => t.replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    filas.forEach(f => { const b = f.querySelector('.cf-n'); b.dataset.txt = b.textContent; f.dataset.norm = norm(b.dataset.txt); });
    let filtro = 'todos';
    const nombresFiltro = { pendientes: ' entre los que faltan contar', contados: ' entre los contados', dif: ' entre los que tienen diferencia' };

    function resaltar(b, palabras) {
        const txt = b.dataset.txt;
        if (!palabras.length) { b.textContent = txt; return; }
        // marca cada palabra buscada (comparando sin tildes, pero mostrando el texto original)
        const n = norm(txt), marcas = new Array(txt.length).fill(false);
        palabras.forEach(p => { let i = n.indexOf(p); while (i !== -1) { for (let k = i; k < i + p.length; k++) marcas[k] = true; i = n.indexOf(p, i + 1); } });
        let html = '', abierto = false;
        for (let k = 0; k < txt.length; k++) {
            if (marcas[k] && !abierto) { html += '<mark>'; abierto = true; }
            if (!marcas[k] && abierto) { html += '</mark>'; abierto = false; }
            html += esc(txt[k]);
        }
        b.innerHTML = html + (abierto ? '</mark>' : '');
    }

    function estado(f) { return !f.classList.contains('contado') ? 'pendientes' : (f.classList.contains('mal') ? 'dif' : 'ok'); }

    function filtrar(soloCuentas) {
        const q = $('cfBuscar').value;
        const palabras = norm(q).split(/\s+/).filter(Boolean);
        $('cfBuscar').parentElement.classList.toggle('con-texto', q !== '');
        const cuenta = { todos: filas.length, pendientes: 0, contados: 0, dif: 0 };
        let visibles = 0;
        filas.forEach(f => {
            const e = estado(f);
            if (e === 'pendientes') cuenta.pendientes++; else { cuenta.contados++; if (e === 'dif') cuenta.dif++; }
            const pasaTexto = palabras.every(p => f.dataset.norm.includes(p));
            const pasaFiltro = filtro === 'todos' || (filtro === 'pendientes' && e === 'pendientes') || (filtro === 'contados' && e !== 'pendientes') || (filtro === 'dif' && e === 'dif');
            // mientras escribes una cantidad la fila no desaparece; se reordena al cambiar de filtro o buscar
            const ver = soloCuentas === true ? f.style.display !== 'none' : (pasaTexto && pasaFiltro);
            f.style.display = ver ? '' : 'none';
            if (ver) visibles++;
            if (soloCuentas !== true) resaltar(f.querySelector('.cf-n'), ver ? palabras : []);
        });
        document.querySelectorAll('[data-n]').forEach(b => b.textContent = cuenta[b.dataset.n]);
        $('cfInfo').textContent = visibles === filas.length ? filas.length + ' insumos' : 'Mostrando ' + visibles + ' de ' + filas.length;
        $('cfVacio').hidden = visibles > 0;
        $('cfLista').style.display = visibles ? '' : 'none';
        $('cfVacioQ').textContent = q.trim() || '—';
        $('cfVacioQ').parentElement.firstChild.textContent = q.trim() ? 'Ningún insumo coincide con «' : 'No hay insumos ';
        $('cfVacioQ').style.display = q.trim() ? '' : 'none';
        $('cfVacioQ').nextSibling.textContent = q.trim() ? '»' : '';
        $('cfVacioFiltro').textContent = filtro === 'todos' ? '' : nombresFiltro[filtro];
        const enTodos = $('cfEnTodos');
        if (enTodos) {
            enTodos.href = enTodos.href.split('&q=')[0] + (q.trim() ? '&q=' + encodeURIComponent(q.trim()) : '');
            enTodos.style.display = cuenta.contados ? 'none' : '';
            $('cfEnTodosAviso').style.display = cuenta.contados ? 'block' : 'none';
        }
    }

    function primeraVisible() { return filas.find(f => f.style.display !== 'none'); }
    function limpiar() { $('cfBuscar').value = ''; filtrar(); $('cfBuscar').focus(); if (typeof pintarSug === 'function') pintarSug(); }

    // ── Lista desplegable de sugerencias (igual que los demás buscadores del sistema) ──
    // Al hacer clic muestra todos los insumos; mientras escribes se va achicando.
    // Al elegir uno, salta a su fila para escribir lo contado.
    const buscador = $('cfBuscar');
    const sug = document.createElement('div');
    sug.className = 'sug-lista'; sug.setAttribute('role', 'listbox'); sug.id = 'cfSugerencias';
    buscador.parentElement.appendChild(sug);
    buscador.setAttribute('role', 'combobox'); buscador.setAttribute('aria-autocomplete', 'list'); buscador.setAttribute('aria-controls', 'cfSugerencias');
    let sugVis = [], activo = -1;

    function marcarHtml(txt, palabras) {
        const n = norm(txt), marcas = new Array(txt.length).fill(false);
        palabras.forEach(p => { let i = n.indexOf(p); while (p && i !== -1) { for (let k = i; k < i + p.length; k++) marcas[k] = true; i = n.indexOf(p, i + 1); } });
        let html = '', abierto = false;
        for (let k = 0; k < txt.length; k++) {
            if (marcas[k] && !abierto) { html += '<mark>'; abierto = true; }
            if (!marcas[k] && abierto) { html += '</mark>'; abierto = false; }
            html += esc(txt[k]);
        }
        return html + (abierto ? '</mark>' : '');
    }
    function detalleFila(f) {
        const e = estado(f), ciego = $('cfCiego').checked;
        const sistema = ciego ? '' : ' · sistema: ' + f.querySelector('.cs-valor').textContent.trim();
        if (e === 'pendientes') return { ic: 'fa-hourglass-half', t: 'Por contar' + sistema };
        if (e === 'dif') return { ic: 'fa-exclamation', t: 'Contado · ' + f.querySelector('.cf-dif').textContent.trim().replace(/\s+/g, ' ') };
        return { ic: 'fa-check', t: 'Contado · coincide' };
    }
    function pintarSug() {
        const q = buscador.value.trim();
        const palabras = norm(q).split(/\s+/).filter(Boolean);
        sugVis = filas.filter(f => palabras.every(p => f.dataset.norm.includes(p)));
        activo = -1;
        let html = '<div class="sug-cab"><span>' + (palabras.length ? 'Coincidencias' : 'Todos los insumos') + '</span><span>' + sugVis.length + ' de ' + filas.length + '</span></div>';
        if (!sugVis.length) {
            html += '<div class="sug-vacio"><i class="fas fa-search mr-1"></i>Nada coincide con "' + esc(q) + '"'
                + ($('cfEnTodos') && !filas.some(f => f.classList.contains('contado')) ? '<br><a href="' + $('cfEnTodos').href + '">Buscar en todos los insumos</a>' : '') + '</div>';
        } else {
            html += '<div class="sug-items">' + sugVis.slice(0, 80).map((f, i) => {
                const d = detalleFila(f);
                return '<div class="sug-item cf-sug-' + estado(f) + '" role="option" data-i="' + i + '"><span class="si-ic"><i class="fas ' + d.ic + '"></i></span>'
                    + '<span><span class="si-t d-block">' + marcarHtml(f.querySelector('.cf-n').dataset.txt, palabras) + '</span><span class="si-s">' + esc(d.t) + '</span></span></div>';
            }).join('') + '</div><div class="sug-pie">↑ ↓ para moverte · Enter para contarlo · Esc para cerrar</div>';
        }
        sug.innerHTML = html;
        sug.classList.add('abierta');
        buscador.setAttribute('aria-expanded', 'true');
    }
    function cerrarSug() { sug.classList.remove('abierta'); buscador.setAttribute('aria-expanded', 'false'); activo = -1; }
    function moverSug(n) {
        const items = sug.querySelectorAll('.sug-item'); if (!items.length) return;
        activo = (n + items.length) % items.length;
        items.forEach((el, i) => el.classList.toggle('activo', i === activo));
        items[activo].scrollIntoView({ block: 'nearest' });
    }
    function irAFila(f) {
        if (!f) return;
        cerrarSug();
        buscador.value = f.querySelector('.cf-n').dataset.txt;   // deja solo esa fila a la vista
        filtrar();
        f.scrollIntoView({ block: 'center', behavior: 'smooth' });
        const inp = f.querySelector('.cf-input'); inp.focus(); inp.select();
        f.classList.add('cf-destacada'); setTimeout(() => f.classList.remove('cf-destacada'), 1200);
    }

    buscador.addEventListener('input', () => { filtrar(); pintarSug(); });
    buscador.addEventListener('focus', pintarSug);
    buscador.addEventListener('click', pintarSug);
    buscador.addEventListener('blur', () => setTimeout(cerrarSug, 150));
    buscador.addEventListener('keydown', e => {
        const abierta = sug.classList.contains('abierta');
        if (e.key === 'ArrowDown') { e.preventDefault(); if (!abierta) pintarSug(); moverSug(activo + 1); }
        else if (e.key === 'ArrowUp' && abierta) { e.preventDefault(); moverSug(activo - 1); }
        else if (e.key === 'Enter') { e.preventDefault(); irAFila(activo >= 0 ? sugVis[activo] : (sugVis[0] || primeraVisible())); }
        else if (e.key === 'Escape') { if (abierta) cerrarSug(); else limpiar(); }
    });
    sug.addEventListener('mousedown', e => {
        const it = e.target.closest('.sug-item'); if (!it) return;
        e.preventDefault(); irAFila(sugVis[+it.dataset.i]);
    });
    document.addEventListener('click', e => { if (!buscador.parentElement.contains(e.target)) cerrarSug(); });

    $('cfLimpiar').addEventListener('click', limpiar);
    $('cfVerTodo').addEventListener('click', () => {
        filtro = 'todos';
        document.querySelectorAll('.cf-filtros [data-f]').forEach(x => x.classList.toggle('activo', x.dataset.f === 'todos'));
        limpiar();
    });
    document.querySelectorAll('.cf-filtros [data-f]').forEach(b => b.addEventListener('click', () => {
        filtro = b.dataset.f;
        document.querySelectorAll('.cf-filtros [data-f]').forEach(x => x.classList.toggle('activo', x === b));
        filtrar();
    }));
    // "/" lleva al buscador desde cualquier parte (si no estás escribiendo en otro campo)
    document.addEventListener('keydown', e => {
        if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) { e.preventDefault(); $('cfBuscar').focus(); $('cfBuscar').select(); }
    });
    // al terminar de escribir una cantidad con la búsqueda activa, Enter vuelve al buscador
    filas.forEach(fila => fila.querySelector('.cf-input').addEventListener('keydown', e => {
        if (e.key === 'Enter' && $('cfBuscar').value.trim()) { e.stopImmediatePropagation(); e.preventDefault(); $('cfBuscar').focus(); $('cfBuscar').select(); }
    }, true));
    form.addEventListener('input', e => { if (e.target.classList.contains('cf-input')) filtrar(true); });
    form.addEventListener('click', e => { if (e.target.closest('.btn-igual')) setTimeout(() => filtrar(true), 0); });

    $('cfCiego').addEventListener('change', function () { $('cfLista').classList.toggle('ciego', this.checked); resumen(); filtrar(true); });
    form.addEventListener('change', e => { if (e.target.classList.contains('cf-causa-sel')) resumen(); });

    resumen();
    filtrar();
    if ($('cfBuscar').value) $('cfBuscar').focus();
})();
</script>
@endpush
