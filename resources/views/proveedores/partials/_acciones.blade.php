{{--
    Interruptor de estado y botones de un proveedor. Se usa en la tarjeta y en la fila de la tabla.
    Parámetros: $p (Proveedor con los *_count del listado), $solo = 'estado' | 'botones' | null (ambos)
--}}
@php
    $solo = $solo ?? null;
    $usosProveedor = [];
    if ($p->compras_count > 0)       $usosProveedor[] = $p->compras_count . ' compra(s)';
    if ($p->ordenes_pendientes > 0)  $usosProveedor[] = 'órdenes automáticas';
    if ($p->insumos_count > 0)       $usosProveedor[] = 'es proveedor de ' . $p->insumos_count . ' insumo(s)';
    $estaActivo = $p->estado === 'activo';
    // Solo se consulta el historial completo cuando hace falta (proveedor inactivo sin usos contados)
    $tieneHistorial = count($usosProveedor) > 0
        || (!$estaActivo && $solo !== 'estado' && \App\Models\OrdenAutomatica::where('id_proveedor', $p->id)->exists());
@endphp
@if($solo !== 'botones')
<form action="{{ route('proveedores.toggle-estado', $p) }}" method="POST">
    @csrf @method('PUT')
    <button type="submit" class="estado-switch {{ $estaActivo ? 'activa' : '' }}">
        <span class="track"></span>
        <span class="txt">{{ $estaActivo ? 'Activo' : 'Inactivo' }}</span>
    </button>
</form>
@endif
@if($solo !== 'estado')
<div class="btn-icon-group">
    @if($estaActivo && auth()->user()->hasPermiso('compras.compras'))
        <a href="{{ route('compras.create', ['proveedor' => $p->id]) }}" class="btn btn-icon btn-primary" title="Nueva compra a este proveedor"><i class="fas fa-cart-plus"></i></a>
    @endif
    <a href="{{ route('proveedores.edit', ['proveedor' => $p, 'volver' => request()->fullUrl()]) }}" class="btn btn-icon btn-warning" title="Editar"><i class="fas fa-edit"></i></a>
    @if($estaActivo)
        <button type="button" class="btn btn-icon btn-secondary is-locked js-blocked" data-accion="compras.proveedores.editar"
            data-blocked-title="Desactívalo primero"
            data-blocked-message="Por seguridad, un proveedor activo no se puede eliminar directamente. Usa el interruptor para desactivar a &quot;{{ $p->nombre }}&quot; antes de eliminarlo.">
            <i class="fas fa-trash-alt"></i>
        </button>
    @elseif($tieneHistorial)
        <button type="button" class="btn btn-icon btn-secondary is-locked js-blocked" data-accion="compras.proveedores.editar"
            data-blocked-title="No se puede eliminar este proveedor"
            data-blocked-message="&quot;{{ $p->nombre }}&quot; {{ $usosProveedor ? 'tiene ' . implode(' y ', $usosProveedor) : 'tiene historial' }}. Permanecerá desactivado para conservar el historial.">
            <i class="fas fa-trash-alt"></i>
        </button>
    @else
        <form action="{{ route('proveedores.destroy', $p) }}" method="POST" class="js-confirm"
            data-confirm-title="¿Eliminar este proveedor?"
            data-confirm="&quot;{{ $p->nombre }}&quot; se borrará por completo del sistema. Esta acción NO se puede deshacer.">
            @csrf @method('DELETE')
            <button class="btn btn-icon btn-danger" title="Eliminar"><i class="fas fa-trash-alt"></i></button>
        </form>
    @endif
</div>
@endif
