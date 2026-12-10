{{--
    Exportar con columnas a elección: botones PDF y Excel que abren una ventana para marcar
    qué secciones y columnas salen. La elección se recuerda en este navegador para la próxima vez.
    Uso:
      @include('partials.exportar-columnas', [
          'id'       => 'stock',                               // único por pantalla
          'columnas' => ReportesController::COLUMNAS_STOCK,   // clave => etiqueta, o agrupadas: 'Grupo' => [clave => etiqueta]
          'fija'     => 'Nombre',                              // columna que siempre sale
          'pdf'      => route('reportes.stock.pdf'),           // null si solo hay Excel
          'excel'    => route('reportes.stock.excel'),
          'clase'    => 'js-exp-kardex',                       // opcional: clase extra de los botones
          'boton'    => 'btn-light',                           // opcional: estilo de los botones
      ])
    Al descargar se envían los filtros que tiene la página en ese momento (los de la dirección,
    incluidos los de la tabla), igual que hacían los enlaces de antes.
--}}
@php
    $mid = 'expCols-' . $id;
    $grupos = collect($columnas)->every(fn ($v) => is_array($v)) ? $columnas : ['' => $columnas];
    $clase = $clase ?? '';
    $pdf = $pdf ?? null;
    $boton = $boton ?? null;
@endphp
@if($pdf)
<button type="button" class="btn {{ $boton ?? 'btn-outline-secondary' }} {{ $clase }}" data-toggle="modal" data-target="#{{ $mid }}" data-formato="pdf">
    <i class="fas fa-file-pdf mr-1 {{ $boton ? 'text-danger' : '' }}"></i>PDF
</button>
@endif
<button type="button" class="btn {{ $boton ?? 'btn-outline-success' }} {{ $clase }}" data-toggle="modal" data-target="#{{ $mid }}" data-formato="excel">
    <i class="fas fa-file-excel mr-1 {{ $boton ? 'text-success' : '' }}"></i>Excel
</button>

@push('modals')
<div class="modal fade exp-cols" id="{{ $mid }}" tabindex="-1" role="dialog" aria-labelledby="{{ $mid }}-t" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form class="modal-content" method="GET" action="{{ $pdf ?? $excel }}" data-pdf="{{ $pdf }}" data-excel="{{ $excel }}">
            <input type="hidden" name="cols[]" value="_">{{-- para que "ninguna marcada" no se lea como "todas" --}}
            <div class="modal-header">
                <h5 class="modal-title" id="{{ $mid }}-t">¿Qué quieres en el <span class="exp-fmt">{{ $pdf ? 'PDF' : 'Excel' }}</span>?</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                @foreach($grupos as $titulo => $opciones)
                    @if($titulo !== '')<div class="exp-grupo">{{ $titulo }}</div>@endif
                    @if($loop->last || $titulo === '')
                        <label class="exp-col fija"><input type="checkbox" checked disabled> {{ $fija }} <small>siempre sale</small></label>
                    @endif
                    @foreach($opciones as $clave => $etiqueta)
                        <label class="exp-col"><input type="checkbox" name="cols[]" value="{{ $clave }}" checked> {{ $etiqueta }}</label>
                    @endforeach
                @endforeach
                <div class="exp-atajos">
                    <button type="button" class="btn btn-link btn-sm p-0" data-exp="todas">Marcar todas</button>
                    <span>·</span>
                    <button type="button" class="btn btn-link btn-sm p-0" data-exp="ninguna">Quitar todas</button>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary exp-ir">
                    @if($pdf)<i class="fas fa-file-pdf mr-1"></i>Descargar PDF @else<i class="fas fa-file-excel mr-1"></i>Descargar Excel @endif
                </button>
            </div>
        </form>
    </div>
</div>
@endpush

@once
@push('styles')
<style>
    .exp-cols .modal-content { border: 0; border-radius: 14px; }
    .exp-cols .modal-body { display: grid; grid-template-columns: 1fr 1fr; gap: .45rem 1rem; max-height: 70vh; overflow-y: auto; }
    .exp-grupo { grid-column: 1 / -1; font-size: .8rem; font-weight: 750; color: var(--m-muted); margin-top: .35rem; }
    .exp-grupo:first-child { margin-top: 0; }
    .exp-col { display: flex; align-items: center; gap: .55rem; margin: 0; padding: .55rem .7rem; border-radius: 8px;
        background: var(--m-surface-2); border: 1px solid var(--m-border); cursor: pointer; font-weight: 600; font-size: .9rem; color: var(--m-text); }
    .exp-col:hover { border-color: var(--m-brand-light); }
    .exp-col input { width: 16px; height: 16px; flex-shrink: 0; accent-color: var(--m-brand); }
    .exp-col.fija { opacity: .75; cursor: default; }
    .exp-col small { margin-left: auto; color: var(--m-muted); font-weight: 500; }
    .exp-atajos { grid-column: 1 / -1; display: flex; gap: .5rem; align-items: center; color: var(--m-muted); font-size: .85rem; }
    @media (max-width: 480px) { .exp-cols .modal-body { grid-template-columns: 1fr; } }
</style>
@endpush
@push('scripts')
<script>
(function () {
    document.querySelectorAll('.exp-cols').forEach(function (modal) {
        var form = modal.querySelector('form');
        var clave = 'exportar-columnas:' + modal.id;
        var cajas = form.querySelectorAll('input[type=checkbox][name="cols[]"]');
        // recordar la última elección en este navegador
        try {
            var guardado = JSON.parse(localStorage.getItem(clave) || 'null');
            if (Array.isArray(guardado)) cajas.forEach(function (c) { c.checked = guardado.indexOf(c.value) !== -1; });
        } catch (e) {}
        // al abrir: PDF o Excel según el botón que se pulsó
        $(modal).on('show.bs.modal', function (ev) {
            var fmt = (ev.relatedTarget && ev.relatedTarget.dataset.formato === 'excel') || !form.dataset.pdf ? 'excel' : 'pdf';
            form.action = form.dataset[fmt];
            if (fmt === 'excel') form.removeAttribute('target'); else form.target = '_blank';
            modal.querySelector('.exp-fmt').textContent = fmt === 'excel' ? 'Excel' : 'PDF';
            modal.querySelector('.exp-ir').innerHTML = fmt === 'excel'
                ? '<i class="fas fa-file-excel mr-1"></i>Descargar Excel' : '<i class="fas fa-file-pdf mr-1"></i>Descargar PDF';
        });
        modal.querySelectorAll('[data-exp]').forEach(function (b) {
            b.addEventListener('click', function () { var v = b.dataset.exp === 'todas'; cajas.forEach(function (c) { c.checked = v; }); });
        });
        form.addEventListener('submit', function () {
            // los filtros que tiene la página ahora mismo (también los de la tabla) viajan con la descarga
            form.querySelectorAll('.exp-q').forEach(function (i) { i.remove(); });
            new URLSearchParams(location.search).forEach(function (v, k) {
                if (k === 'cols[]' || k === 'cols') return;
                var i = document.createElement('input'); i.type = 'hidden'; i.className = 'exp-q'; i.name = k; i.value = v; form.appendChild(i);
            });
            try { localStorage.setItem(clave, JSON.stringify(Array.from(cajas).filter(function (c) { return c.checked; }).map(function (c) { return c.value; }))); } catch (e) {}
            setTimeout(function () { $(modal).modal('hide'); }, 50);
        });
    });
})();
</script>
@endpush
@endonce
