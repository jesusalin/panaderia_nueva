@extends('layouts.app')
@section('title', 'Usuarios')
@section('breadcrumb') <li class="breadcrumb-item active">Usuarios</li> @endsection

@push('styles')
<style>
    .usr-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem; margin-bottom: 1.25rem; }
    .usr-stat {
        background: var(--m-surface); border-radius: 12px; padding: 1rem 1.1rem; box-shadow: 0 2px 12px rgba(0,0,0,.05);
        border-left: 4px solid var(--m-border-strong); display: flex; align-items: center; gap: .8rem;
    }
    body.dark-mode .usr-stat { background: var(--m-surface); box-shadow: 0 2px 12px rgba(0,0,0,.3); }
    .usr-stat .us-icon {
        width: 42px; height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center;
        font-size: 1.05rem; flex-shrink: 0;
    }
    .usr-stat .us-value { font-size: 1.35rem; font-weight: 800; color: var(--m-text); line-height: 1; }
    body.dark-mode .usr-stat .us-value { color: var(--m-text); }
    .usr-stat .us-label { font-size: .74rem; color: var(--m-muted); font-weight: 700; margin-top: .2rem; }
    .usr-stat.total     { border-left-color: var(--m-info); }
    .usr-stat.total .us-icon     { background: var(--m-info-soft); color: var(--m-info-text); }
    .usr-stat.activos   { border-left-color: var(--m-success); }
    .usr-stat.activos .us-icon   { background: var(--m-success-soft); color: var(--m-success-text); }
    .usr-stat.inactivos { border-left-color: var(--m-muted-2); }
    .usr-stat.inactivos .us-icon { background: rgba(173,181,189,.18); color: var(--m-muted); }
    .usr-stat.admins    { border-left-color: var(--m-danger); }
    .usr-stat.admins .us-icon    { background: var(--m-danger-soft); color: var(--m-danger-text); }
    .usr-stat.conectados { border-left-color: var(--m-success); }
    .usr-stat.conectados .us-icon { background: var(--m-success-soft); color: var(--m-success-text); }
    .usr-stat.sin-uso    { border-left-color: var(--m-maiz); color: inherit; text-decoration: none; }
    .usr-stat.sin-uso .us-icon { background: var(--m-warning-soft); color: var(--m-warning-text); }
    a.usr-stat:hover { transform: translateY(-1px); box-shadow: 0 4px 16px rgba(0,0,0,.08); }
    .usr-conexion-dot.poco_activo   { background: var(--m-maiz); }
    .usr-conexion-dot.sin_actividad { background: var(--m-maiz); }
    .usr-conexion-texto.activo        { color: var(--m-success-text); }
    .usr-conexion-texto.poco_activo   { color: var(--m-warning-text); }
    .usr-conexion-texto.sin_actividad, .usr-conexion-texto.nunca { color: var(--m-danger-text); }
    .usr-actividad { margin-top: .6rem; padding: .55rem .7rem; background: var(--m-surface-2); border-radius: 8px; font-size: .78rem; color: var(--m-muted); }
    .usr-actividad div + div { margin-top: .2rem; }
    .usr-actividad b { color: #343a40; font-weight: 700; }
    .usr-actividad .ua-accion { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    body.dark-mode .usr-actividad { background: var(--m-surface-2); }
    body.dark-mode .usr-actividad b { color: var(--m-text); }
    .usr-sugerencia { margin-top: .55rem; padding: .5rem .7rem; border-radius: 8px; font-size: .78rem; background: var(--m-warning-soft); color: var(--m-warning-text); }
    @media (max-width: 700px)  { .usr-stats { grid-template-columns: repeat(2, 1fr); } }

    .usr-card-body { padding: 1.1rem 1.1rem .2rem; flex: 1; }
    .usr-avatar-row { display: flex; align-items: center; gap: .7rem; margin-bottom: .5rem; }
    .usr-avatar { position: relative;
        width: 44px; height: 44px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
        font-weight: 800; font-size: 1.05rem; color: #fff; background: linear-gradient(135deg,var(--m-ink-mid),var(--m-ink-deep)); flex-shrink: 0;
    }
    .usr-conexion-dot {
        position: absolute; bottom: -1px; right: -1px; width: 13px; height: 13px; border-radius: 50%;
        background: #adb5bd; border: 2px solid #fff;
    }
    .usr-conexion-dot.online { background: var(--m-success); box-shadow: 0 0 0 2px rgba(46,204,113,.25); }
    body.dark-mode .usr-conexion-dot { border-color: var(--m-surface); }
    .usr-name-wrap { min-width: 0; }
    .usr-avatar img { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; }
    .usr-apodo { font-size: .8rem; font-weight: 700; color: var(--m-brand-text); margin-top: -.1rem; }
    .usr-name { font-weight: 800; color: var(--m-text); font-size: .98rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    body.dark-mode .usr-name { color: var(--m-text); }
    .usr-conexion-texto { font-size: .74rem; font-weight: 700; }
    .usr-conexion-texto.online { color: var(--m-success-text); }
    .usr-conexion-texto.offline { color: var(--m-muted); }
    body.dark-mode .usr-conexion-texto.online { color: var(--m-success-text); }
    .usr-card-row { display: flex; align-items: center; gap: .5rem; font-size: .83rem; color: var(--m-muted); padding: .28rem 0; }
    .usr-card-row i { width: 16px; color: var(--m-muted-2); }
    body.dark-mode .usr-card-row { color: var(--m-muted); }
    .usr-badges { display: flex; flex-wrap: wrap; gap: .3rem; margin-top: .6rem; }
    .usr-ventas-row {
        display: flex; align-items: center; justify-content: space-between; margin-top: .7rem;
        padding: .55rem .7rem; background: var(--m-success-soft); border-radius: 8px; font-size: .8rem;
    }
    body.dark-mode .usr-ventas-row { background: var(--m-success-soft); }
    .usr-ventas-row strong { color: var(--m-success-text); }
    body.dark-mode .usr-ventas-row strong { color: var(--m-success-text); }
</style>
@endpush

@section('content')

<div class="page-toolbar">
    <div>
        <h2><i class="fas fa-users mr-2 text-dark"></i>Usuarios del sistema</h2>
        <p>Cuentas de acceso y módulos asignados a cada persona</p>
    </div>
    <div class="toolbar-actions">
        <a href="{{ route('actividad.index') }}" class="btn btn-outline-secondary">
            <i class="fas fa-history mr-1"></i>Historial de actividad
        </a>
        <a href="{{ route('usuarios.create') }}" class="btn btn-primary">
            <i class="fas fa-plus mr-1"></i>Nuevo usuario
        </a>
    </div>
</div>

<div class="usr-stats">
    <div class="usr-stat total">
        <div class="us-icon"><i class="fas fa-users"></i></div>
        <div><div class="us-value">{{ $stats['total'] }}</div><div class="us-label">Usuarios</div></div>
    </div>
    <div class="usr-stat activos">
        <div class="us-icon"><i class="fas fa-check-circle"></i></div>
        <div><div class="us-value">{{ $stats['activos'] }}</div><div class="us-label">Activos</div></div>
    </div>
    <div class="usr-stat inactivos">
        <div class="us-icon"><i class="fas fa-ban"></i></div>
        <div><div class="us-value">{{ $stats['inactivos'] }}</div><div class="us-label">Inactivos</div></div>
    </div>
    <div class="usr-stat conectados">
        <div class="us-icon"><i class="fas fa-circle"></i></div>
        <div><div class="us-value">{{ $stats['conectados'] }}</div><div class="us-label">Conectados ahora</div></div>
    </div>
    <div class="usr-stat admins">
        <div class="us-icon"><i class="fas fa-user-shield"></i></div>
        <div><div class="us-value">{{ $stats['admins'] }}</div><div class="us-label">Admins</div></div>
    </div>
    <a href="{{ route('usuarios.index', ['actividad' => 'sin_actividad', 'estado' => 'activo']) }}" class="usr-stat sin-uso"
       title="Cuentas activas que no se usan hace {{ \App\Models\Usuario::DIAS_SIN_ACTIVIDAD }} días o más (o que nunca ingresaron)">
        <div class="us-icon"><i class="fas fa-user-clock"></i></div>
        <div><div class="us-value">{{ $stats['sin_actividad'] }}</div><div class="us-label">Sin uso {{ \App\Models\Usuario::DIAS_SIN_ACTIVIDAD }}+ días</div></div>
    </a>
</div>

<form method="GET" action="{{ route('usuarios.index') }}" class="filter-bar flex-wrap" style="gap:.6rem">
    <div class="search-box flex-grow-1" style="min-width:220px;">
        <i class="fas fa-search"></i>
        <input type="text" name="buscar" data-sugerencias="usuarios" autocomplete="off" class="form-control" placeholder="Buscar por nombre, apodo, usuario o correo..." value="{{ request('buscar') }}">
    </div>
    <label class="fb-label mb-0">Rol</label>
    <select name="rol" class="form-control" style="width:auto;" onchange="this.form.submit()">
        <option value="">Todos</option>
        @foreach($roles as $r)
            <option value="{{ $r->id }}" {{ request('rol') == $r->id ? 'selected' : '' }}>{{ ucfirst($r->nombre) }}</option>
        @endforeach
    </select>
    <label class="fb-label mb-0">Estado</label>
    <select name="estado" class="form-control" style="width:auto;" onchange="this.form.submit()">
        <option value="">Todos</option>
        <option value="activo"   {{ request('estado') === 'activo'   ? 'selected' : '' }}>Activo</option>
        <option value="inactivo" {{ request('estado') === 'inactivo' ? 'selected' : '' }}>Inactivo</option>
    </select>
    <label class="fb-label mb-0">Actividad</label>
    <select name="actividad" class="form-control" style="width:auto;" onchange="this.form.submit()">
        <option value="">Toda</option>
        <option value="en_linea"      {{ request('actividad') === 'en_linea'      ? 'selected' : '' }}>En línea ahora</option>
        <option value="activo"        {{ request('actividad') === 'activo'        ? 'selected' : '' }}>Activos (últimos {{ \App\Models\Usuario::DIAS_POCO_ACTIVO }} días)</option>
        <option value="poco_activo"   {{ request('actividad') === 'poco_activo'   ? 'selected' : '' }}>Poco activos ({{ \App\Models\Usuario::DIAS_POCO_ACTIVO }}–{{ \App\Models\Usuario::DIAS_SIN_ACTIVIDAD - 1 }} días)</option>
        <option value="sin_actividad" {{ request('actividad') === 'sin_actividad' ? 'selected' : '' }}>Sin actividad ({{ \App\Models\Usuario::DIAS_SIN_ACTIVIDAD }}+ días)</option>
        <option value="nunca"         {{ request('actividad') === 'nunca'         ? 'selected' : '' }}>Nunca ingresaron</option>
    </select>
    <button type="submit" class="btn btn-light"><i class="fas fa-filter mr-1"></i>Filtrar</button>
    @if(request('buscar') || request('rol') || request('estado') || request('actividad'))
        <a href="{{ route('usuarios.index') }}" class="btn btn-light text-muted"><i class="fas fa-times mr-1"></i>Limpiar</a>
    @endif
</form>

@if($usuarios->count() > 0)
<div class="card-grid">
    @foreach($usuarios as $u)
        @php
            $esAdmin = $u->rol->nombre === 'admin';
            $act = $u->estadoActividad();
        @endphp
        <div class="item-card clic-tarjeta {{ $u->estado !== 'activo' ? 'is-inactive' : '' }}" data-href="{{ route('usuarios.show', $u) }}" role="link" tabindex="0" aria-label="Ver ficha de {{ $u->nombre }}">
            <div class="item-card-body usr-card-body">
                <div class="usr-avatar-row">
                    <div class="usr-avatar">
                        @if($u->foto_url)<img src="{{ $u->foto_url }}" alt="Foto de {{ $u->nombre }}">@else{{ $u->iniciales }}@endif
                        <span class="usr-conexion-dot {{ $act['clave'] === 'en_linea' ? 'online' : $act['clave'] }}"
                            title="{{ $act['texto'] }}"></span>
                    </div>
                    <div class="usr-name-wrap">
                        <div class="usr-name">{{ $u->nombre }}</div>
                        @if($u->apodo)<div class="usr-apodo">{{ $u->apodo }}</div>@endif
                        @if($act['clave'] === 'en_linea')
                            <span class="usr-conexion-texto online"><i class="fas fa-circle mr-1" style="font-size:.55rem;"></i>En línea</span>
                        @elseif($act['clave'] === 'activo')
                            <span class="usr-conexion-texto activo">Activo · {{ $u->ultimo_acceso->diffForHumans() }}</span>
                        @else
                            <span class="usr-conexion-texto {{ $act['clave'] }}">{{ $act['texto'] }}</span>
                        @endif
                    </div>
                </div>

                <div class="usr-card-row"><i class="fas fa-user"></i>Usuario: {{ $u->usuario }}</div>

                <div class="usr-card-row"><i class="fas fa-envelope"></i>{{ $u->email }}</div>

                <div class="usr-badges">
                    <span class="badge-soft {{ $esAdmin ? 'badge-soft-danger' : 'badge-soft-secondary' }}">{{ ucfirst($u->rol->nombre) }}</span>
                    <span class="badge-soft {{ $u->estado === 'activo' ? 'badge-soft-success' : 'badge-soft-secondary' }}">{{ ucfirst($u->estado) }}</span>
                </div>

                <div class="mt-2">
                    @if($esAdmin)
                        <span class="usr-card-row" style="padding:0;"><i class="fas fa-infinity"></i>Acceso total al sistema</span>
                    @elseif($u->permisos->isEmpty())
                        <span class="usr-card-row" style="padding:0;color:#ced4da;font-style:italic;">Sin permisos asignados</span>
                    @else
                        <div class="usr-badges">
                            @foreach($u->resumenPermisos() as $r)
                                <span class="badge-soft badge-soft-info" title="{{ implode(', ', $r['pantallas']) }}">
                                    {{ $r['etiqueta'] }}@if($r['total'] > 1) · {{ $r['marcadas'] }}/{{ $r['total'] }}@endif
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="usr-actividad">
                    <div><i class="far fa-clock mr-1"></i>Último acceso:
                        <b>{{ $u->ultimo_acceso ? $u->ultimo_acceso->format('d/m/Y H:i') : 'nunca' }}</b></div>
                    @if($u->ultimaAccion)
                        <div class="ua-accion" title="{{ $u->ultimaAccion->descripcion }}"><i class="fas fa-bolt mr-1"></i>Última acción:
                            <b>{{ $u->ultimaAccion->descripcion }}</b> · {{ $u->ultimaAccion->created_at->diffForHumans() }}</div>
                    @else
                        <div><i class="fas fa-bolt mr-1"></i>Última acción: <span class="text-muted">sin registros todavía</span></div>
                    @endif
                </div>

                @if($u->estado === 'activo' && in_array($act['clave'], ['sin_actividad', 'nunca']) && auth()->id() !== $u->id)
                    <div class="usr-sugerencia">
                        <i class="fas fa-lightbulb mr-1"></i>
                        {{ $act['clave'] === 'nunca' ? 'Esta cuenta nunca se usó.' : 'No entra hace ' . $act['dias'] . ' días.' }}
                        Si ya no trabaja aquí, desactívala con el interruptor.
                    </div>
                @endif

                @if($u->ventas_count > 0)
                    <div class="usr-ventas-row">
                        <span><i class="fas fa-cash-register mr-1 text-muted"></i><strong>{{ $u->ventas_count }}</strong> venta(s) registrada(s)</span>
                        <span class="text-muted">Última: {{ \Illuminate\Support\Carbon::parse($u->ventas_max_fecha_venta)->format('d/m/Y') }}</span>
                    </div>
                @elseif($u->hasModulo('ventas') && !$esAdmin)
                    <div class="usr-ventas-row" style="background:var(--m-danger-soft);">
                        <span class="text-muted"><i class="fas fa-cash-register mr-1"></i>Todavía no ha atendido ninguna venta</span>
                    </div>
                @endif
            </div>

            <div class="item-card-footer">
                <form action="{{ route('usuarios.toggle-estado', $u) }}" method="POST">
                    @csrf @method('PUT')
                    @if(auth()->id() === $u->id)
                        <button type="submit" class="estado-switch {{ $u->estado === 'activo' ? 'activa' : '' }}" disabled title="No puedes desactivar tu propia cuenta">
                            <span class="track"></span>
                            <span class="txt">{{ $u->estado === 'activo' ? 'Activo' : 'Inactivo' }}</span>
                        </button>
                    @else
                        <button type="submit" class="estado-switch {{ $u->estado === 'activo' ? 'activa' : '' }}">
                            <span class="track"></span>
                            <span class="txt">{{ $u->estado === 'activo' ? 'Activo' : 'Inactivo' }}</span>
                        </button>
                    @endif
                </form>
                <div class="btn-icon-group">
                    <a href="{{ route('actividad.index', ['usuario' => $u->id]) }}" class="btn btn-icon btn-info" title="Ver historial de actividad">
                        <i class="fas fa-history"></i>
                    </a>
                    <a href="{{ route('usuarios.edit', ['usuario' => $u, 'volver' => request()->fullUrl()]) }}" class="btn btn-icon btn-warning" title="Editar">
                        <i class="fas fa-edit"></i>
                    </a>
                    @if(auth()->id() === $u->id)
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
                            if ($u->ventas_count > 0)      $usosUsuario[] = $u->ventas_count . ' venta(s)';
                            if ($u->compras_count > 0)     $usosUsuario[] = $u->compras_count . ' compra(s)';
                            if ($u->producciones_count > 0)$usosUsuario[] = $u->producciones_count . ' producción(es)';
                            if ($u->movimientos_count > 0) $usosUsuario[] = 'movimientos de inventario';
                            if ($u->kardex_count > 0)      $usosUsuario[] = 'movimientos de productos';
                            $tieneHistorialUsuario = count($usosUsuario) > 0;
                        @endphp
                        @if($tieneHistorialUsuario)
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
            </div>
        </div>
    @endforeach
</div>
<div class="mt-3">{{ $usuarios->links() }}</div>
@else
<div class="empty-state">
    <i class="fas fa-users"></i>
    <p>{{ request('buscar') || request('rol') || request('estado') || request('actividad') ? 'Ningún usuario coincide con ese filtro' : 'No hay usuarios registrados' }}</p>
    <a href="{{ route('usuarios.create') }}" class="btn btn-primary"><i class="fas fa-plus mr-1"></i>Crear el primero</a>
</div>
@endif

@endsection
