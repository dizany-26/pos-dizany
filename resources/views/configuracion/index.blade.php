@extends('layouts.app')

{{-- BOTÓN ATRÁS (opcional) --}}
@section('header-back')
<button class="btn-header-back" onclick="history.back()">
    <i data-lucide="chevron-left" width="16" height="16" stroke-width="1.85" class="dz-icon"></i>
</button>
@endsection

{{-- TÍTULO --}}
@section('header-title')
Panel General
@endsection

{{-- BOTONES DERECHA --}}
@section('header-buttons')
{{-- vacio --}}
@endsection

@section('content')
<div class="card ui-card container-card my-4 mx-auto" style="max-width: 1000px;">
    <div class="card-header text-center pt-4">
        <h4 class="mb-0 fw-semibold">
            <i data-lucide="settings" width="16" height="16" stroke-width="1.85" class="me-2 text-primary dz-icon"></i>
            Panel de Configuración General
        </h4>
    </div>
    <div class="card-body px-4 pb-4">
        <nav class="config-subpages" aria-label="Secciones de configuración">
            <a href="{{ route('configuracion.index') }}" class="active"><i data-lucide="building-2" width="16" height="16" stroke-width="1.85" class="dz-icon"></i><span>Datos generales</span></a>
            <a href="{{ route('configuracion.appearance') }}"><i data-lucide="palette" width="16" height="16" stroke-width="1.85" class="dz-icon"></i><span>Apariencia</span></a>
        </nav>
        <form action="{{ route('configuracion.update') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="row">
                <!-- Columna izquierda -->
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="nombre_empresa" class="form-label">Nombre de empresa:</label>
                        <input type="text" name="nombre_empresa" id="nombre_empresa" class="form-control" value="{{ $config->nombre_empresa }}">
                    </div>

                    <div class="mb-3">
                        <label for="ruc" class="form-label">RUC:</label>
                        <input type="text" name="ruc" id="ruc" class="form-control" value="{{ $config->ruc }}">
                    </div>

                    <div class="mb-3">
                        <label for="moneda" class="form-label">Moneda:</label>
                        <input type="text" name="moneda" id="moneda" class="form-control" value="{{ $config->moneda }}">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tratamiento tributario:</label>
                        @if($taxProfile)
                            @php
                                $taxLabels = ['gravada'=>'Gravada con IGV', 'exonerada'=>'Exonerada de IGV', 'inafecta'=>'Inafecta al IGV', 'nrus_no_desglosado'=>'Nuevo RUS · IGV no desglosado'];
                            @endphp
                            <input class="form-control" value="{{ $taxLabels[$taxProfile->default_tax_treatment] ?? $taxProfile->default_tax_treatment }}{{ $taxProfile->default_tax_treatment === 'gravada' ? ' · '.$taxProfile->igv_rate.'%' : '' }}" disabled>
                            <div class="form-text">Se administra desde el perfil tributario activo para evitar c&aacute;lculos contradictorios.</div>
                            <a class="btn btn-sm btn-outline-primary mt-2" href="{{ route('sunat.settings.edit') }}"><i data-lucide="receipt" width="16" height="16" stroke-width="1.85" class="me-1 dz-icon"></i>Administrar facturaci&oacute;n electr&oacute;nica</a>
                        @else
                            <input class="form-control" value="Sin perfil tributario activo" disabled>
                            <div class="form-text text-warning">Activa un perfil tributario antes de realizar nuevas ventas.</div>
                        @endif
                    </div>

                </div>

                <!-- Columna derecha -->
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="direccion" class="form-label">Dirección:</label>
                        <textarea name="direccion" id="direccion" class="form-control" rows="4">{{ $config->direccion }}</textarea>
                    </div>

                    <div class="mb-3">
                        <label for="telefono" class="form-label">Teléfono:</label>
                        <input type="text" name="telefono" id="telefono" class="form-control" value="{{ $config->telefono }}">
                    </div>

                    <div class="mb-3">
                        <label for="correo" class="form-label">Correo:</label>
                        <input type="email" name="correo" id="correo" class="form-control" value="{{ $config->correo }}">
                    </div>

                    <div class="mb-3">
                        <label for="lema" class="form-label">Lema comercial:</label>
                        <input type="text" name="lema" id="lema" class="form-control" maxlength="120"
                               value="{{ old('lema', $config->lema ?? 'Variedad, calidad y buen servicio') }}"
                               placeholder="Variedad, calidad y buen servicio">
                        <div class="form-text">Se mostrará debajo del nombre de la empresa en los comprobantes. No modifica el header del sistema.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Logo actual:</label><br>
                        @if($config->logoUrl())
                            <img src="{{ $config->logoUrl() }}" alt="Logo de {{ $config->nombre_empresa }}" width="100" class="mb-2">
                        @else
                            <div class="d-inline-flex align-items-center gap-2 mb-2 text-muted small">
                                <span class="brand-avatar-initials" aria-hidden="true">{{ $config->initials() }}</span>
                                <span>Sin logotipo personalizado cargado</span>
                            </div>
                        @endif
                        <input type="file" name="logo" class="form-control mt-2">
                    </div>
                </div>
            </div>

            <div class="text-center mt-4">
                <button type="submit" class="btn-soft btn-soft-success px-4">
                    <i data-lucide="save" width="16" height="16" stroke-width="1.85" class="me-1 dz-icon"></i> Guardar Cambios
                </button>
            </div>
        </form>
    </div>
</div>

@endsection
