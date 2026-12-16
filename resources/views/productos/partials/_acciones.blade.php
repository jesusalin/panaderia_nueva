{{--
    Interruptor de estado y botones de un producto. Se usa en la tarjeta y en la fila de la tabla.
    Parámetros: $p (Producto con los *_count del listado), $solo = 'estado' | 'botones' | null (ambos)
--}}
@php
    $solo = $solo ?? null;
    $usosProducto = [];
    if ($p->venta_detalles_count > 0) $usosProducto[] = $p->venta_detalles_count . ' venta(s)';
    if ($p->producciones_count > 0)   $usosProducto[] = $p->producciones_count . ' producción(es)';
    if ($p->receta_count > 0)         $usosProducto[] = 'una receta';
    if ($p->kardex_count > 0)         $usosProducto[] = 'movimientos de kardex';
@endphp
@if($solo !== 'botones')
<form action="{{ route('productos.toggle-estado', $p) }}" method="POST">
    @csrf @method('PUT')
    <button type="submit" class="estado-switch {{ $p->estado === 'activo' ? 'activa' : '' }}">
        <span class="track"></span>
        <span class="txt">{{ $p->estado === 'activo' ? 'Activo' : 'Inactivo' }}</span>
    </button>
</form>
@endif
@if($solo !== 'estado')
<div class="btn-icon-group">
    <a href="{{ route('productos.ajuste', ['producto' => $p, 'volver' => request()->fullUrl()]) }}" class="btn btn-icon btn-info" title="Ajustar stock (merma o conteo)">
        <i class="fas fa-balance-scale"></i>
    </a>
    <a href="{{ route('productos.edit', ['producto' => $p, 'volver' => request()->fullUrl()]) }}" class="btn btn-icon btn-warning" title="Editar">
        <i class="fas fa-edit"></i>
    </a>
    @if(count($usosProducto) > 0)
        <button type="button" class="btn btn-icon btn-secondary is-locked js-blocked" data-accion="catalogo.productos.editar"
            data-blocked-title="No se puede eliminar este producto"
            data-blocked-message="&quot;{{ $p->nombre }}&quot; tiene {{ implode(' y ', $usosProducto) }}. Usa el interruptor para desactivarlo sin perder su historial.">
            <i class="fas fa-trash-alt"></i>
        </button>
    @else
        <form action="{{ route('productos.destroy', $p) }}" method="POST" class="js-confirm"
            data-confirm-title="¿Eliminar este producto?"
            data-confirm="&quot;{{ $p->nombre }}&quot; se borrará por completo del sistema. Esta acción NO se puede deshacer.">
            @csrf @method('DELETE')
            <button class="btn btn-icon btn-danger" title="Eliminar"><i class="fas fa-trash-alt"></i></button>
        </form>
    @endif
</div>
@endif
