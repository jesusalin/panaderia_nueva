{{-- Cabecera de una orden de compra sugerida (un proveedor). $p: proveedor o null (sin proveedor); $n: insumos --}}
<div class="od-cab">
    @if($p)
        <div class="pv-avatar" data-p="ini">{{ $p->getIniciales() }}</div>
        <div class="od-prov">
            <span class="od-tipo"><i class="fas fa-file-invoice mr-1"></i>Orden de compra sugerida</span>
            <div class="od-nombre" data-p="nombre">{{ $p->nombre }}</div>
            <div class="od-meta">
                <span data-p="ruc" @if(!$p->ruc) hidden @endif><i class="fas fa-id-card"></i>RUC {{ $p->ruc }}</span>
                <span data-p="tel" @if(!$p->telefono) hidden @endif><i class="fas fa-phone"></i>{{ $p->telefono }}</span>
                <span data-p="contacto" @if(!$p->contacto) hidden @endif><i class="fas fa-user"></i>{{ $p->contacto }}</span>
            </div>
        </div>
    @else
        <div class="pv-avatar inactivo"><i class="fas fa-question"></i></div>
        <div class="od-prov">
            <span class="od-tipo text-danger"><i class="fas fa-exclamation-circle mr-1"></i>Falta decidir</span>
            <div class="od-nombre text-danger">Sin proveedor</div>
            <div class="od-meta"><span>Elige en cada insumo a quién pedírselo.</span></div>
        </div>
    @endif
    <div class="od-fecha">
        <small>Fecha</small><b>{{ now()->format('d/m/Y') }}</b>
        <span class="od-n" data-n-grupo></span>
    </div>
</div>
<div class="oa-tit" aria-hidden="true">
    <span></span><span>Insumo</span><span>Pedir a</span><span>Cantidad</span><span class="t-der">Precio unit.</span><span class="t-der">Subtotal</span><span></span>
</div>
