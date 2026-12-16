{{--
    Interruptor de estado y botones de un usuario. Se usa en la tarjeta y en la fila de la tabla.
    Parámetros: $u (Usuario con los *_count del listado), $solo = 'estado' | 'botones' | null (ambos)
    (Se llama _fila-acciones porque _acciones ya es el bloque de acciones por pantalla de los permisos.)
--}}
@php
    $solo = $solo ?? null;
    $esYo = auth()->id() === $u->id;
@endphp
@if($solo !== 'botones')
<form action="{{ route('usuarios.toggle-estado', $u) }}" method="POST">
    @csrf @method('PUT')
    <button type="submit" class="estado-switch {{ $u->estado === 'activo' ? 'activa' : '' }}" @if($esYo) disabled title="No puedes desactivar tu propia cuenta" @endif>
        <span class="track"></span>
        <span class="txt">{{ $u->estado === 'activo' ? 'Activo' : 'Inactivo' }}</span>
    </button>
</form>
@endif
@if($solo !== 'estado')
<div class="btn-icon-group">
    <a href="{{ route('actividad.index', ['usuario' => $u->id]) }}" class="btn btn-icon btn-info" title="Ver historial de actividad">
        <i class="fas fa-history"></i>
    </a>
    <a href="{{ route('usuarios.edit', ['usuario' => $u, 'volver' => request()->fullUrl()]) }}" class="btn btn-icon btn-warning" title="Editar">
        <i class="fas fa-edit"></i>
    </a>
    @if($esYo)
        <button type="button" class="btn btn-icon btn-secondary is-locked js-blocked"
            data-blocked-title="No puedes eliminar tu propia cuenta"
            data-blocked-message="Por seguridad, no puedes eliminar la cuenta con la que iniciaste sesión.">
            <i class="fas fa-trash-alt"></i>
        </button>
    @elseif($u->estado === 'activo')
        <button type="button" class="btn btn-icon btn-secondary is-locked js-blocked"
            data-blocked-title="Desactívalo primero"
            data-blocked-message="Por seguridad, un usuario activo no se puede eliminar directamente. Usa el interruptor para desactivar a &quot;{{ $u->nombre }}&quot; antes de eliminarlo, así evitamos borrados por error.">
            <i class="fas fa-trash-alt"></i>
        </button>
    @else
        @php
            $usosUsuario = [];
            if ($u->ventas_count > 0)       $usosUsuario[] = $u->ventas_count . ' venta(s)';
            if ($u->compras_count > 0)      $usosUsuario[] = $u->compras_count . ' compra(s)';
            if ($u->producciones_count > 0) $usosUsuario[] = $u->producciones_count . ' producción(es)';
            if ($u->movimientos_count > 0)  $usosUsuario[] = 'movimientos de inventario';
            if ($u->kardex_count > 0)       $usosUsuario[] = 'movimientos de productos';
        @endphp
        @if(count($usosUsuario) > 0)
            <button type="button" class="btn btn-icon btn-secondary is-locked js-blocked"
                data-blocked-title="No se puede eliminar este usuario"
                data-blocked-message="&quot;{{ $u->nombre }}&quot; tiene {{ implode(', ', $usosUsuario) }}. Permanecerá desactivado para conservar el historial.">
                <i class="fas fa-trash-alt"></i>
            </button>
        @else
            <form action="{{ route('usuarios.destroy', $u) }}" method="POST" class="js-confirm"
                data-confirm-title="¿Eliminar este usuario?"
                data-confirm="&quot;{{ $u->nombre }}&quot; se borrará por completo del sistema. Esta acción NO se puede deshacer.">
                @csrf @method('DELETE')
                <button class="btn btn-icon btn-danger" title="Eliminar"><i class="fas fa-trash-alt"></i></button>
            </form>
        @endif
    @endif
</div>
@endif
