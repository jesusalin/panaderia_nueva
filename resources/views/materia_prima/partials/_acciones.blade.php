{{--
    Interruptor de estado y botones de un insumo. Se usa en la tarjeta y en la fila de la tabla.
    Parámetros: $m (MateriaPrima con los *_count del listado), $solo = 'estado' | 'botones' | null (ambos)
--}}
@php
    $solo = $solo ?? null;
    $usosMateria = [];
    if ($m->receta_detalles_count > 0)      $usosMateria[] = 'está en ' . $m->receta_detalles_count . ' receta(s)';
    if ($m->compra_detalles_count > 0)      $usosMateria[] = $m->compra_detalles_count . ' compra(s)';
    if ($m->movimientos_count > 0)          $usosMateria[] = 'movimientos de inventario';
    if ($m->ordenes_automaticas_count > 0)  $usosMateria[] = 'órdenes automáticas';
@endphp
@if($solo !== 'botones')
<form action="{{ route('materia-prima.toggle-estado', $m) }}" method="POST">
    @csrf @method('PUT')
    <button type="submit" class="estado-switch {{ $m->estado === 'activo' ? 'activa' : '' }}">
        <span class="track"></span>
        <span class="txt">{{ $m->estado === 'activo' ? 'Activo' : 'Inactivo' }}</span>
    </button>
</form>
@endif
@if($solo !== 'estado')
<div class="btn-icon-group">
    <a href="{{ route('materia-prima.ajuste', ['materiaPrima' => $m, 'volver' => request()->fullUrl()]) }}" class="btn btn-icon btn-info" title="Ajustar stock (merma o conteo)">
        <i class="fas fa-balance-scale"></i>
    </a>
    <a href="{{ route('materia-prima.edit', ['materia_prima' => $m, 'volver' => request()->fullUrl()]) }}" class="btn btn-icon btn-warning" title="Editar">
        <i class="fas fa-edit"></i>
    </a>
    @if(count($usosMateria) > 0)
        <button type="button" class="btn btn-icon btn-secondary is-locked js-blocked" data-accion="inventario.materia_prima.editar"
            data-blocked-title="No se puede eliminar este insumo"
            data-blocked-message="&quot;{{ $m->nombre }}&quot; {{ implode(' y ', $usosMateria) }}. Usa el interruptor para desactivarlo sin perder su historial.">
            <i class="fas fa-trash-alt"></i>
        </button>
    @else
        <form action="{{ route('materia-prima.destroy', $m) }}" method="POST" class="js-confirm"
            data-confirm-title="¿Eliminar este insumo?"
            data-confirm="&quot;{{ $m->nombre }}&quot; se borrará por completo del sistema. Esta acción NO se puede deshacer.">
            @csrf @method('DELETE')
            <button class="btn btn-icon btn-danger" title="Eliminar"><i class="fas fa-trash-alt"></i></button>
        </form>
    @endif
</div>
@endif
