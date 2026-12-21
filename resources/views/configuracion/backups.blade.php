@extends('layouts.app')

@section('title', 'Copias de seguridad | DIZANY')

@section('header-back')
<button class="btn-header-back" type="button" onclick="history.back()">
    <x-ui.icon name="arrow-left" size="16" />
</button>
@endsection

@section('header-title', 'Copias de seguridad')

@section('header-buttons')
<form method="POST" action="{{ route('backups.store') }}" id="header-backup-form">
    @csrf
    <button class="btn-gasto" type="submit" data-backup-create>
        <x-ui.icon name="database" size="15" />
        <span class="btn-text">Copia rápida</span>
    </button>
</form>
<form method="POST" action="{{ route('backups.download-complete-now') }}" @unless($hasCloudSync ?? false) target="_blank" @endunless @if($hasCloudSync ?? false) data-backup-complete-cloud @endif>
    @csrf
    <button class="btn-gasto" type="submit" title="{{ ($hasCloudSync ?? false) ? 'Generar respaldo completo y subirlo en segundo plano a MEGA' : 'Descargar todo al equipo y conservar el SQL en el servidor' }}">
        <x-ui.icon name="{{ ($hasCloudSync ?? false) ? 'upload' : 'download' }}" size="15" />
        <span class="btn-text">{{ ($hasCloudSync ?? false) ? 'Copia completa' : 'Descargar completa' }}</span>
    </button>
</form>
@endsection

@section('content')
@php
    $lastBackup = $backups->first();
    $lastBackupAt = $lastBackup ? \Carbon\Carbon::createFromTimestamp($lastBackup['created_at']) : null;
    $backupIsOld = ! $lastBackupAt || $lastBackupAt->lt(now()->subDays(7));
@endphp

