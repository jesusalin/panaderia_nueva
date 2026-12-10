@extends('layouts.app')
@section('title', 'Apariencia')
@section('breadcrumb') <li class="breadcrumb-item active">Apariencia</li> @endsection

@push('styles')
<style>
    .ap-grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.1fr); gap: 1.2rem; align-items: start; }
    @media (max-width: 991px) { .ap-grid { grid-template-columns: minmax(0, 1fr); } }
    .ap-card { background: var(--m-surface); border: 1px solid var(--m-border); border-radius: var(--m-radius); padding: 1.3rem 1.4rem; }
    .ap-card h5 { font-size: 1rem; font-weight: 750; margin: 0 0 .2rem; }
    .ap-card > p { font-size: .84rem; color: var(--m-muted); margin: 0 0 1rem; }

    .ap-actual { display: flex; align-items: center; gap: 1rem; margin-bottom: 1.1rem; }
    .ap-actual img { width: 84px; height: 84px; border-radius: 50%; object-fit: cover; background: #000; box-shadow: 0 0 0 2px rgba(224, 165, 38, .55); }
    .ap-actual b { display: block; font-size: .92rem; }
    .ap-actual span { font-size: .8rem; color: var(--m-muted); }

    .ap-subir { display: block; border: 1.5px dashed var(--m-border-strong); border-radius: var(--m-radius); padding: 1rem; text-align: center; cursor: pointer; color: var(--m-text-2); margin: 0; }
    .ap-subir:hover, .ap-subir:focus-within { border-color: var(--m-brand); background: var(--m-brand-soft); }
    .ap-subir i { font-size: 1.3rem; color: var(--m-brand-text); display: block; margin-bottom: .3rem; }
    .ap-subir b { display: block; font-size: .9rem; }
    .ap-subir small { color: var(--m-muted); }
    .ap-enlace { margin: .8rem 0 .2rem; }
    .ap-enlace-o { display: flex; align-items: center; gap: .5rem; font-size: .78rem; color: var(--m-muted); margin-bottom: .4rem; }
    .ap-enlace-o::before, .ap-enlace-o::after { content: ""; flex: 1; height: 1px; background: var(--m-border); }
    .ap-subir input { position: absolute; width: 1px; height: 1px; opacity: 0; }
    .ap-consejos { font-size: .8rem; color: var(--m-muted); margin: .8rem 0 0; padding-left: 1.1rem; }
    .ap-acciones { display: flex; gap: .6rem; justify-content: flex-end; flex-wrap: wrap; margin-top: 1.1rem; padding-top: 1rem; border-top: 1px solid var(--m-border); }

    /* Vista previa: cómo se verá en el menú, en el inicio de sesión y en la pestaña */
    .ap-previas { display: grid; gap: .9rem; }
    .ap-previa small { display: block; font-size: .76rem; font-weight: 650; color: var(--m-muted); margin-bottom: .35rem; }
    .pv-menu { background: var(--m-ink-deep); border-radius: var(--m-radius); padding: .85rem 1rem; display: flex; align-items: center; gap: .6rem; color: #fff; max-width: 260px; }
    .pv-menu img { width: 38px; height: 38px; border-radius: 50%; object-fit: cover; background: #000; box-shadow: 0 0 0 1.5px rgba(224, 165, 38, .55); }
    .pv-menu b { font-size: 1.05rem; font-weight: 800; line-height: 1; }
    .pv-menu span { display: block; font-size: .7rem; opacity: .75; }
    .pv-login { border-radius: var(--m-radius); padding: 1.4rem 1rem; text-align: center; color: #fff;
        background: radial-gradient(ellipse 60% 80% at 50% 50%, #1B2350 0%, rgba(27,35,80,.85) 50%, rgba(27,35,80,.3) 100%), var(--m-papel-login) 0 0 / 440px 440px repeat, #1B2350; }
    .pv-login img { width: 72px; height: 72px; border-radius: 50%; object-fit: cover; background: #000; box-shadow: 0 0 0 2px rgba(224, 165, 38, .55); }
    .pv-login b { display: block; font-size: 1.25rem; font-weight: 800; margin-top: .5rem; font-variation-settings: 'wdth' 115; }
    .pv-tab { display: inline-flex; align-items: center; gap: .5rem; background: var(--m-surface-2); border: 1px solid var(--m-border); border-bottom: 0; border-radius: 9px 9px 0 0; padding: .45rem .9rem; font-size: .8rem; color: var(--m-text-2); }
    .pv-tab img { width: 16px; height: 16px; border-radius: 3px; object-fit: cover; }
    .ap-mov { margin-top: 1.2rem; display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; }
    .ap-mov > div > p { margin: 0; font-size: .84rem; color: var(--m-muted); }
    .ap-mov-form { display: flex; align-items: center; gap: .8rem; }
    .ap-mov-estado { font-size: .8rem; font-weight: 700; color: var(--m-muted); }
    .ap-mov-estado.on { color: var(--m-success-text, var(--m-success)); }
    .ap-nota { font-size: .8rem; color: var(--m-muted); margin-top: .9rem; }
</style>
@endpush

@section('content')
<div class="page-toolbar">
    <div>
        <h2><i class="fas fa-palette mr-2 text-primary"></i>Apariencia</h2>
        <p>El logo de la panadería y el movimiento de los adornos</p>
    </div>
</div>

<div class="ap-grid">
    <div class="ap-card">
        <h5>Logo</h5>
        <p>Sube la imagen y guarda. Se cambia para todos los usuarios al instante.</p>

        <div class="ap-actual">
            <img src="{{ \App\Support\Marca::logoUrl() }}" alt="Logo actual">
            <div>
                <b>{{ $personalizado ? 'Logo subido' : 'Logo original' }}</b>
                <span>{{ $personalizado ? 'Es el que subió el administrador.' : 'Es el que viene con el sistema.' }}</span>
            </div>
        </div>

        <form action="{{ route('apariencia.logo.guardar') }}" method="POST" enctype="multipart/form-data" id="apForm">
            @csrf
            <label class="ap-subir">
                <i class="fas fa-cloud-upload-alt"></i>
                <b id="apNombre">Elegir imagen del logo</b>
                <small>JPG, PNG o WEBP · hasta 2 MB</small>
                <input type="file" name="logo" id="apArchivo" accept="image/png,image/jpeg,image/webp">
            </label>
            @error('logo')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            <div class="ap-enlace">
                <span class="ap-enlace-o">o pega el enlace de una imagen</span>
                <div class="input-group">
                    <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-link"></i></span></div>
                    <input type="url" name="logo_url" id="apUrl" class="form-control @error('logo_url') is-invalid @enderror"
                           value="{{ old('logo_url') }}" placeholder="https://…/logo.png" inputmode="url" autocomplete="off">
                </div>
                @error('logo_url')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <ul class="ap-consejos">
                <li>Mejor si es <b>cuadrada</b> (por ejemplo 300 × 300 px): se muestra dentro de un círculo.</li>
                <li>Deja un poco de margen alrededor del dibujo para que no se corten los bordes.</li>
            </ul>
            <div class="ap-acciones">
                @if($personalizado)
                    <button type="submit" form="apQuitar" class="btn btn-outline-secondary mr-auto">Volver al logo original</button>
                @endif
                <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('dashboard') }}" class="btn btn-outline-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary" id="apGuardar" disabled><i class="fas fa-save mr-1"></i>Guardar logo</button>
            </div>
        </form>
        @if($personalizado)
            <form action="{{ route('apariencia.logo.quitar') }}" method="POST" id="apQuitar" class="js-confirm"
                data-confirm-title="¿Volver al logo original?"
                data-confirm="Se borra el logo que subiste y vuelve a salir el que viene con el sistema.">
                @csrf @method('DELETE')
            </form>
        @endif
    </div>

    <div class="ap-card">
        <h5>Así se verá</h5>
        <p id="apEstado">Es el logo de ahora. Al elegir una imagen, aquí ves el cambio antes de guardar.</p>
        <div class="ap-previas">
            <div class="ap-previa">
                <small>Menú lateral</small>
                <div class="pv-menu"><img src="{{ \App\Support\Marca::logoUrl() }}" alt="" class="js-previa"><div><b>Muruwasi</b><span>Panadería</span></div></div>
            </div>
            <div class="ap-previa">
                <small>Inicio de sesión</small>
                <div class="pv-login"><img src="{{ \App\Support\Marca::logoUrl() }}" alt="" class="js-previa"><b>Muruwasi</b></div>
            </div>
            <div class="ap-previa">
                <small>Pestaña del navegador</small>
                <div class="pv-tab"><img src="{{ \App\Support\Marca::faviconUrl() }}" alt="" class="js-previa">Muruwasi</div>
            </div>
        </div>
        <p class="ap-nota">Si después de guardar ves el logo anterior en la pestaña, recarga la página (Ctrl + F5): el navegador guarda ese ícono un rato.</p>
    </div>
</div>
<div class="ap-card ap-mov">
    <div>
        <h5>Movimiento de los adornos</h5>
        <p>Los postres del fondo y las espigas de trigo se mueven suavemente. Si distrae o la computadora es lenta, apágalo.</p>
    </div>
    <form action="{{ route('apariencia.animaciones') }}" method="POST" class="ap-mov-form">
        @csrf
        <input type="hidden" name="animados" value="{{ $animados ? 0 : 1 }}">
        <button type="submit" class="btn {{ $animados ? 'btn-outline-secondary' : 'btn-primary' }}">
            <i class="fas {{ $animados ? 'fa-pause' : 'fa-play' }} mr-1"></i>{{ $animados ? 'Detener el movimiento' : 'Activar el movimiento' }}
        </button>
        <span class="ap-mov-estado {{ $animados ? 'on' : '' }}">{{ $animados ? 'En movimiento' : 'Quieto' }}</span>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var archivo = document.getElementById('apArchivo');
    var guardar = document.getElementById('apGuardar');
    var nombre = document.getElementById('apNombre');
    var estado = document.getElementById('apEstado');
    archivo.addEventListener('change', function () {
        var f = archivo.files[0];
        guardar.disabled = true;
        if (!f) return;
        if (!/^image\/(png|jpe?g|webp)$/.test(f.type)) {
            estado.textContent = 'Ese archivo no es una imagen JPG, PNG o WEBP. Elige otro.'; estado.style.color = 'var(--m-danger-text)';
            archivo.value = ''; return;
        }
        if (f.size > 2 * 1024 * 1024) {
            estado.textContent = 'La imagen pesa más de 2 MB. Elige una más liviana.'; estado.style.color = 'var(--m-danger-text)';
            archivo.value = ''; return;
        }
        var url = URL.createObjectURL(f);
        document.querySelectorAll('.js-previa').forEach(function (img) { img.src = url; });
        nombre.textContent = f.name;
        estado.textContent = 'Así se verá el logo nuevo. Pulsa "Guardar logo" para dejarlo.'; estado.style.color = '';
        guardar.disabled = false;
        urlIn.value = '';
    });

    // Logo por enlace: vista previa al momento; el servidor la descarga al guardar
    var urlIn = document.getElementById('apUrl'), t;
    urlIn.addEventListener('input', function () {
        clearTimeout(t);
        var url = urlIn.value.trim();
        t = setTimeout(function () {
            guardar.disabled = true;
            if (!/^https?:\/\//i.test(url)) { estado.textContent = url ? 'Pega un enlace que empiece con http:// o https://' : ''; return; }
            var img = new Image();
            img.onload = function () {
                document.querySelectorAll('.js-previa').forEach(function (el) { el.src = url; });
                archivo.value = ''; nombre.textContent = 'Elegir imagen del logo';
                estado.textContent = 'Así se verá el logo nuevo. Pulsa "Guardar logo" para dejarlo.'; estado.style.color = '';
                guardar.disabled = false;
            };
            img.onerror = function () {
                estado.textContent = 'Ese enlace no muestra una imagen. Copia la dirección de la imagen, no la de la página.';
                estado.style.color = 'var(--m-danger-text)';
            };
            img.src = url;
        }, 350);
    });
    if (urlIn.value) urlIn.dispatchEvent(new Event('input'));
})();
</script>
@endpush
