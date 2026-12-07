@extends('layouts.app')
@section('title', 'Ajustar stock')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('productos.index') }}">Productos</a></li>
    <li class="breadcrumb-item"><a href="{{ route('productos.show', $producto) }}">{{ $producto->nombre }}</a></li>
    <li class="breadcrumb-item active">Ajustar stock</li>
@endsection

@include('productos.partials._styles')

@push('styles')
<style>
    .aj-tipos { display: grid; grid-template-columns: 1fr 1fr; gap: .8rem; margin-bottom: 1.2rem; }
    .aj-tipo { margin: 0; cursor: pointer; }
    .aj-tipo input { position: absolute; opacity: 0; }
    .aj-tipo .caja { display: block; border: 2px solid var(--m-border); border-radius: 12px; padding: .9rem 1rem; height: 100%; transition: .12s; }
    .aj-tipo .caja b { display: block; color: var(--m-text); font-size: .95rem; }
    .aj-tipo .caja small { color: var(--m-muted); }
    .aj-tipo .caja i { font-size: 1.2rem; color: var(--m-brand-text); margin-bottom: .35rem; display: block; }
    .aj-tipo input:checked + .caja { border-color: var(--m-brand); background: var(--m-brand-soft); }
    .aj-tipo input:focus-visible + .caja { box-shadow: 0 0 0 3px color-mix(in srgb, var(--m-brand) 20%, transparent); }
    .aj-resultado { background: var(--m-surface-2); border-radius: 12px; padding: .9rem 1.1rem; display: flex; align-items: center; justify-content: center; gap: 1rem; font-size: 1.05rem; }
    .aj-resultado b { font-size: 1.5rem; color: var(--m-text); }
    .aj-resultado .dif { font-weight: 800; }
    .aj-resultado .dif.mas { color: var(--m-success-text); } .aj-resultado .dif.menos { color: var(--m-danger-text); }
    body.dark-mode .aj-tipo .caja { border-color: var(--m-border); }
    body.dark-mode .aj-tipo .caja b, body.dark-mode .aj-resultado b { color: var(--m-text); }
    body.dark-mode .aj-tipo input:checked + .caja { background: color-mix(in srgb, var(--m-brand) 12%, transparent); }
    body.dark-mode .aj-resultado { background: var(--m-surface-2); }
    @media (max-width: 576px) { .aj-tipos { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
@php $tipo = old('tipo_ajuste', 'merma'); @endphp
<div class="row justify-content-center"><div class="col-lg-7">
<div class="card prod-form-card">
    <div class="prod-form-header">
        <div class="prod-form-icon"><i class="fas fa-balance-scale"></i></div>
        <div>
            <h5>Ajustar stock: {{ $producto->nombre }}</h5>
            <p>En el sistema hay <strong>{{ $producto->stock_actual }}</strong> unidad(es). El ajuste queda registrado en el kardex.</p>
        </div>
    </div>
    <div class="prod-form-body">
        @php $volver = \App\Support\Volver::url(route('productos.index')); @endphp
        <form action="{{ route('productos.ajuste.store', $producto) }}" method="POST" id="formAjuste">
            @csrf
            <input type="hidden" name="volver" value="{{ $volver }}">
            <div class="aj-tipos">
                <label class="aj-tipo">
                    <input type="radio" name="tipo_ajuste" value="merma" {{ $tipo === 'merma' ? 'checked' : '' }}>
                    <span class="caja"><i class="fas fa-trash-alt"></i><b>Merma o pérdida</b><small>Se quemó, se cayó, se venció o se regaló.</small></span>
                </label>
                <label class="aj-tipo">
                    <input type="radio" name="tipo_ajuste" value="conteo" {{ $tipo === 'conteo' ? 'checked' : '' }}>
                    <span class="caja"><i class="fas fa-clipboard-check"></i><b>Corrección por conteo</b><small>Contaste y hay otra cantidad.</small></span>
                </label>
            </div>

            <div class="form-group" id="grupoMerma">
                <label>¿Cuántas unidades se perdieron? <span class="text-danger">*</span></label>
                <input type="number" name="cantidad" id="inCantidad" min="1" max="{{ $producto->stock_actual }}" class="form-control @error('cantidad') is-invalid @enderror" value="{{ old('cantidad') }}">
                @error('cantidad')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="form-group" id="grupoConteo">
                <label>¿Cuántas unidades contaste? <span class="text-danger">*</span></label>
                <input type="number" name="stock_real" id="inReal" min="0" class="form-control @error('stock_real') is-invalid @enderror" value="{{ old('stock_real') }}">
                @error('stock_real')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label>Motivo <span class="text-danger">*</span></label>
                <input type="text" name="observacion" maxlength="200" class="form-control @error('observacion') is-invalid @enderror"
                    value="{{ old('observacion') }}" placeholder="Ej: se quemó una bandeja en el horno" required>
                @error('observacion')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="aj-resultado">
                <span>{{ $producto->stock_actual }}</span><i class="fas fa-arrow-right text-muted"></i>
                <b id="ajDespues">{{ $producto->stock_actual }}</b><span class="text-muted">uds</span>
                <span class="dif" id="ajDif"></span>
            </div>

            <div class="form-actions">
                <a href="{{ $volver }}" class="btn btn-light">Cancelar</a>
                <button type="submit" class="btn btn-primary"><i class="fas fa-check mr-1"></i>Registrar ajuste</button>
            </div>
        </form>
    </div>
</div>
</div></div>
@endsection

@push('scripts')
<script>
(function () {
    var antes = {{ (int) $producto->stock_actual }};
    var form = document.getElementById('formAjuste');
    function pintar() {
        var tipo = form.querySelector('[name=tipo_ajuste]:checked').value;
        document.getElementById('grupoMerma').style.display  = tipo === 'merma'  ? '' : 'none';
        document.getElementById('grupoConteo').style.display = tipo === 'conteo' ? '' : 'none';
        document.getElementById('inCantidad').required = tipo === 'merma';
        document.getElementById('inReal').required     = tipo === 'conteo';
        var despues = antes;
        if (tipo === 'merma') despues = antes - (parseInt(document.getElementById('inCantidad').value) || 0);
        else if (document.getElementById('inReal').value !== '') despues = parseInt(document.getElementById('inReal').value);
        var dif = despues - antes, el = document.getElementById('ajDif');
        document.getElementById('ajDespues').textContent = despues;
        el.textContent = dif === 0 ? '' : '(' + (dif > 0 ? '+' : '') + dif + ')';
        el.className = 'dif ' + (dif > 0 ? 'mas' : 'menos');
    }
    form.addEventListener('input', pintar);
    form.addEventListener('change', pintar);
    pintar();
})();
</script>
@endpush