<section class="container-fluid py-3 px-3 px-lg-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 ds-anim-reveal">
        <div>
            <div class="ds-page-eyebrow mb-1">Protección de datos</div>
            <h1 class="ds-page-title mb-1">Respalda la información del sistema</h1>
            <p class="ds-page-subtitle mb-0">Guarda una copia rápida o descarga a tu equipo la base de datos junto con fotografías, comprobantes y archivos de SUNAT.</p>
        </div>
        <div class="d-flex flex-wrap gap-2 d-md-none">
            <form method="POST" action="{{ route('backups.store') }}">
                @csrf
                <x-ui.button type="submit" variant="primary" data-backup-create>
                    <x-ui.icon name="database" size="15" /> Copia rápida
                </x-ui.button>
            </form>
            <form method="POST" action="{{ route('backups.download-complete-now') }}" @unless($hasCloudSync ?? false) target="_blank" @endunless @if($hasCloudSync ?? false) data-backup-complete-cloud @endif>
                @csrf
                <x-ui.button type="submit" variant="outline">
                    <x-ui.icon name="{{ ($hasCloudSync ?? false) ? 'upload' : 'download' }}" size="15" /> {{ ($hasCloudSync ?? false) ? 'Copia completa' : 'Descargar completa' }}
                </x-ui.button>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-4 ds-anim-reveal">
        <div class="col-12 col-md-6">
            <x-ui.kpi
                label="Última copia"
                :value="$lastBackupAt ? $lastBackupAt->format('d/m/Y · H:i') : 'Sin copias aún'"
                :meta="$backupIsOld ? 'Es recomendable crear una copia ahora.' : 'La base de datos está respaldada recientemente.'"
                :icon="$backupIsOld ? 'triangle-alert' : 'shield-check'"
                :tone="$backupIsOld ? 'warning' : 'success'"
            />
        </div>
        <div class="col-12 col-md-6">
            <x-ui.kpi
                label="Almacenamiento"
                value="Privado y local"
                meta="Los archivos no son accesibles desde el catálogo público."
                icon="lock"
                tone="primary"
            />
        </div>
    </div>

    <x-ui.card title="Restaurar copia completa (.zip)" subtitle="Selecciona un respaldo completo (.zip) desde tu equipo para restaurar la base de datos y todos tus archivos multimedia, comprobantes y SUNAT." class="mb-4 ds-anim-reveal">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="small text-muted">
                <x-ui.icon name="shield-check" size="15" class="text-primary me-1" />
                La subida se realiza por fragmentos con barra de progreso en tiempo real para evitar cortes sin importar el tamaño del archivo.
            </div>
            <div>
                <input type="file" id="restore-complete-zip-input" accept=".zip,application/zip,application/x-zip-compressed" class="d-none">
                <x-ui.button type="button" variant="outline" id="btn-restore-complete-zip">
                    <x-ui.icon name="upload" size="15" /> Restaurar copia de seguridad
                </x-ui.button>
            </div>
        </div>
    </x-ui.card>

    <div id="cloud-sync-banner" class="cloud-sync-banner d-none mb-4" role="status" aria-live="polite">
        <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap">
            <div class="d-flex align-items-center gap-3 flex-grow-1 min-w-0">
                <span id="cloud-sync-icon" class="cloud-sync-icon is-running" aria-hidden="true">
                    <x-ui.icon name="refresh-cw" size="18" />
                </span>
                <div class="flex-grow-1 min-w-0">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                        <strong id="cloud-sync-title" class="small text-truncate">Sincronizando respaldo con MEGA</strong>
                        <span id="cloud-sync-percent" class="badge rounded-pill text-bg-primary">10%</span>
                    </div>
                    <div id="cloud-sync-stage" class="small text-muted text-truncate mb-2">Preparando respaldo para la nube...</div>
                    <div class="cloud-sync-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="10">
                        <span id="cloud-sync-bar" style="width: 10%"></span>
                    </div>
                </div>
            </div>
            <button type="button" id="cloud-sync-close" class="btn-close d-none" aria-label="Cerrar aviso"></button>
        </div>
    </div>

    <x-ui.card title="Historial de copias" :subtitle="$backups->count() . ' ' . ($backups->count() === 1 ? 'archivo guardado' : 'archivos guardados')">
        @if($backups->isEmpty())
            <x-ui.empty
                icon="database"
                title="Aún no tienes copias de seguridad"
                description="Crea la primera para proteger la información actual del sistema."
            />
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 ui-table text-nowrap">
                    <thead>
                        <tr>
                            <th>Archivo</th>
                            <th>Fecha y hora</th>
                            <th>Tamaño</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($backups as $backup)
                            @php
                                $createdAt = \Carbon\Carbon::createFromTimestamp($backup['created_at']);
                                $bytes = $backup['size'];
                                $size = $bytes >= 1048576
                                    ? number_format($bytes / 1048576, 2) . ' MB'
                                    : number_format(max($bytes / 1024, 0.01), 2) . ' KB';
                            @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="d-inline-flex align-items-center justify-content-center rounded-3 flex-shrink-0 {{ $backup['emergency'] ? 'bg-warning-subtle text-warning' : 'bg-primary-subtle text-primary' }}" style="width: 34px; height: 34px;">
                                            <x-ui.icon :name="$backup['emergency'] ? 'shield-alert' : ($backup['archive_size'] ? 'archive' : 'database')" size="16" />
                                        </span>
                                        <div>
                                            <strong class="d-block">{{ $backup['name'] }}</strong>
                                            <small class="text-muted">{{ $backup['emergency'] ? 'Estado anterior a una restauración' : ($backup['archive_size'] ? 'Respaldo completo disponible' : 'Solo base de datos') }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $createdAt->format('d/m/Y') }} <small class="text-muted">{{ $createdAt->format('H:i') }}</small></td>
                                <td>{{ $size }}</td>
                                <td>
                                    <x-ui.badge :variant="$backup['emergency'] ? 'warning' : 'success'">
                                        <x-ui.icon :name="$backup['emergency'] ? 'shield-alert' : 'check'" size="13" />
                                        {{ $backup['emergency'] ? 'Copia de emergencia' : 'Disponible' }}
                                    </x-ui.badge>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <a href="{{ route('backups.download', $backup['name']) }}" class="btn-soft btn-soft-primary btn-sm" title="Descargar copia">
                                            <x-ui.icon name="download" size="14" />
                                        </a>
                                        @if($backup['archive_size'])
                                            <a href="{{ route('backups.download-complete', $backup['name']) }}" class="btn-soft btn-soft-info btn-sm" title="Descargar copia completa (base, imágenes y archivos)">
                                                <x-ui.icon name="archive" size="14" />
                                            </a>
                                        @endif
                                        @if($backup['restorable'])
                                            <button type="button" class="btn-soft btn-soft-warning btn-sm"
                                                    data-backup-restore
                                                    data-url="{{ route('backups.restore', $backup['name']) }}"
                                                    data-name="{{ $backup['name'] }}"
                                                    title="Restaurar esta copia">
                                                <x-ui.icon name="rotate-ccw" size="14" />
                                            </button>
                                        @else
                                            <button type="button" class="btn-soft btn-soft-secondary btn-sm" disabled title="Esta copia solo puede descargarse">
                                                <x-ui.icon name="rotate-ccw" size="14" />
                                            </button>
                                        @endif
                                        <form method="POST" action="{{ route('backups.destroy', $backup['name']) }}" class="d-inline" data-backup-delete>
                                            @csrf
                                            <button type="submit" class="btn-soft btn-soft-danger btn-sm" title="Eliminar copia">
                                                <x-ui.icon name="trash-2" size="14" />
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>
</section>
@endsection

