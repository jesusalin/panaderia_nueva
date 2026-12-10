@extends('layouts.app')
@section('title', 'Historial de conteos')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('materia-prima.index') }}">Materia prima</a></li>
    <li class="breadcrumb-item"><a href="{{ route('conteo-fisico.index') }}">Conteo físico</a></li>
    <li class="breadcrumb-item active">Historial</li>
@endsection

@push('styles')
<style>
    .cf-exact-badge {
        display: inline-flex; align-items: center; justify-content: center; min-width: 52px; padding: .25rem .5rem;
        border-radius: 8px; font-weight: 800; font-size: .85rem;
    }
    .cf-exact-badge.good { background: var(--m-success-soft); color: var(--m-success-text); }
    .cf-exact-badge.mid  { background: var(--m-warning-soft); color: var(--m-warning-text); }
    .cf-exact-badge.bad  { background: var(--m-danger-soft); color: var(--m-danger-text); }
    body.dark-mode .cf-exact-badge.good { color: var(--m-success-text); }
    body.dark-mode .cf-exact-badge.mid  { color: var(--m-warning-text); }
    body.dark-mode .cf-exact-badge.bad  { color: var(--m-danger-text); }

    /* Pestañas (mismo patrón que Órdenes automáticas) */
    .oa-tabs { display: flex; gap: .5rem; margin-bottom: 1.2rem; flex-wrap: wrap; }
    .oa-tab {
        display: flex; align-items: center; gap: .45rem; padding: .5rem 1rem; border-radius: 24px;
        background: var(--m-surface); border: 1.5px solid var(--m-border); color: var(--m-muted); font-weight: 700; font-size: .83rem; text-decoration: none;
        transition: all .12s;
    }
    .oa-tab:hover { border-color: var(--m-brand-light); color: var(--m-brand-text); text-decoration: none; }
    .oa-tab.active { background: var(--m-brand); border-color: var(--m-brand); color: #fff; }
    .oa-tab .oa-count { background: rgba(0,0,0,.12); border-radius: 10px; padding: 0 .45rem; font-size: .74rem; min-width: 20px; text-align: center; }
    .oa-tab.active .oa-count { background: rgba(255,255,255,.25); }
    body.dark-mode .oa-tab { background: var(--m-surface); border-color: var(--m-border); color: var(--m-muted); }
    body.dark-mode .oa-tab:hover { border-color: var(--m-brand); color: var(--m-brand-text); }
    body.dark-mode .oa-tab.active { background: var(--m-brand); border-color: var(--m-brand); color: #fff; }

    #cfHistorialContainer { transition: opacity .15s ease; }
    .cf-tendencia { background: var(--m-surface); border-radius: 14px; box-shadow: 0 2px 12px rgba(0,0,0,.05); padding: 1rem 1.25rem; margin-bottom: 1.1rem; }
    body.dark-mode .cf-tendencia { background: var(--m-surface); }
    .ct-tit { display: flex; justify-content: space-between; flex-wrap: wrap; gap: .4rem; margin-bottom: .6rem; font-size: .85rem; }
    .ct-tit span { color: var(--m-muted); font-size: .78rem; }
    .ct-barras { display: flex; align-items: flex-end; gap: .6rem; height: 120px; }
    .ct-b { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; height: 100%; }
    .ct-barra { width: 100%; max-width: 46px; border-radius: 6px 6px 0 0; }
    .ct-barra.good { background: var(--m-success); } .ct-barra.mid { background: var(--m-maiz); } .ct-barra.bad { background: var(--m-danger); }
    .ct-v { font-size: .72rem; font-weight: 800; color: var(--m-text-2); margin-bottom: .2rem; }
    .ct-b em { font-style: normal; font-size: .66rem; color: var(--m-muted-2); margin-top: .2rem; }
    body.dark-mode .ct-v { color: var(--m-text-2); }
    #cfHistorialContainer.cargando { opacity: .4; pointer-events: none; }
    .cf-causas .cc-fila { display: grid; grid-template-columns: minmax(180px, 260px) 1fr 90px; gap: .8rem; align-items: center; padding: .3rem 0; font-size: .84rem; }
    .cf-causas .cc-nom { color: var(--m-text); font-weight: 600; }
    .cf-causas .cc-barra { height: 10px; border-radius: 10px; background: var(--m-surface-3); overflow: hidden; }
    .cf-causas .cc-barra span { display: block; height: 100%; background: var(--m-danger); border-radius: 10px; }
    .cf-causas .cc-barra span.sin { background: var(--m-muted-2); }
    .cf-causas .cc-n { text-align: right; font-weight: 800; color: var(--m-text); }
    .cf-causas .cc-n small { font-weight: 500; color: var(--m-muted); }
    .cf-causas .cc-nota { margin: .5rem 0 0; font-size: .78rem; color: var(--m-muted); }
    @media (max-width: 575px) { .cf-causas .cc-fila { grid-template-columns: 1fr 70px; } .cf-causas .cc-barra { grid-column: 1 / -1; grid-row: 2; } }
</style>
@endpush

@section('content')

<div class="page-toolbar">
    <div>
        <h2><i class="fas fa-history mr-2 text-info"></i>Historial de conteos físicos</h2>
        <p>Cada conteo y su PER (insumos con diferencia ÷ insumos contados × 100; 0 % es lo ideal)</p>
    </div>
    <div class="toolbar-actions">
        <a href="{{ route('conteo-fisico.index') }}" class="btn btn-light">
            <i class="fas fa-arrow-left mr-1"></i>Regresar
        </a>
    </div>
</div>

@if($tendencia->count() >= 2)
@php $maxPer = max(10, $tendencia->max('per')); @endphp
<div class="cf-tendencia">
    <div class="ct-tit"><b>Tendencia del PER</b><span>últimos {{ $tendencia->count() }} conteos · más bajo es mejor</span></div>
    <div class="ct-barras">
        @foreach($tendencia as $t)
            <div class="ct-b" title="{{ $t['fecha']->format('d/m H:i') }}: PER {{ $t['per'] }} %">
                <span class="ct-v">{{ $t['per'] }}%</span>
                <span class="ct-barra {{ $t['per'] <= 10 ? 'good' : ($t['per'] <= 30 ? 'mid' : 'bad') }}" style="height: {{ max(3, round($t['per'] / $maxPer * 80)) }}px"></span>
                <em>{{ $t['fecha']->format('d/m') }}</em>
            </div>
        @endforeach
    </div>
</div>
@endif

@if($causas->count())
@php $totalCausas = $causas->sum(); $nombresCausa = \App\Models\ConteoFisico::CAUSAS + ['sin' => 'Sin indicar']; @endphp
<div class="cf-tendencia cf-causas">
    <div class="ct-tit"><b>¿Por qué no cuadra el stock?</b><span>causas de las diferencias en los últimos conteos</span></div>
    @foreach($causas as $c => $n)
        <div class="cc-fila">
            <span class="cc-nom">{{ $nombresCausa[$c] ?? $c }}</span>
            <span class="cc-barra"><span style="width: {{ round($n / $totalCausas * 100) }}%" class="{{ $c === 'sin' ? 'sin' : '' }}"></span></span>
            <span class="cc-n">{{ $n }} <small>({{ round($n / $totalCausas * 100) }} %)</small></span>
        </div>
    @endforeach
    <p class="cc-nota">Saber la causa ayuda a bajar el PER: si casi todo es merma no registrada, hay que registrar las mermas al momento.</p>
</div>
@endif

<div class="oa-tabs" id="cfTabs">
    <a href="{{ route('conteo-fisico.historial') }}" class="oa-tab {{ !request('filtro') ? 'active' : '' }}">
        <i class="fas fa-layer-group"></i>Todas
        <span class="oa-count">{{ $conteos['todas'] }}</span>
    </a>
    <a href="{{ route('conteo-fisico.historial', ['filtro' => 'con_ajustes']) }}" class="oa-tab {{ request('filtro') === 'con_ajustes' ? 'active' : '' }}">
        <i class="fas fa-triangle-exclamation"></i>Con ajustes
        <span class="oa-count">{{ $conteos['con_ajustes'] }}</span>
    </a>
    <a href="{{ route('conteo-fisico.historial', ['filtro' => 'sin_diferencias']) }}" class="oa-tab {{ request('filtro') === 'sin_diferencias' ? 'active' : '' }}">
        <i class="fas fa-check"></i>Sin diferencias
        <span class="oa-count">{{ $conteos['sin_diferencias'] }}</span>
    </a>
</div>

<div id="cfHistorialContainer">
    @include('conteo-fisico._lista-historial')
</div>

@endsection

@push('scripts')
<script src="{{ asset('js/ajax-lista.js') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        initAjaxLista({
            contenedor: 'cfHistorialContainer',
            tabs: 'cfTabs',
            tabClase: 'oa-tab',
        });
    });
</script>
@endpush
