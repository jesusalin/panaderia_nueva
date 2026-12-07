@push('styles')
<style>
    .usuario-form-card { border: none; border-radius: 14px; box-shadow: 0 4px 24px rgba(0,0,0,.06); overflow: hidden; }
    .usuario-form-header {
        background: linear-gradient(135deg, var(--m-ink-deep) 0%, var(--m-ink-mid) 60%, var(--m-brand) 100%);
        color: #fff; padding: 1.75rem 2rem; display: flex; align-items: center; gap: 1rem;
    }
    .usuario-avatar {
        width: 56px; height: 56px; border-radius: 50%; background: rgba(255,255,255,.15);
        border: 2px solid rgba(255,255,255,.35); display: flex; align-items: center; justify-content: center;
        font-size: 1.4rem; font-weight: 800; flex-shrink: 0; transition: all .15s;
    }
    .usuario-form-header h5 { margin: 0; font-weight: 800; }
    .usuario-form-header p { margin: 0; opacity: .75; font-size: .85rem; }
    .usuario-form-body { padding: 1.5rem; }

    .section-label {
        display: block; font-weight: 800; font-size: .78rem; color: var(--m-brand-text); margin: 1.75rem 0 .9rem;
        border-bottom: 2px solid var(--m-brand-soft); padding-bottom: .5rem;
    }
    .section-label:first-child { margin-top: 0; }
    .section-label i { opacity: .8; }

    .form-control { border-radius: 10px; border: 1.5px solid var(--m-border); }
    .form-control:focus { border-color: var(--m-brand); box-shadow: 0 0 0 3px color-mix(in srgb, var(--m-brand) 12%, transparent); }

    .field-warning {
        display: flex; gap: .6rem; align-items: flex-start; background: var(--m-warning-soft); border: 1px solid var(--m-warning-soft);
        color: var(--m-warning-text); border-radius: 10px; padding: .65rem .9rem; font-size: .8rem; margin-top: .4rem;
    }
    .field-warning i { margin-top: .15rem; }

    .usuario-avatar.avatar-usuario { background: rgba(255,255,255,.15); }
    .clave-olvido { display: flex; gap: .8rem; align-items: center; background: #f1f7fd; border: 1px solid #d6e7f7; color: #2c4a66;
        border-radius: 10px; padding: .7rem 1rem; font-size: .82rem; margin-top: .6rem; }
    .clave-olvido > i { font-size: 1.2rem; color: var(--m-info); }
    .clave-olvido .btn { white-space: nowrap; margin-left: auto; }
    @media (max-width: 576px) { .clave-olvido { flex-wrap: wrap; } }
    body.dark-mode .clave-olvido { background: var(--m-info-soft); border-color: var(--m-border); color: var(--m-info-text); }
    .password-wrap { position: relative; }
    .password-wrap .toggle-pass {
        position: absolute; right: .9rem; top: 50%; transform: translateY(-50%);
        cursor: pointer; color: var(--m-muted-2);
    }
    .password-wrap .toggle-pass:hover { color: var(--m-text-2); }

    .permisos-grid {
        display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: .75rem;
    }
    .permiso-card {
        position: relative; display: flex; align-items: center; gap: .75rem;
        border: 1.5px solid var(--m-border); border-radius: 12px; padding: .85rem 1rem;
        cursor: pointer; transition: all .15s; margin: 0; background: var(--m-surface);
    }
    .permiso-card:hover { border-color: var(--m-brand-light); background: var(--m-brand-soft); }
    .permiso-card input { position: absolute; opacity: 0; pointer-events: none; }
    .permiso-icon {
        width: 36px; height: 36px; border-radius: 9px; background: var(--m-surface-3); color: var(--m-muted);
        display: flex; align-items: center; justify-content: center; flex-shrink: 0; transition: all .15s;
    }
    .permiso-texto { font-size: .87rem; font-weight: 600; color: var(--m-text-2); flex: 1; }
    .permiso-check {
        width: 20px; height: 20px; border-radius: 50%; border: 1.5px solid var(--m-border-strong);
        display: flex; align-items: center; justify-content: center; flex-shrink: 0; transition: all .15s;
    }
    .permiso-check i { font-size: .6rem; color: transparent; }
    .permiso-card input:checked ~ .permiso-check { background: var(--m-brand); border-color: var(--m-brand); }
    .permiso-card input:checked ~ .permiso-check i { color: #fff; }
    .permiso-card input:checked ~ .permiso-icon { background: var(--m-brand); color: #fff; }
    .permiso-card:has(input:checked) { border-color: var(--m-brand); background: var(--m-brand-soft); }

    .alert-admin-total {
        display: none; align-items: center; background: #eef2ff; color: #3b4fb8; border: 1px solid #d6ddfb;
        border-radius: 10px; padding: .7rem 1rem; font-size: .83rem; margin-top: .9rem;
    }

    .form-actions { display: flex; justify-content: flex-end; gap: .6rem; margin-top: 2rem; padding-top: 1.25rem; border-top: 1px solid #f0f0f0; }

    /* ===== Modo oscuro ===== */
    body.dark-mode .section-label { color: var(--m-brand-text); border-bottom-color: var(--m-border); }

    body.dark-mode .form-control { background: var(--m-surface-2); border-color: var(--m-border); color: var(--m-text); }
    body.dark-mode .form-control:focus { background: var(--m-surface-2); }

    body.dark-mode .field-warning { background: var(--m-warning-soft); border-color: rgba(243,156,18,.3); color: var(--m-warning-text); }

    body.dark-mode .password-wrap .toggle-pass { color: var(--m-muted-2); }
    body.dark-mode .password-wrap .toggle-pass:hover { color: var(--m-text-2); }

    body.dark-mode .permiso-card { background: var(--m-surface-2); border-color: var(--m-border); }
    body.dark-mode .permiso-card:hover { border-color: var(--m-brand); background: var(--m-surface-2); }
    body.dark-mode .permiso-icon { background: var(--m-border); color: var(--m-muted); }
    body.dark-mode .permiso-texto { color: var(--m-text-2); }
    body.dark-mode .permiso-check { border-color: var(--m-border-strong); }
    body.dark-mode .permiso-card:has(input:checked) { background: color-mix(in srgb, var(--m-brand) 14%, transparent); border-color: var(--m-brand); }

    body.dark-mode .alert-admin-total { background: rgba(59,79,184,.16); color: #a8b6ff; border-color: rgba(59,79,184,.35); }

    body.dark-mode .form-actions { border-top-color: var(--m-border); }
</style>
@endpush