@push('styles')
<style>
.backup-progress-modal{display:flex;flex-direction:column;align-items:center;gap:10px;padding:6px 4px}
.backup-progress-icon{width:52px;height:52px;border-radius:16px;display:grid;place-items:center;background:rgba(37,99,235,.12);color:#2563eb}
.backup-progress-icon.is-restore{background:rgba(245,158,11,.15);color:#d97706}
.backup-progress-icon.is-complete{background:rgba(16,185,129,.15);color:#059669}
.backup-progress-track{width:100%;height:10px;border-radius:999px;background:rgba(148,163,184,.25);overflow:hidden}
#backup-progress-bar{display:block;height:100%;border-radius:999px;background:linear-gradient(90deg,#2563eb,#10b981);transition:width .25s ease}
.backup-restore-warning{text-align:left;font-size:.92rem}
.backup-restore-warning label{display:block;font-weight:600;margin-top:10px;margin-bottom:4px}
.backup-sensitive-input{-webkit-text-security:disc}
.cloud-sync-banner{padding:14px 16px;border-radius:16px;border:1px solid var(--ds-border,rgba(148,163,184,.28));background:var(--ds-surface,rgba(255,255,255,.85));box-shadow:0 8px 20px rgba(15,23,42,.06)}
.cloud-sync-icon{width:38px;height:38px;border-radius:12px;display:grid;place-items:center;flex-shrink:0;background:rgba(37,99,235,.12);color:#2563eb}
.cloud-sync-icon.is-running .dz-icon{animation:cloudSyncSpin 1.15s linear infinite}
.cloud-sync-icon.is-done{background:rgba(16,185,129,.15);color:#059669}
.cloud-sync-icon.is-error{background:rgba(239,68,68,.15);color:#dc2626}
.cloud-sync-track{width:100%;height:7px;border-radius:999px;background:rgba(148,163,184,.22);overflow:hidden}
#cloud-sync-bar{display:block;height:100%;border-radius:999px;background:linear-gradient(90deg,#2563eb,#10b981);transition:width .3s ease}
.cloud-sync-banner.is-error #cloud-sync-bar{background:#dc2626}
@keyframes cloudSyncSpin{from{transform:rotate(0deg)}to{transform:rotate(360deg)}}
</style>
@endpush

@push('scripts')
<script>
document.querySelectorAll('[data-backup-create]').forEach((button) => {
    button.closest('form')?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const form = event.currentTarget;
        const buttons = document.querySelectorAll('[data-backup-create]');
        buttons.forEach(item => item.disabled = true);

        let progress = 8;
        let timer;

        const modal = Swal.fire({
            title: 'Creando copia de seguridad',
            html: `
                <div class="backup-progress-modal">
                    <div class="backup-progress-icon"><i data-lucide="database" width="22" height="22" class="dz-icon"></i></div>
                    <p id="backup-progress-message">Preparando la información del sistema…</p>
                    <div class="backup-progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="8">
                        <span id="backup-progress-bar" style="width:8%"></span>
                    </div>
                    <strong id="backup-progress-value">8%</strong>
                    <small>No cierres esta ventana hasta que finalice el proceso.</small>
                </div>`,
            showConfirmButton: false,
            allowOutsideClick: false,
            allowEscapeKey: false,
            keydownListenerCapture: true,
            didOpen: () => {
                window.DizanyUI?.refreshIcons(Swal.getPopup());
                timer = window.setInterval(() => {
                    progress = Math.min(92, progress + (progress < 55 ? 7 : progress < 80 ? 4 : 1));
                    updateBackupProgress(progress);
                }, 450);
            }
        });

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            const data = await response.json();
            if (!response.ok || !data.success) throw new Error(data.message || 'No se pudo crear la copia.');

            window.clearInterval(timer);
            updateBackupProgress(100, '¡Base de datos respaldada correctamente!');
            document.querySelector('.backup-progress-icon')?.classList.add('is-complete');
            await new Promise(resolve => window.setTimeout(resolve, 900));
            Swal.close();
            await modal;
            startCloudStatusPolling();
            window.location.reload();
        } catch (error) {
            window.clearInterval(timer);
            Swal.fire({
                icon: 'error',
                title: 'No se pudo crear la copia',
                text: error.message || 'Ocurrió un error inesperado.',
                confirmButtonText: 'Entendido'
            });
            buttons.forEach(item => item.disabled = false);
        }
    });
});

function updateBackupProgress(value, message = null) {
    const bar = document.getElementById('backup-progress-bar');
    const label = document.getElementById('backup-progress-value');
    const track = document.querySelector('.backup-progress-track');
    const messageElement = document.getElementById('backup-progress-message');
    if (bar) bar.style.width = `${value}%`;
    if (label) label.textContent = `${value}%`;
    if (track) track.setAttribute('aria-valuenow', String(value));
    if (message && messageElement) messageElement.textContent = message;
}

document.querySelectorAll('[data-backup-delete]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const result = await Swal.fire({
            icon: 'warning',
            title: '¿Eliminar esta copia?',
            text: 'Esta acción no se puede deshacer.',
            showCancelButton: true,
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#dc3545'
        });
        if (result.isConfirmed) form.submit();
    });
});

