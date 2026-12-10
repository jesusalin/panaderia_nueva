{{-- Pie de una orden de compra sugerida: totales y acciones. $p: proveedor --}}
<div class="od-pie">
    <div class="od-nota">
        <p><i class="fas fa-info-circle mr-1"></i>Al crearla queda como compra <b>por recibir</b>. El stock sube cuando llegue el pedido.</p>
        <a href="#" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success od-wsp" data-wsp="{{ $p->whatsapp }}" data-contacto="{{ $p->contacto }}" @if(!$p->whatsapp) hidden @endif>
            <i class="fab fa-whatsapp mr-1"></i>Enviar pedido por WhatsApp
        </a>
    </div>
    <div class="od-totales">
        <div><span>Subtotal</span><b data-sub-grupo>S/ 0.00</b></div>
        <div><span>IGV (18 %)</span><b data-igv-grupo>S/ 0.00</b></div>
        <div class="od-total"><span>Total</span><b data-total-grupo>S/ 0.00</b></div>
        <button type="button" class="btn btn-success oa-solo"><i class="fas fa-cart-plus mr-1"></i>Crear esta compra</button>
    </div>
</div>
