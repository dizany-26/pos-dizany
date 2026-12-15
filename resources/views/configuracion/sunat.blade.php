@extends('layouts.app')

@section('header-back')
<button class="btn-header-back" onclick="history.back()"><i data-lucide="chevron-left" width="16" height="16" stroke-width="1.85" class="dz-icon"></i></button>
@endsection

@section('header-title')
Facturación electrónica
@endsection


@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const regime = document.getElementById('tax_regime');
    const system = document.getElementById('emission_system');
    const treatment = document.getElementById('default_tax_treatment');
    const rate = document.getElementById('profile_igv_rate');
    const title = document.getElementById('tax-profile-title');
    const description = document.getElementById('tax-profile-description');
    if (!regime || !system) return;

    const refresh = () => {
        [...system.options].forEach(option => option.disabled = regime.value === 'nrus' && option.value === 'see_contribuyente');
        if (system.selectedOptions[0]?.disabled) system.value = 'see_sol';
        [...treatment.options].forEach(option => option.disabled = regime.value === 'nrus'
            ? option.value !== 'nrus_no_desglosado'
            : option.value === 'nrus_no_desglosado');
        if (regime.value === 'nrus') treatment.value = 'nrus_no_desglosado';
        else if (treatment.value === 'nrus_no_desglosado') treatment.value = 'gravada';
        rate.disabled = treatment.value !== 'gravada';
        if (rate.disabled) rate.value = 0; else if (Number(rate.value) <= 0) rate.value = 18;
        const messages = {
            see_sol: ['SEE-SOL', 'DIZANY registra la venta y luego vincula la boleta oficial emitida gratuitamente en SUNAT SOL. No requiere certificado.'],
            see_contribuyente: ['SEE del Contribuyente', 'Emisión automática mediante XML UBL, firma digital, envío y CDR. Requiere certificado y credenciales compatibles.'],
            pse_ose: ['Proveedor PSE/OSE', 'La integración y sus credenciales dependen del proveedor contratado. No se simulará como conexión directa.'],
            see_cf: ['SEE Consumidor Final', 'Requiere un proveedor autorizado para Ticket POS y una configuración específica de SUNAT.'],
        };
        [title.textContent, description.textContent] = messages[system.value];
    };
    [regime, system, treatment].forEach(el => el.addEventListener('change', refresh));
    refresh();
});
</script>
@endpush