document.querySelectorAll('[data-backup-restore]').forEach((button) => {
    button.addEventListener('click', async () => {
        const result = await Swal.fire({
            icon: 'warning',
            title: 'Restaurar base de datos',
            html: `
                <div class="backup-restore-warning">
                    <p>El sistema volverá al estado de <strong>${button.dataset.name}</strong>.</p>
                    <p>Antes se creará automáticamente una copia de emergencia.</p>
                    <label for="restore-password">Contraseña del administrador</label>
                    <input id="restore-password" class="swal2-input backup-sensitive-input" type="text"
                           autocomplete="off" autocapitalize="none" spellcheck="false"
                           data-form-type="other" data-lpignore="true" data-1p-ignore data-bwignore>
                    <label for="restore-confirmation">Escribe <strong>RESTAURAR</strong></label>
                    <input id="restore-confirmation" class="swal2-input" type="text" autocomplete="off">
                </div>`,
            showCancelButton: true,
            confirmButtonText: 'Restaurar ahora',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#dc3545',
            focusConfirm: false,
            preConfirm: () => {
                const password = document.getElementById('restore-password').value;
                const confirmation = document.getElementById('restore-confirmation').value;
                if (!password || confirmation !== 'RESTAURAR') {
                    Swal.showValidationMessage('Ingresa tu contraseña y escribe RESTAURAR exactamente.');
                    return false;
                }
                return { password, confirmation };
            }
        });

        if (!result.isConfirmed) return;

        let progress = 6;
        let timer;

        const progressModal = Swal.fire({
            title: 'Restaurando copia de seguridad',
            html: `
                <div class="backup-progress-modal">
                    <div class="backup-progress-icon is-restore"><i data-lucide="rotate-ccw" width="22" height="22" class="dz-icon"></i></div>
                    <p id="backup-progress-message">Creando una copia de emergencia…</p>
                    <div class="backup-progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="6">
                        <span id="backup-progress-bar" style="width:6%"></span>
                    </div>
                    <strong id="backup-progress-value">6%</strong>
                    <small>No cierres ni recargues esta ventana durante la restauración.</small>
                </div>`,
            showConfirmButton: false,
            allowOutsideClick: false,
            allowEscapeKey: false,
            keydownListenerCapture: true,
            didOpen: () => {
                window.DizanyUI?.refreshIcons(Swal.getPopup());
                timer = window.setInterval(() => {
                    progress = Math.min(92, progress + (progress < 45 ? 6 : progress < 75 ? 3 : 1));
                    const message = progress < 45
                        ? 'Creando una copia de emergencia…'
                        : progress < 82
                            ? 'Restaurando la base de datos…'
                            : 'Verificando la información restaurada…';
                    updateBackupProgress(progress, message);
                }, 550);
            }
        });

        try {
            const payload = new FormData();
            payload.set('_token', '{{ csrf_token() }}');
            payload.set('password', result.value.password);
            payload.set('confirmation', result.value.confirmation);

            const response = await fetch(button.dataset.url, {
                method: 'POST',
                body: payload,
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            const data = await response.json();
            if (!response.ok || !data.success) throw new Error(data.message || 'No se pudo restaurar la copia.');

            window.clearInterval(timer);
            updateBackupProgress(100, '¡Restauración completada! Cerrando sesiones…');
            document.querySelector('.backup-progress-icon')?.classList.add('is-complete');
            await new Promise(resolve => window.setTimeout(resolve, 1100));
            Swal.close();
            await progressModal;
            window.location.href = data.redirect_to || '{{ route('login', [], false) }}?restored=1';
        } catch (error) {
            window.clearInterval(timer);
            Swal.fire({
                icon: 'error',
                title: 'No se pudo restaurar la copia',
                text: error.message || 'La base anterior fue protegida con una copia de emergencia.',
                confirmButtonText: 'Entendido',
                allowOutsideClick: false
            });
        }
    });
});

(() => {
    const DISMISSED_KEY = 'dizany_cloud_sync_dismissed_v1';
    const statusUrl = @json(route('backups.cloud-status'));
    const banner = document.getElementById('cloud-sync-banner');
    const iconWrap = document.getElementById('cloud-sync-icon');
    const titleEl = document.getElementById('cloud-sync-title');
    const stageEl = document.getElementById('cloud-sync-stage');
    const percentEl = document.getElementById('cloud-sync-percent');
    const barEl = document.getElementById('cloud-sync-bar');
    const trackEl = banner?.querySelector('.cloud-sync-track');
    const closeBtn = document.getElementById('cloud-sync-close');
    let pollTimer = null;
    let activeRunInSession = false;
    let lastUpdatedAt = null;
    let dismissedAt = localStorage.getItem(DISMISSED_KEY);

    const setBannerIcon = (name, stateClass) => {
        if (!iconWrap) return;
        iconWrap.className = `cloud-sync-icon ${stateClass}`;
        iconWrap.innerHTML = `<i data-lucide="${name}" width="18" height="18" stroke-width="1.9" class="dz-icon"></i>`;
        window.DizanyUI?.refreshIcons(iconWrap);
    };

    const stopPolling = () => {
        if (pollTimer) {
            window.clearInterval(pollTimer);
            pollTimer = null;
        }
    };

    const markDismissed = (stamp) => {
        const value = stamp || lastUpdatedAt || '__closed__';
        dismissedAt = value;
        try {
            localStorage.setItem(DISMISSED_KEY, value);
        } catch {}
    };

    const renderCloudStatus = (data, isInitial = false) => {
        if (!banner || !data || data.status === 'idle') {
            banner?.classList.add('d-none');
            stopPolling();
            return;
        }

        lastUpdatedAt = data.updated_at || null;

        if (data.status === 'running') {
            activeRunInSession = true;
            if (dismissedAt && dismissedAt === data.updated_at) {
                dismissedAt = null;
                try { localStorage.removeItem(DISMISSED_KEY); } catch {}
            }
        } else {
            if (dismissedAt && data.updated_at && data.updated_at === dismissedAt) {
                banner.classList.add('d-none');
                stopPolling();
                return;
            }
            if (isInitial && data.status === 'done' && !activeRunInSession) {
                markDismissed(data.updated_at);
                banner.classList.add('d-none');
                stopPolling();
                return;
            }
        }

        const pct = Math.max(0, Math.min(100, Number(data.progress ?? (data.status === 'done' ? 100 : 10))));
        banner.classList.remove('d-none', 'is-error');
        if (barEl) barEl.style.width = `${pct}%`;
        if (trackEl) trackEl.setAttribute('aria-valuenow', String(pct));
        if (percentEl) percentEl.textContent = `${pct}%`;

        if (data.status === 'running') {
            setBannerIcon('refresh-cw', 'is-running');
            if (titleEl) titleEl.textContent = 'Sincronizando respaldo con MEGA';
            if (stageEl) stageEl.textContent = data.stage || 'Subiendo respaldo a la nube...';
            if (percentEl) percentEl.className = 'badge rounded-pill text-bg-primary';
            closeBtn?.classList.add('d-none');
            return;
        }

        stopPolling();
        closeBtn?.classList.remove('d-none');

        if (data.status === 'done') {
            if (data.updated_at) {
                markDismissed(data.updated_at);
            }
            setBannerIcon('check-circle-2', 'is-done');
            if (titleEl) titleEl.textContent = 'Respaldo subido a MEGA';
            if (stageEl) stageEl.textContent = data.stage || 'Sincronización completada correctamente.';
            if (percentEl) percentEl.className = 'badge rounded-pill text-bg-success';
            return;
        }

        if (data.status === 'error') {
            banner.classList.add('is-error');
            setBannerIcon('triangle-alert', 'is-error');
            if (titleEl) titleEl.textContent = 'Error al subir respaldo a MEGA';
            if (stageEl) stageEl.textContent = data.message || data.stage || 'Revisa el log subir_mega.log en Termux.';
            if (percentEl) percentEl.className = 'badge rounded-pill text-bg-danger';
        }
    };

    const fetchCloudStatus = async (isInitial = false) => {
        try {
            const response = await fetch(statusUrl, {
                cache: 'no-store',
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok) return;
            const data = await response.json();
            if (data?.status === 'running' && !pollTimer) {
                pollTimer = window.setInterval(() => fetchCloudStatus(false), 3000);
            }
            renderCloudStatus(data, isInitial);
        } catch {}
    };

    window.startCloudStatusPolling = () => {
        activeRunInSession = true;
        dismissedAt = null;
        try { localStorage.removeItem(DISMISSED_KEY); } catch {}
        window.setTimeout(() => fetchCloudStatus(false), 500);
        if (!pollTimer) {
            pollTimer = window.setInterval(() => fetchCloudStatus(false), 3000);
        }
    };

    closeBtn?.addEventListener('click', () => {
        banner?.classList.add('d-none');
        stopPolling();
        markDismissed(lastUpdatedAt);
    });

    document.querySelectorAll('form[data-backup-complete-cloud]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const btn = form.querySelector('button[type="submit"]');
            if (btn) btn.disabled = true;

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                const data = await response.json();
                if (!response.ok || !data?.ok) {
                    throw new Error(data?.message || 'No se pudo iniciar la copia completa.');
                }
                window.startCloudStatusPolling();
                window.DizanyUI?.toast(data.message || 'Respaldo completo iniciado hacia MEGA.', 'info');
            } catch (error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: error.message || 'No se pudo iniciar la copia completa.'
                });
            } finally {
                if (btn) btn.disabled = false;
            }
        });
    });

    document.querySelectorAll('form[action="{{ route('backups.download-complete-now') }}"]:not([data-backup-complete-cloud])').forEach((form) => {
        form.addEventListener('submit', () => window.startCloudStatusPolling());
    });

    document.addEventListener('DOMContentLoaded', () => fetchCloudStatus(true));
})();

