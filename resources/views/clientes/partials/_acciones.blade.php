{{--
    Interruptor de estado y botones de un cliente. Se usa en la tarjeta y en la fila de la tabla.
    Parámetros: $c (Cliente con compras_count del listado), $solo = 'estado' | 'botones' | null (ambos)
--}}
@php
    $solo = $solo ?? null;
    $activo = ($c->estado ?? 'activo') !== 'inactivo';
    $general = $c->esGeneral();
@endphp
@if($solo !== 'botones')
    @if($general)
        <span class="badge-soft badge-soft-info">Siempre activo</span>
    @else
        <form action="{{ route('clientes.toggle-estado', $c) }}" method="POST">
            @csrf @method('PUT')
            <button type="submit" class="estado-switch {{ $activo ? 'activa' : '' }}" title="{{ $activo ? 'Desactivar' : 'Activar' }}">
                <span class="track"></span><span class="txt">{{ $activo ? 'Activo' : 'Inactivo' }}</span>
            </button>
        </form>
    @endif
@endif
@if($solo !== 'estado')
<div class="btn-icon-group">
    <a href="{{ route('clientes.show', $c) }}" class="btn btn-icon btn-info js-ver-detalle" data-titulo-detalle="{{ $c->nombre }}" title="Vista rápida"><i class="fas fa-eye"></i></a>
    <a href="{{ route('clientes.edit', ['cliente' => $c, 'volver' => request()->fullUrl()]) }}" class="btn btn-icon btn-warning" title="Editar"><i class="fas fa-edit"></i></a>
    @if(!$general)
        @if($c->compras_count || $activo)
            <button type="button" class="btn btn-icon btn-secondary is-locked js-blocked" data-accion="clientes.editar"
                data-blocked-title="{{ $c->compras_count ? 'No se puede eliminar' : 'Desactívalo primero' }}"
                data-blocked-message="{{ $c->compras_count ? '“' . $c->nombre . '” tiene ' . $c->compras_count . ' compra(s). Para conservar su historial, solo se puede desactivar con el interruptor.' : 'Por seguridad, un cliente activo no se elimina directamente. Usa el interruptor para desactivar a “' . $c->nombre . '” y luego elimínalo.' }}">
                <i class="fas fa-trash-alt"></i>
            </button>
        @else
            <form action="{{ route('clientes.destroy', $c) }}" method="POST" class="js-confirm"
                  data-confirm-title="¿Eliminar cliente?" data-confirm="“{{ $c->nombre }}” no tiene compras. Se elimina para siempre.">
                @csrf @method('DELETE')
                <button class="btn btn-icon btn-danger" title="Eliminar"><i class="fas fa-trash-alt"></i></button>
            </form>
        @endif
    @endif
</div>
@endif