@section('content')
<div class="sunat-page">
    <div class="sunat-hero">
        <div>
            <div class="sunat-eyebrow">SUNAT · CONEXIÓN DIRECTA</div>
            <h2>Preparación de comprobantes electrónicos</h2>
            <p class="text-muted mb-0">Primero configuraremos y validaremos todo en Beta. Producción permanecerá bloqueada hasta superar las pruebas.</p>
        </div>
        <div class="sunat-status"><i data-lucide="file-check" width="16" height="16" stroke-width="1.85" class="me-2 dz-icon"></i>Etapa 2 · XML y firma</div>
    </div>

    @if(session('success'))
        <div class="alert alert-success"><i data-lucide="check-circle-2" width="16" height="16" stroke-width="1.85" class="me-2 dz-icon"></i>{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger"><strong>Revisa la configuración:</strong><ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <div class="sunat-panel mb-4">
        <div class="sunat-monitor-head">
            <div>
                <div class="sunat-eyebrow">ARQUITECTURA MULTIRRÉGIMEN</div>
                <h5 class="fw-bold mb-1">Perfil tributario y modalidad de emisión</h5>
                <p class="text-muted mb-0">Se aplicará solo a ventas nuevas; los comprobantes anteriores conservan su configuración histórica.</p>
            </div>
            @if($taxProfile)<span class="sunat-badge ready"><i data-lucide="check" width="16" height="16" stroke-width="1.85" class="me-1 dz-icon"></i>{{ $taxProfile->name }}</span>@endif
        </div>
        <form method="POST" action="{{ route('sunat.tax-profile.activate') }}" class="sunat-grid mt-3" id="tax-profile-form">
            @csrf
            <div class="sunat-field full">
                <label for="profile_name">Nombre del perfil</label>
                <input class="form-control" id="profile_name" name="name" maxlength="100" required value="{{ old('name', $taxProfile?->name ?? 'Perfil principal') }}" placeholder="Ej. Tienda principal NRUS">
            </div>
            <div class="sunat-field">
                <label for="tax_regime">Régimen tributario</label>
                <select class="form-select" id="tax_regime" name="tax_regime" required>
                    @foreach($taxRegimes as $key=>$label)<option value="{{ $key }}" @selected(old('tax_regime',$taxProfile?->tax_regime)===$key)>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div class="sunat-field">
                <label for="emission_system">Modalidad de emisión</label>
                <select class="form-select" id="emission_system" name="emission_system" required>
                    @foreach($emissionSystems as $key=>$label)<option value="{{ $key }}" @selected(old('emission_system',$taxProfile?->emission_system)===$key)>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div class="sunat-field">
                <label for="default_tax_treatment">Tratamiento tributario predeterminado</label>
                <select class="form-select" id="default_tax_treatment" name="default_tax_treatment" required>
                    <option value="gravada" @selected(old('default_tax_treatment',$taxProfile?->default_tax_treatment)==='gravada')>Gravada con IGV</option>
                    <option value="exonerada" @selected(old('default_tax_treatment',$taxProfile?->default_tax_treatment)==='exonerada')>Exonerada de IGV</option>
                    <option value="inafecta" @selected(old('default_tax_treatment',$taxProfile?->default_tax_treatment)==='inafecta')>Inafecta al IGV</option>
                    <option value="nrus_no_desglosado" @selected(old('default_tax_treatment',$taxProfile?->default_tax_treatment)==='nrus_no_desglosado')>Nuevo RUS &middot; IGV no desglosado</option>
                </select>
                <small>“Sin IGV” debe identificarse correctamente como exonerada o inafecta.</small>
            </div>
            <div class="sunat-field">
                <label for="profile_igv_rate">Tasa de IGV</label>
                <div class="input-group"><input class="form-control" type="number" min="0" max="100" step="0.01" id="profile_igv_rate" name="igv_rate" value="{{ old('igv_rate',$taxProfile?->igv_rate ?? ($config->igv ?? 18)) }}"><span class="input-group-text">%</span></div>
                <small>Se fuerza a 0 cuando el tratamiento es exonerado o inafecto.</small>
            </div>
            <div class="sunat-field full">
                <div class="sunat-warning mb-0" id="tax-profile-help"><i data-lucide="info" width="16" height="16" stroke-width="1.85" class="mt-1 dz-icon"></i><div><strong id="tax-profile-title">Configuración controlada</strong><br><span id="tax-profile-description">El sistema verificará documentos y requisitos antes de activarla.</span></div></div>
            </div>
            <div class="sunat-actions full mt-0"><button class="ds-btn ds-btn-primary" type="submit"><i data-lucide="shield-check" width="16" height="16" stroke-width="1.85" class="dz-icon"></i>Activar nuevo perfil</button></div>
        </form>
    </div>

    @if(!$taxProfile)
    <div class="sunat-panel text-center py-5">
        <i data-lucide="sliders-horizontal" width="16" height="16" stroke-width="1.85" class="fs-3 text-primary mb-3 dz-icon"></i>
        <h5 class="fw-bold">Configura primero el perfil tributario</h5>
        <p class="text-muted mb-0">Cuando lo actives, DIZANY mostrar&aacute; &uacute;nicamente los datos y herramientas que correspondan a esa modalidad.</p>
    </div>
    @elseif($taxProfile->emission_system !== 'see_contribuyente')
    @php
        $visibleReadiness = collect($readiness)->take(3);
        $visibleReadyCount = $visibleReadiness->where('ready', true)->count();
    @endphp
    <div class="sunat-panel">
        <div class="sunat-checklist-head rounded-3 mb-4">
            <div>
                <strong><i data-lucide="building-2" width="16" height="16" stroke-width="1.85" class="text-primary me-2 dz-icon"></i>Datos requeridos para {{ $emissionSystems[$taxProfile->emission_system] }}</strong>
                <small>Solo se muestran la identidad tributaria y el establecimiento emisor. Certificado, XML, CDR y env&iacute;os directos no corresponden a este perfil.</small>
            </div>
            <span class="sunat-badge ready">Perfil activo</span>
        </div>

        <section class="sunat-checklist" aria-labelledby="preparation-title">
            <div class="sunat-checklist-head">
                <div><strong id="preparation-title">Preparaci&oacute;n del emisor</strong><small>{{ $visibleReadyCount }} de {{ $visibleReadiness->count() }} verificaciones completadas</small></div>
                <div class="sunat-progress"><span style="width:{{ $visibleReadiness->count() ? round(($visibleReadyCount / $visibleReadiness->count()) * 100) : 0 }}%"></span></div>
            </div>
            <div class="sunat-checklist-grid">
                @foreach($visibleReadiness as $item)
                    <div class="sunat-check {{ $item['ready'] ? 'ready' : 'pending' }}">
                        <x-ui.icon :name="$item['ready'] ? 'check-circle-2' : 'alert-circle'" size="16" />
                        <div><b>{{ $item['label'] }}</b><span>{{ $item['value'] }}</span></div>
                    </div>
                @endforeach
            </div>
        </section>

        <form method="POST" action="{{ route('sunat.settings.update') }}" autocomplete="off">
            @csrf @method('PUT')
            <input type="hidden" name="environment" value="beta">
            <div class="sunat-grid">
                <div class="sunat-field full"><h5 class="fw-bold mb-1"><i data-lucide="file-text" width="16" height="16" stroke-width="1.85" class="me-2 text-primary dz-icon"></i>Identidad tributaria</h5></div>
                <div class="sunat-field">
                    <label for="fiscal_ruc">RUC del emisor</label>
                    <div class="input-group"><input class="form-control" id="fiscal_ruc" name="fiscal_ruc" inputmode="numeric" maxlength="11" required value="{{ old('fiscal_ruc',$setting->fiscal_ruc) }}"><button class="btn btn-outline-primary" type="button" id="query-fiscal-ruc"><i data-lucide="search" width="16" height="16" stroke-width="1.85" class="me-1 dz-icon"></i>Consultar</button></div>
                    <small id="fiscal-ruc-status" hidden></small>
                </div>
                <div class="sunat-field"><label for="legal_name">Raz&oacute;n social</label><input class="form-control" id="legal_name" name="legal_name" maxlength="255" required value="{{ old('legal_name',$setting->legal_name) }}"></div>
                <div class="sunat-field full"><label for="trade_name">Nombre comercial <span class="text-muted fw-normal">(opcional)</span></label><input class="form-control" id="trade_name" name="trade_name" maxlength="255" value="{{ old('trade_name',$setting->trade_name) }}"></div>

                <div class="sunat-field full mt-2"><h5 class="fw-bold mb-1"><i data-lucide="store" width="16" height="16" stroke-width="1.85" class="me-2 text-primary dz-icon"></i>Establecimiento emisor</h5></div>
                <div class="sunat-field"><label for="establishment_code">C&oacute;digo</label><input class="form-control" id="establishment_code" name="establishment_code" inputmode="numeric" maxlength="4" required value="{{ old('establishment_code',$establishment->code ?: '0000') }}"></div>
                <div class="sunat-field"><label for="establishment_name">Nombre del local <span class="text-muted fw-normal">(opcional)</span></label><input class="form-control" id="establishment_name" name="establishment_name" maxlength="255" value="{{ old('establishment_name',$establishment->name) }}"></div>
                <div class="sunat-field"><label for="ubigeo">Ubigeo</label><input class="form-control" id="ubigeo" name="ubigeo" inputmode="numeric" maxlength="6" required value="{{ old('ubigeo',$establishment->ubigeo) }}"></div>
                <div class="sunat-field"><label for="department">Departamento</label><input class="form-control" id="department" name="department" maxlength="100" required value="{{ old('department',$establishment->department) }}"></div>
                <div class="sunat-field"><label for="province">Provincia</label><input class="form-control" id="province" name="province" maxlength="100" required value="{{ old('province',$establishment->province) }}"></div>
                <div class="sunat-field"><label for="district">Distrito</label><input class="form-control" id="district" name="district" maxlength="100" required value="{{ old('district',$establishment->district) }}"></div>
                <div class="sunat-field full"><label for="fiscal_address">Direcci&oacute;n del establecimiento</label><input class="form-control" id="fiscal_address" name="fiscal_address" maxlength="255" required value="{{ old('fiscal_address',$establishment->address) }}"></div>
            </div>
            <div class="sunat-actions"><button class="btn-soft btn-soft-primary px-4" type="submit"><i data-lucide="save" width="16" height="16" stroke-width="1.85" class="me-2 dz-icon"></i>Guardar datos del emisor</button></div>
        </form>

        @if(in_array($taxProfile->emission_system, ['pse_ose','see_cf']))
        <div class="sunat-warning mt-4 mb-0"><i data-lucide="info" width="16" height="16" stroke-width="1.85" class="mt-1 dz-icon"></i><div><strong>Integraci&oacute;n mediante proveedor autorizado</strong><br><span>Las credenciales y opciones t&eacute;cnicas aparecer&aacute;n aqu&iacute; cuando se configure el proveedor correspondiente; no se mostrar&aacute;n controles de conexi&oacute;n directa.</span></div></div>
        @endif
    </div>
    @else
    <div class="sunat-panel">
        <div class="sunat-warning">
            <i data-lucide="zap" width="16" height="16" stroke-width="1.85" class="mt-1 dz-icon"></i>
            <div class="flex-grow-1">
                <strong>¿Todavía no tienes RUC ni certificado?</strong><br>
                <span>Puedes descargar una boleta XML firmada con datos y certificado temporales. Estará marcada como demostración, no modifica tus ventas y no puede enviarse a SUNAT.</span>
                <form class="mt-3" method="POST" action="{{ route('sunat.demo.download') }}">
                    @csrf
                    <button class="btn btn-outline-primary" type="submit"><i data-lucide="download" width="16" height="16" stroke-width="1.85" class="me-2 dz-icon"></i>Probar con XML de demostración</button>
                </form>
                <form class="mt-2" method="POST" action="{{ route('sunat.demo.zip') }}">
                    @csrf
                    <button class="btn btn-outline-primary" type="submit"><i data-lucide="archive" width="16" height="16" stroke-width="1.85" class="me-2 dz-icon"></i>Descargar ZIP para SUNAT</button>
                </form>
            </div>
        </div>
        <div class="sunat-warning">
            <i data-lucide="shield-check" width="16" height="16" stroke-width="1.85" class="mt-1 dz-icon"></i>
            <div><strong>Emisión desactivada por seguridad.</strong><br><span>Guardar estos datos no enviará ventas a SUNAT. Primero probaremos XML, firma digital y recepción del CDR.</span></div>
        </div>

        <section class="sunat-checklist" aria-labelledby="preparation-title">
            <div class="sunat-checklist-head">
                <div>
                    <strong id="preparation-title">1. Preparar empresa y credenciales</strong>
                    <small>{{ $readyCount }} de {{ count($readiness) }} verificaciones completadas</small>
                </div>
                <div class="sunat-progress" title="{{ $readyCount }} de {{ count($readiness) }}"><span style="width:{{ count($readiness) ? round(($readyCount / count($readiness)) * 100) : 0 }}%"></span></div>
            </div>
            <div class="sunat-checklist-grid">
                @foreach($readiness as $item)
                    <div class="sunat-check {{ $item['ready'] ? 'ready' : 'pending' }}">
                        <x-ui.icon :name="$item['ready'] ? 'check-circle-2' : 'alert-circle'" size="16" />
                        <div><b>{{ $item['label'] }}</b><span>{{ $item['value'] }}</span></div>
                    </div>
                @endforeach
            </div>
        </section>

        <form method="POST" action="{{ route('sunat.settings.update') }}" enctype="multipart/form-data" autocomplete="off">
            @csrf @method('PUT')
            <div class="sunat-grid">
                <div class="sunat-field full">
                    <h5 class="fw-bold mb-1"><i data-lucide="building-2" width="16" height="16" stroke-width="1.85" class="me-2 text-primary dz-icon"></i>Identidad tributaria del emisor</h5>
                    <small>Estos datos se usarán en el XML y son independientes del nombre o dirección mostrados en el catálogo.</small>
                </div>
                <div class="sunat-field">
                    <label for="fiscal_ruc">RUC del emisor</label>
                    <div class="input-group">
                        <input class="form-control" id="fiscal_ruc" name="fiscal_ruc" inputmode="numeric" maxlength="11" value="{{ old('fiscal_ruc', $setting->fiscal_ruc) }}" placeholder="11 dígitos">
                        <button class="btn btn-outline-primary" type="button" id="query-fiscal-ruc"><i data-lucide="search" width="16" height="16" stroke-width="1.85" class="me-1 dz-icon"></i>Consultar</button>
                    </div>
                    <small id="fiscal-ruc-status" hidden></small>
                </div>
                <div class="sunat-field">
                    <label for="legal_name">Razón social</label>
                    <input class="form-control" id="legal_name" name="legal_name" maxlength="255" value="{{ old('legal_name', $setting->legal_name) }}" placeholder="Según ficha RUC">
                </div>
                <div class="sunat-field full">
                    <label for="trade_name">Nombre comercial <span class="text-muted fw-normal">(opcional)</span></label>
                    <input class="form-control" id="trade_name" name="trade_name" maxlength="255" value="{{ old('trade_name', $setting->trade_name) }}" placeholder="Nombre visible del negocio">
                </div>

                <div class="sunat-field full mt-2">
                    <h5 class="fw-bold mb-1"><i data-lucide="store" width="16" height="16" stroke-width="1.85" class="me-2 text-primary dz-icon"></i>Establecimiento emisor principal</h5>
                    <small>La dirección corresponde al local que emite el comprobante. Luego podrás registrar otros establecimientos.</small>
                </div>
                <div class="sunat-field">
                    <label for="establishment_code">Código de establecimiento</label>
                    <input class="form-control" id="establishment_code" name="establishment_code" inputmode="numeric" maxlength="4" value="{{ old('establishment_code', $establishment->code ?: '0000') }}">
                    <small>Usualmente 0000 para el domicilio fiscal principal; debe coincidir con SUNAT.</small>
                </div>
                <div class="sunat-field">
                    <label for="establishment_name">Nombre del local <span class="text-muted fw-normal">(opcional)</span></label>
                    <input class="form-control" id="establishment_name" name="establishment_name" maxlength="255" value="{{ old('establishment_name', $establishment->name) }}" placeholder="Principal, Sucursal Centro, etc.">
                </div>
                <div class="sunat-field">
                    <label for="ubigeo">Ubigeo</label>
                    <input class="form-control" id="ubigeo" name="ubigeo" inputmode="numeric" maxlength="6" value="{{ old('ubigeo', $establishment->ubigeo) }}" placeholder="6 dígitos">
                </div>
                <div class="sunat-field">
                    <label for="department">Departamento</label>
                    <input class="form-control" id="department" name="department" maxlength="100" value="{{ old('department', $establishment->department) }}">
                </div>
                <div class="sunat-field">
                    <label for="province">Provincia</label>
                    <input class="form-control" id="province" name="province" maxlength="100" value="{{ old('province', $establishment->province) }}">
                </div>
                <div class="sunat-field">
                    <label for="district">Distrito</label>
                    <input class="form-control" id="district" name="district" maxlength="100" value="{{ old('district', $establishment->district) }}">
                </div>
                <div class="sunat-field full">
                    <label for="fiscal_address">Dirección del establecimiento</label>
                    <input class="form-control" id="fiscal_address" name="fiscal_address" maxlength="255" value="{{ old('fiscal_address', $establishment->address) }}" placeholder="Dirección declarada para este local">
                </div>

                <div class="sunat-field full mt-2">
                    <h5 class="fw-bold mb-1"><i data-lucide="zap" width="16" height="16" stroke-width="1.85" class="me-2 text-primary dz-icon"></i>Conexión y firma digital</h5>
                </div>
                <div class="sunat-field full">
                    <label for="environment">Ambiente</label>
                    <select class="form-select" id="environment" name="environment">
                        @foreach($environments as $key => $environment)
                            <option value="{{ $key }}" @selected(old('environment', $setting->environment) === $key) @disabled($key === 'production')>{{ $environment['label'] }}{{ $key === 'production' ? ' · bloqueado hasta aprobar Beta' : '' }}</option>
                        @endforeach
                    </select>
                    <small>Usaremos únicamente Beta durante la implementación inicial.</small>
                </div>
                <div class="sunat-field">
                    <label for="sol_user">Usuario secundario SOL</label>
                    <input class="form-control" id="sol_user" name="sol_user" value="{{ old('sol_user', $setting->sol_user) }}" maxlength="100" autocomplete="off">
                    <small>En Beta se utilizará automáticamente MODDATOS. Este campo se reserva para la futura activación de producción.</small>
                </div>
                <div class="sunat-field">
                    <label for="sol_password">Clave del usuario SOL</label>
                    <input class="form-control" type="password" id="sol_password" name="sol_password" autocomplete="new-password" data-lpignore="true" placeholder="{{ $setting->sol_password ? 'Guardada · escribe solo para cambiarla' : 'Pendiente' }}">
                    <div class="sunat-secret"><i data-lucide="lock" width="16" height="16" stroke-width="1.85" class="dz-icon"></i>Se cifra antes de guardarse.</div>
                </div>
                <div class="sunat-field">
                    <label for="certificate">Certificado digital (.P12 o .PFX)</label>
                    <input class="form-control" type="file" id="certificate" name="certificate" accept=".p12,.pfx">
                    <small>
                        @if($setting->certificate_path)
                            Certificado privado almacenado{{ $setting->certificate_expires_at ? ' · vence '.$setting->certificate_expires_at->format('d/m/Y') : '' }}. Selecciona otro solo para reemplazarlo.
                        @else
                            Todavía no se cargó un certificado.
                        @endif
                    </small>
                </div>
                <div class="sunat-field">
                    <label for="certificate_password">Clave del certificado</label>
                    <input class="form-control" type="password" id="certificate_password" name="certificate_password" autocomplete="new-password" data-lpignore="true" placeholder="{{ $setting->certificate_password ? 'Guardada · escribe solo para cambiarla' : 'Pendiente' }}">
                    <div class="sunat-secret"><i data-lucide="lock" width="16" height="16" stroke-width="1.85" class="dz-icon"></i>El certificado queda fuera de la carpeta pública.</div>
                </div>
                <div class="sunat-field full">
                    <div class="form-check border rounded-3 p-3 ps-5">
                        <input class="form-check-input" type="checkbox" value="1" id="enabled" name="enabled" @checked(old('enabled', $setting->enabled))>
                        <label class="form-check-label" for="enabled">Activar procesamiento automático exclusivamente en SUNAT Beta</label>
                        <small>Solo procesa facturas pagadas, en soles y gravadas con IGV. Producción está bloqueada en el servidor.</small>
                    </div>
                </div>
            </div>

            <div class="sunat-steps">
                <div class="sunat-step"><b>1. Preparar</b><span>Configuración, estructura y validaciones locales.</span></div>
                <div class="sunat-step"><b>2. Probar en Beta</b><span>XML UBL, firma, envío y lectura del CDR.</span></div>
                <div class="sunat-step"><b>3. Activar</b><span>Producción solo después de aprobar la lista de control.</span></div>
            </div>

            <div class="sunat-actions">
                <button class="btn-soft btn-soft-primary px-4" type="submit"><i data-lucide="save" width="16" height="16" stroke-width="1.85" class="me-2 dz-icon"></i>Guardar preparación</button>
            </div>
        </form>

        <section class="sunat-test" aria-labelledby="local-test-title">
            <div class="sunat-checklist-head rounded-3 mb-2">
                <div>
                    <strong id="local-test-title">2. Generar y firmar XML local</strong>
                    <small>Prueba una venta real sin enviarla todavía a SUNAT.</small>
                </div>
                <span class="sunat-badge"><i data-lucide="lock" width="16" height="16" stroke-width="1.85" class="me-1 dz-icon"></i>Envío bloqueado</span>
            </div>
            <div class="sunat-table-wrap">
                <table class="sunat-table">
                    <thead><tr><th>Comprobante</th><th>Fecha</th><th>Cliente</th><th>Total</th><th>XML</th><th>Acción</th></tr></thead>
                    <tbody>
                    @forelse($sales as $sale)
                        <tr>
                            <td>{{ strtoupper($sale->tipo_comprobante) }} {{ $sale->serie }}-{{ str_pad($sale->correlativo, 8, '0', STR_PAD_LEFT) }}</td>
                            <td>{{ optional($sale->fecha)->format('d/m/Y H:i') }}</td>
                            <td>{{ optional($sale->cliente)->nombre ?: 'Sin cliente' }}</td>
                            <td>S/ {{ number_format($sale->total, 2) }}</td>
                            <td><span class="sunat-badge {{ optional($sale->electronicDocument)->status === 'ready' ? 'ready' : '' }}">{{ optional($sale->electronicDocument)->status === 'ready' ? 'Firmado' : 'Pendiente' }}</span></td>
                            <td>
                                <form method="POST" action="{{ route('sunat.documents.prepare', $sale) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-primary" type="submit"><i data-lucide="file-check" width="16" height="16" stroke-width="1.85" class="me-1 dz-icon"></i>Generar XML</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Todavía no hay facturas o boletas para probar.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        @php
            $statusLabel = fn($status) => match($status) {
                'accepted' => 'Aceptado', 'observed' => 'Aceptado con observaciones',
                'rejected' => 'Rechazado', 'ticket', 'summary_ticket' => 'Procesando',
                'sending' => 'Enviando', 'ready' => 'Firmado', 'error' => 'Requiere atención',
                'pending_summary' => 'Esperando resumen', default => 'Pendiente'
            };
            $statusClass = fn($status) => in_array($status, ['accepted','observed']) ? 'accepted' : ($status === 'rejected' ? 'rejected' : 'pending');
        @endphp

        <section class="sunat-monitor" aria-labelledby="sunat-monitor-title">
            <div class="sunat-monitor-head">
                <div><h5 id="sunat-monitor-title" class="mb-1"><i data-lucide="globe" width="16" height="16" stroke-width="1.85" class="text-primary me-2 dz-icon"></i>Centro de control SUNAT</h5><small class="text-muted">Seguimiento de XML, CDR, tickets y errores de transmisión.</small></div>
                <form class="sunat-inline" method="POST" action="{{ route('sunat.summaries.create') }}">@csrf
                    <input class="form-control form-control-sm" type="date" name="reference_date" max="{{ now()->format('Y-m-d') }}" value="{{ now()->subDay()->format('Y-m-d') }}" required>
                    <button class="btn btn-sm btn-outline-primary"><i data-lucide="layers" width="16" height="16" stroke-width="1.85" class="me-1 dz-icon"></i>Procesar boletas</button>
                </form>
            </div>
            <div class="sunat-kpis">
                <div class="sunat-kpi"><span>Comprobantes aceptados</span><strong class="text-success">{{ $sunatStats['accepted'] }}</strong></div>
                <div class="sunat-kpi"><span>Pendientes o con error</span><strong class="text-warning">{{ $sunatStats['pending'] }}</strong></div>
                <div class="sunat-kpi"><span>Rechazados</span><strong class="text-danger">{{ $sunatStats['rejected'] }}</strong></div>
                <div class="sunat-kpi"><span>Resúmenes pendientes</span><strong class="text-primary">{{ $sunatStats['summaries_pending'] }}</strong></div>
            </div>

            <div class="sunat-checklist-head rounded-3"><div><strong>Comprobantes electrónicos</strong><small>Facturas individuales y boletas incluidas en Resumen Diario.</small></div></div>
            <div class="sunat-table-wrap mb-4"><table class="sunat-table"><thead><tr><th>Documento</th><th>Fecha</th><th>Cliente</th><th>Estado</th><th>Respuesta SUNAT</th><th>Archivos</th><th>Acción</th></tr></thead><tbody>
                @forelse($electronicDocuments as $document)
                    <tr><td>{{ $document->document_type === '01' ? 'Factura' : 'Boleta' }} {{ $document->series }}-{{ str_pad($document->number,8,'0',STR_PAD_LEFT) }}</td><td>{{ optional($document->venta?->fecha)->format('d/m/Y H:i') }}</td><td>{{ $document->venta?->cliente?->nombre ?: 'Consumidor final' }}</td><td><span class="sunat-badge {{ $statusClass($document->status) }}">{{ $statusLabel($document->status) }}</span></td><td title="{{ $document->sunat_description }}">{{ \Illuminate\Support\Str::limit($document->sunat_description ?: '—', 60) }}</td><td><div class="sunat-inline">@if($document->xml_path)<a class="sunat-icon-btn" title="Descargar XML" href="{{ route('sunat.documents.download',[$document,'xml']) }}"><i data-lucide="file-text" width="16" height="16" stroke-width="1.85" class="dz-icon"></i></a>@endif @if($document->cdr_path)<a class="sunat-icon-btn" title="Descargar CDR" href="{{ route('sunat.documents.download',[$document,'cdr']) }}"><i data-lucide="archive" width="16" height="16" stroke-width="1.85" class="dz-icon"></i></a>@endif</div></td><td>@if($document->document_type === '01' && !in_array($document->status,['accepted','observed']))<form method="POST" action="{{ route('sunat.documents.retry',$document) }}">@csrf<button class="btn btn-sm btn-outline-primary"><i data-lucide="refresh-cw" width="16" height="16" stroke-width="1.85" class="me-1 dz-icon"></i>Reintentar</button></form>@else—@endif</td></tr>
                @empty<tr><td colspan="7" class="text-center text-muted py-4">Aún no hay comprobantes electrónicos preparados.</td></tr>@endforelse
            </tbody></table></div>

            <div class="sunat-checklist-head rounded-3"><div><strong>Resúmenes Diarios de boletas</strong><small>El ticket se consulta automáticamente hasta recibir la CDR.</small></div></div>
            <div class="sunat-table-wrap"><table class="sunat-table"><thead><tr><th>Resumen</th><th>Boletas del día</th><th>Cantidad</th><th>Ticket</th><th>Estado</th><th>Respuesta</th><th>Archivos</th><th>Acción</th></tr></thead><tbody>
                @forelse($dailySummaries as $summary)
                    <tr><td>{{ $summary->identifier }}</td><td>{{ $summary->reference_date->format('d/m/Y') }}</td><td>{{ $summary->items_count }}</td><td>{{ $summary->ticket ?: '—' }}</td><td><span class="sunat-badge {{ $statusClass($summary->status) }}">{{ $statusLabel($summary->status) }}</span></td><td title="{{ $summary->sunat_description }}">{{ \Illuminate\Support\Str::limit($summary->sunat_description ?: '—', 60) }}</td><td><div class="sunat-inline">@if($summary->xml_path)<a class="sunat-icon-btn" title="Descargar XML" href="{{ route('sunat.summaries.download',[$summary,'xml']) }}"><i data-lucide="file-text" width="16" height="16" stroke-width="1.85" class="dz-icon"></i></a>@endif @if($summary->cdr_path)<a class="sunat-icon-btn" title="Descargar CDR" href="{{ route('sunat.summaries.download',[$summary,'cdr']) }}"><i data-lucide="archive" width="16" height="16" stroke-width="1.85" class="dz-icon"></i></a>@endif</div></td><td>@if(!in_array($summary->status,['accepted','observed']))<form method="POST" action="{{ route('sunat.summaries.retry',$summary) }}">@csrf<button class="btn btn-sm btn-outline-primary"><i data-lucide="refresh-cw" width="16" height="16" stroke-width="1.85" class="me-1 dz-icon"></i>{{ $summary->ticket ? 'Consultar' : 'Enviar' }}</button></form>@else—@endif</td></tr>
                @empty<tr><td colspan="8" class="text-center text-muted py-4">Aún no se generaron Resúmenes Diarios.</td></tr>@endforelse
            </tbody></table></div>
            <div class="sunat-checklist-head rounded-3 mt-4"><div><strong>Anular boleta aceptada</strong><small>La baja se comunica mediante un nuevo Resumen Diario y queda pendiente hasta recibir su CDR.</small></div></div>
            <form class="sunat-inline mb-4" method="POST" action="" id="cancel-boleta-form">@csrf
                <select class="form-select form-select-sm" id="cancel-boleta-sale" required><option value="">Selecciona una boleta aceptada</option>
                    @foreach($electronicDocuments->where('document_type','03')->whereIn('status',['accepted','observed']) as $document)
                        @if(!$document->venta?->dailySummaryItems()->where('condition_code','3')->exists())<option value="{{ route('sunat.boletas.cancel',$document->venta) }}">{{ $document->series }}-{{ str_pad($document->number,8,'0',STR_PAD_LEFT) }} · {{ $document->venta?->cliente?->nombre ?: 'Consumidor final' }}</option>@endif
                    @endforeach
                </select><button class="btn btn-sm btn-outline-danger">Comunicar baja</button>
            </form>
            <div class="sunat-checklist-head rounded-3"><div><strong>Emitir nota de crédito</strong><small>Para facturas aceptadas. La venta se anula recién cuando SUNAT acepta la nota.</small></div></div>
            <form class="sunat-inline mb-4" method="POST" action="" id="credit-note-form">@csrf
                <select class="form-select form-select-sm" id="credit-note-sale" required><option value="">Selecciona una factura aceptada</option>
                    @foreach($electronicDocuments->where('document_type','01')->whereIn('status',['accepted','observed']) as $document)
                        @if(!$document->venta?->electronicCreditNotes()->whereIn('status',['draft','ready','sending','accepted','observed'])->exists())<option value="{{ route('sunat.credit-notes.store',$document->venta) }}">{{ $document->series }}-{{ str_pad($document->number,8,'0',STR_PAD_LEFT) }} · {{ $document->venta?->cliente?->nombre }}</option>@endif
                    @endforeach
                </select>
                <select class="form-select form-select-sm" name="reason_code" required><option value="01">Anulación de la operación</option><option value="02">Anulación por error en RUC</option><option value="03">Corrección por error en descripción</option><option value="06">Devolución total</option></select>
                <input class="form-control form-control-sm" name="reason" minlength="5" maxlength="250" required placeholder="Motivo detallado">
                <button class="btn btn-sm btn-outline-danger">Emitir nota</button>
            </form>
            <div class="sunat-checklist-head rounded-3"><div><strong>Notas de crédito</strong><small>Historial tributario, XML y CDR.</small></div></div>
            <div class="sunat-table-wrap"><table class="sunat-table"><thead><tr><th>Nota</th><th>Factura</th><th>Motivo</th><th>Estado</th><th>Respuesta</th><th>Archivos</th><th>Acción</th></tr></thead><tbody>
                @forelse($creditNotes as $note)<tr><td>{{ $note->series }}-{{ str_pad($note->number,8,'0',STR_PAD_LEFT) }}</td><td>{{ $note->originalDocument?->series }}-{{ str_pad((string)$note->originalDocument?->number,8,'0',STR_PAD_LEFT) }}</td><td>{{ $note->reason_code }} · {{ $note->reason }}</td><td><span class="sunat-badge {{ $statusClass($note->status) }}">{{ $statusLabel($note->status) }}</span></td><td>{{ \Illuminate\Support\Str::limit($note->sunat_description ?: '—',60) }}</td><td><div class="sunat-inline">@if($note->xml_path)<a class="sunat-icon-btn" href="{{ route('sunat.credit-notes.download',[$note,'xml']) }}"><i data-lucide="file-text" width="16" height="16" stroke-width="1.85" class="dz-icon"></i></a>@endif @if($note->cdr_path)<a class="sunat-icon-btn" href="{{ route('sunat.credit-notes.download',[$note,'cdr']) }}"><i data-lucide="archive" width="16" height="16" stroke-width="1.85" class="dz-icon"></i></a>@endif</div></td><td>@if(!in_array($note->status,['accepted','observed']))<form method="POST" action="{{ route('sunat.credit-notes.retry',$note) }}">@csrf<button class="btn btn-sm btn-outline-primary">Reintentar</button></form>@else—@endif</td></tr>
                @empty<tr><td colspan="7" class="text-center text-muted py-4">Todavía no se emitieron notas de crédito.</td></tr>@endforelse
            </tbody></table></div>
        </section>
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/sunat_settings.js') }}?v={{ filemtime(public_path('js/sunat_settings.js')) }}"></script>
<script>document.getElementById('credit-note-sale')?.addEventListener('change',function(){document.getElementById('credit-note-form').action=this.value});</script>
<script>document.getElementById('cancel-boleta-sale')?.addEventListener('change',function(){document.getElementById('cancel-boleta-form').action=this.value});</script>
@endpush
