{{--
    Exportar con columnas a elección: botones PDF y Excel que abren una ventana para marcar
    qué columnas salen. La elección se recuerda en este navegador para la próxima vez.
    Uso:
      @include('partials.exportar-columnas', [
          'id'       => 'stock',                               // único por pantalla
          'columnas' => ReportesController::COLUMNAS_STOCK,   // clave => etiqueta
          'fija'     => 'Nombre',                              // columna que siempre sale
          'pdf'      => route('reportes.stock.pdf'),
          'excel'    => route('reportes.stock.excel'),
      ])
    Los filtros de la pantalla (lo que está en la URL) viajan igual que antes.
--}}
@php $mid = 'expCols-' . $id; @endphp
<button type="button" class="btn btn-outline-secondary" data-toggle="modal" data-target="#{{ $mid }}" data-formato="pdf">
    <i class="fas fa-file-pdf mr-1"></i>PDF
</button>
<button type="button" class="btn btn-outline-success" data-toggle="modal" data-target="#{{ $mid }}" data-formato="excel">
    <i class="fas fa-file-excel mr-1"></i>Excel
</button>

@push('modals')
<div class="modal fade exp-cols" id="{{ $mid }}" tabindex="-1" role="dialog" aria-labelledby="{{ $mid }}-t" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form class="modal-content" method="GET" action="{{ $pdf }}" target="_blank" data-pdf="{{ $pdf }}" data-excel="{{ $excel }}">
            @foreach(request()->except('cols') as $k => $v)
                @if(is_array($v))
                    @foreach($v as $vv)<input type="hidden" name="{{ $k }}[]" value="{{ $vv }}">@endforeach
                @else
                    <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                @endif
            @endforeach
            <input type="hidden" name="cols[]" value="_">{{-- para que "ninguna marcada" no se lea como "todas" --}}
            <div class="modal-header">
                <h5 class="modal-title" id="{{ $mid }}-t">¿Qué columnas quieres en el <span class="exp-fmt">PDF</span>?</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <label class="exp-col fija"><input type="checkbox" checked disabled> {{ $fija }} <small>siempre sale</small></label>
                @foreach($columnas as $clave => $etiqueta)
                    <label class="exp-col"><input type="checkbox" name="cols[]" value="{{ $clave }}" checked> {{ $etiqueta }}</label>
                @endforeach
                <div class="exp-atajos">
                    <button type="button" class="btn btn-link btn-sm p-0" data-exp="todas">Marcar todas</button>
                    <span>·</span>
                    <button type="button" class="btn btn-link btn-sm p-0" data-exp="ninguna">Quitar todas</button>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary exp-ir"><i class="fas fa-file-pdf mr-1"></i>Descargar PDF</button>
            </div>
        </form>
    </div>
</div>
@endpush

@once
@push('styles')
<style>
    .exp-cols .modal-content { border: 0; border-radius: 14px; }
    .exp-cols .modal-body { display: grid; grid-template-columns: 1fr 1fr; gap: .45rem 1rem; }
    .exp-col { display: flex; align-items: center; gap: .55rem; margin: 0; padding: .55rem .7rem; border-radius: 8px;
        background: var(--m-surface-2); border: 1px solid var(--m-border); cursor: pointer; font-weight: 600; font-size: .9rem; color: var(--m-text); }
    .exp-col:hover { border-color: var(--m-brand-light); }
    .exp-col input { width: 16px; height: 16px; accent-color: var(--m-brand); }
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
            var fmt = ev.relatedTarget && ev.relatedTarget.dataset.formato === 'excel' ? 'excel' : 'pdf';
            form.action = form.dataset[fmt];
            if (fmt === 'excel') form.removeAttribute('target'); else form.target = '_blank';
            modal.querySelector('.exp-fmt').textContent = fmt === 'excel' ? 'Excel' : 'PDF';
            var ir = modal.querySelector('.exp-ir');
            ir.innerHTML = fmt === 'excel' ? '<i class="fas fa-file-excel mr-1"></i>Descargar Excel' : '<i class="fas fa-file-pdf mr-1"></i>Descargar PDF';
        });
        modal.querySelectorAll('[data-exp]').forEach(function (b) {
            b.addEventListener('click', function () { var v = b.dataset.exp === 'todas'; cajas.forEach(function (c) { c.checked = v; }); });
        });
        form.addEventListener('submit', function () {
            try { localStorage.setItem(clave, JSON.stringify(Array.from(cajas).filter(function (c) { return c.checked; }).map(function (c) { return c.value; }))); } catch (e) {}
            setTimeout(function () { $(modal).modal('hide'); }, 50);
        });
    });
})();
</script>
@endpush
@endonce
