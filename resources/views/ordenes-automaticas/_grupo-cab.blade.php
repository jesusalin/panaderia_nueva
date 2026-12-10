{{-- Abre un grupo = una compra a un proveedor (el </div> lo cierra quien lo incluye) --}}
<div class="oa-grupo" data-grupo="{{ $gid }}">
    <div class="oa-cab">
        <label class="mb-0" title="Marcar / desmarcar todo lo de este proveedor"><input type="checkbox" class="oa-todas" checked aria-label="Marcar todo lo de {{ $gnombre }}"></label>
        <div class="pv-avatar">{{ $gini }}</div>
        <div>
            <span class="oc-et">Compra a</span>
            <div class="oc-nombre">{{ $gnombre }}</div>
            <div class="oc-sub"><span data-n-grupo></span>{{ $gtel ? ' · ' . $gtel : '' }}</div>
        </div>
        <div class="oc-der">
            <div class="oc-total"><small>Total con IGV</small><b data-total-grupo>S/ 0.00</b></div>
            <button type="button" class="btn btn-sm btn-outline-success oa-solo" title="Crea solo la compra a este proveedor; lo demás queda por decidir"><i class="fas fa-cart-plus mr-1"></i>Crear solo esta compra</button>
        </div>
    </div>