(() => {
    const chunkUrl = @json(route('backups.restore-complete.chunk'));
    const startUrl = @json(route('backups.restore-complete.start'));
    const statusUrl = @json(route('backups.restore-complete.status'));
    const csrfToken = @json(csrf_token());
    const btn = document.getElementById('btn-restore-complete-zip');
    const fileInput = document.getElementById('restore-complete-zip-input');
    if (!btn || !fileInput) return;

    const formatBytes = (bytes) => {
        if (bytes >= 1073741824) return `${(bytes / 1073741824).toFixed(2)} GB`;
        if (bytes >= 1048576) return `${(bytes / 1048576).toFixed(2)} MB`;
        return `${Math.max(bytes / 1024, 0.01).toFixed(2)} KB`;
    };

    const generateUploadId = () => `up_${Date.now()}_${Math.random().toString(36).slice(2, 10)}`;

    const uploadChunkWithRetry = async (formData, maxRetries = 4) => {
        let lastError = null;
        for (let attempt = 0; attempt <= maxRetries; attempt++) {
            try {
                const res = await fetch(chunkUrl, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data?.ok) {
                    throw new Error(data?.message || `Error HTTP ${res.status}`);
                }
                return data;
            } catch (err) {
                lastError = err;
                if (attempt < maxRetries) {
                    await new Promise(r => window.setTimeout(r, 1000 * (attempt + 1)));
                }
            }
        }
        throw lastError || new Error('No se pudo subir el fragmento del archivo.');
    };

    btn.addEventListener('click', () => {
        fileInput.value = '';
        fileInput.click();
    });

    fileInput.addEventListener('change', async () => {
        const file = fileInput.files?.[0];
        if (!file) return;

        if (!/\.zip$/i.test(file.name)) {
            Swal.fire({
                icon: 'warning',
                title: 'Archivo no válido',
                text: 'Selecciona un archivo de respaldo con extensión .zip.'
            });
            return;
        }

        const confirm = await Swal.fire({
            icon: 'warning',
            title: 'Restaurar copia completa (.zip)',
            html: `
                <div class="backup-restore-warning">
                    <p>Archivo: <strong>${file.name}</strong> (${formatBytes(file.size)})</p>
                    <p>Se restaurará la base de datos y los archivos multimedia, comprobantes y SUNAT. Antes se creará una copia de emergencia.</p>
                    <label for="restore-zip-password">Contraseña del administrador</label>
                    <input id="restore-zip-password" class="swal2-input backup-sensitive-input" type="text"
                           autocomplete="off" autocapitalize="none" spellcheck="false"
                           data-form-type="other" data-lpignore="true" data-1p-ignore data-bwignore>
                    <label for="restore-zip-confirmation">Escribe <strong>RESTAURAR</strong></label>
                    <input id="restore-zip-confirmation" class="swal2-input" type="text" autocomplete="off">
                </div>`,
            showCancelButton: true,
            confirmButtonText: 'Subir y restaurar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#dc3545',
            focusConfirm: false,
            preConfirm: () => {
                const password = document.getElementById('restore-zip-password').value;
                const confirmation = document.getElementById('restore-zip-confirmation').value;
                if (!password || confirmation !== 'RESTAURAR') {
                    Swal.showValidationMessage('Ingresa tu contraseña y escribe RESTAURAR exactamente.');
                    return false;
                }
                return { password, confirmation };
            }
        });

        if (!confirm.isConfirmed) return;

        const uploadId = generateUploadId();
        const chunkSize = 4 * 1024 * 1024;
        const totalChunks = Math.max(1, Math.ceil(file.size / chunkSize));
        let pollTimer = null;

        Swal.fire({
            title: 'Restaurando copia completa',
            html: `
                <div class="backup-progress-modal">
                    <div class="backup-progress-icon is-restore"><i data-lucide="upload" width="22" height="22" class="dz-icon"></i></div>
                    <p id="backup-progress-message">Preparando subida de ${formatBytes(file.size)}...</p>
                    <div class="backup-progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="1">
                        <span id="backup-progress-bar" style="width:1%"></span>
                    </div>
                    <strong id="backup-progress-value">1%</strong>
                    <small>No cierres ni recargues esta ventana durante el proceso.</small>
                </div>`,
            showConfirmButton: false,
            allowOutsideClick: false,
            allowEscapeKey: false,
            keydownListenerCapture: true,
            didOpen: () => window.DizanyUI?.refreshIcons(Swal.getPopup())
        });

        try {
            for (let i = 0; i < totalChunks; i++) {
                const start = i * chunkSize;
                const end = Math.min(file.size, start + chunkSize);
                const blob = file.slice(start, end);

                const fd = new FormData();
                fd.append('_token', csrfToken);
                fd.append('upload_id', uploadId);
                fd.append('chunk_index', String(i));
                fd.append('total_chunks', String(totalChunks));
                fd.append('chunk', blob, `${file.name}.part`);

                await uploadChunkWithRetry(fd);

                const uploadPct = Math.max(1, Math.min(70, Math.round(((i + 1) / totalChunks) * 70)));
                updateBackupProgress(uploadPct, `Subiendo archivo: ${formatBytes(end)} / ${formatBytes(file.size)}`);
            }

            updateBackupProgress(72, 'Verificando ZIP e iniciando restauración...');

            const startPayload = new FormData();
            startPayload.append('_token', csrfToken);
            startPayload.append('upload_id', uploadId);
            startPayload.append('password', confirm.value.password);
            startPayload.append('confirmation', confirm.value.confirmation);

            const startRes = await fetch(startUrl, {
                method: 'POST',
                body: startPayload,
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            const startData = await startRes.json().catch(() => ({}));
            if (!startRes.ok || !startData?.ok) {
                throw new Error(startData?.message || 'No se pudo iniciar la restauración del ZIP.');
            }

            await new Promise((resolve, reject) => {
                const poll = async () => {
                    try {
                        const res = await fetch(statusUrl, {
                            cache: 'no-store',
                            headers: { 'Accept': 'application/json' }
                        });
                        if (!res.ok) return;
                        const st = await res.json();
                        if (st.status === 'running') {
                            const mappedPct = Math.max(72, Math.min(99, 70 + Math.round((Number(st.progress || 0) / 100) * 30)));
                            updateBackupProgress(mappedPct, st.stage || 'Restaurando archivos y base de datos...');
                            return;
                        }
                        if (st.status === 'done') {
                            window.clearInterval(pollTimer);
                            updateBackupProgress(100, st.stage || '¡Restauración completada!');
                            document.querySelector('.backup-progress-icon')?.classList.add('is-complete');
                            window.setTimeout(() => resolve(st.redirect_to || '{{ route('login', [], false) }}?restored=1'), 900);
                            return;
                        }
                        if (st.status === 'error') {
                            window.clearInterval(pollTimer);
                            reject(new Error(st.stage || 'Error durante la restauración del respaldo.'));
                        }
                    } catch {}
                };

                pollTimer = window.setInterval(poll, 1200);
                poll();
            }).then((redirectUrl) => {
                window.location.href = redirectUrl;
            });
        } catch (error) {
            if (pollTimer) window.clearInterval(pollTimer);
            Swal.fire({
                icon: 'error',
                title: 'No se pudo restaurar la copia',
                text: error.message || 'Ocurrió un error al subir o restaurar el archivo ZIP.',
                confirmButtonText: 'Entendido',
                allowOutsideClick: false
            });
        }
    });
})();
</script>
@endpush
