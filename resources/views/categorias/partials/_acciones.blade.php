{{--
    Interruptor de estado y botones de una categoría. Se usa en la tarjeta y en la fila de la tabla.
    Parámetros: $c (Categoria con productos_count), $solo = 'estado' | 'botones' (tabla) | 'botones-tarjeta' | null (ambos)
--}}
@php
    $solo = $solo ?? null;
    $verEstado = in_array($solo, [null, 'estado'], true);
    $verBotones = $solo !== 'estado';
@endphp
@if($verEstado)
<form action="{{ route('categorias.toggle-estado', $c) }}" method="POST">
    @csrf @method('PUT')
    <button type="submit" class="estado-switch {{ $c->estado === 'activo' ? 'activa' : '' }}">
        <span class="track"></span>
        <span class="txt">{{ $c->estado === 'activo' ? 'Activa' : 'Inactiva' }}</span>
    </button>
</form>
@endif
@if($verBotones)
<div class="cat-actions {{ $solo === 'botones' ? 'justify-content-end' : 'ml-auto' }}">
    <a href="{{ route('categorias.edit', ['categoria' => $c, 'volver' => request()->fullUrl()]) }}" class="btn btn-sm btn-warning" title="Editar">
        <i class="fas fa-edit"></i>
    </a>
    @if($c->productos_count > 0)
        <button type="button" class="btn btn-sm btn-secondary is-locked js-blocked" data-accion="catalogo.categorias.editar"
            data-blocked-title="No se puede eliminar esta categoría"
            data-blocked-message="&quot;{{ $c->nombre }}&quot; tiene {{ $c->productos_count }} producto(s). Cámbiales la categoría desde Editar de cada producto, o desactívala si ya no la usas.">
            <i class="fas fa-trash"></i>
        </button>
    @else
        <form action="{{ route('categorias.destroy', $c) }}" method="POST" class="js-confirm"
            data-confirm-title="¿Eliminar esta categoría?"
            data-confirm="&quot;{{ $c->nombre }}&quot; se borrará por completo del sistema. Esta acción no se puede deshacer.">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-sm btn-danger" title="Eliminar">
                <i class="fas fa-trash"></i>
            </button>
        </form>
    @endif
</div>
@endif
