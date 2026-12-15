@extends('layouts.app')


@section('header-back')
<button class="btn-header-back" onclick="history.back()"><i data-lucide="arrow-left" width="15" height="15" stroke-width="1.85" class="dz-icon"></i></button>
@endsection

@section('header-title')
Clientes
@endsection

@section('header-buttons')
<button type="button" class="btn-gasto" data-bs-toggle="modal" data-bs-target="#modalNuevoCliente">
    <i data-lucide="user-plus" width="15" height="15" stroke-width="1.85" class="dz-icon"></i><span class="btn-text">Nuevo cliente</span>
</button>
@endsection

@section('content')
<div class="card ui-card container-card my-4">
    <div class="card-header text-center pt-4">
        <h4 class="mb-0 fw-semibold"><i data-lucide="users" width="15" height="15" stroke-width="1.85" class="me-2 text-primary dz-icon"></i>Lista de Clientes</h4>
    </div>
    <div class="card-body px-4 pb-4">
        <div class="d-flex justify-content-center mb-4">
            <div class="ui-search-wrapper" style="max-width:430px;width:100%">
                <i data-lucide="search" width="15" height="15" stroke-width="1.85" class="ui-search-icon dz-icon"></i>
                <input type="search" id="searchCliente" class="form-control ui-input ui-search-input"
                    placeholder="Buscar por nombre, DNI, RUC o teléfono..." value="{{ request('search') }}" autocomplete="off">
            </div>
        </div>

        <div id="clientesTableContent">
            <div class="table-responsive ui-scroll" style="max-height:500px;overflow:auto">
                <table class="table table-hover align-middle mb-0 ui-table text-nowrap">
                    <thead><tr>
                        <th>Nombre</th><th>Dirección</th><th>Teléfono</th><th>RUC</th><th>DNI</th><th class="text-center">Acciones</th>
                    </tr></thead>
                    <tbody>
                    @forelse($clientes as $cliente)
                        <tr>
                            <td data-label="Nombre" class="fw-semibold">{{ $cliente->nombre }}</td>
                            <td data-label="Dirección">{{ $cliente->direccion ?: '—' }}</td>
                            <td data-label="Teléfono">{{ $cliente->telefono ?: '—' }}</td>
                            <td data-label="RUC">{{ $cliente->ruc ?: '—' }}</td>
                            <td data-label="DNI">{{ $cliente->dni ?: '—' }}</td>
                            <td data-label="Acciones" class="text-center">
                                <button type="button" class="btn-soft btn-soft-warning btn-soft-icon btn-edit-client"
                                    data-id="{{ $cliente->id }}" aria-label="Editar cliente">
                                    <i data-lucide="pencil" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No hay clientes registrados.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if($clientes->hasPages())
                <div class="d-flex justify-content-center mt-4">{{ $clientes->appends(request()->query())->links() }}</div>
            @endif
        </div>
    </div>
</div>

@php
    $clientForms = [
        ['mode' => 'create', 'modal' => 'modalNuevoCliente', 'form' => 'formNuevoCliente', 'title' => 'Nuevo Cliente'],
        ['mode' => 'edit', 'modal' => 'modalEditarCliente', 'form' => 'formEditarCliente', 'title' => 'Editar Cliente'],
    ];
@endphp

@foreach($clientForms as $clientForm)
<div class="modal fade" id="{{ $clientForm['modal'] }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content client-form" id="{{ $clientForm['form'] }}" data-mode="{{ $clientForm['mode'] }}">
            @csrf
            @if($clientForm['mode'] === 'edit')<input type="hidden" name="cliente_id">@endif
            <div class="modal-header">
                <h5 class="modal-title"><x-ui.icon :name="$clientForm['mode'] === 'create' ? 'user-plus' : 'pencil'" size="18" class="me-2 text-primary" />{{ $clientForm['title'] }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body provider-modal-body">
                <section class="provider-form-section">
                    <div class="provider-section-heading">
                        <span class="provider-section-icon"><i data-lucide="file-text" width="15" height="15" stroke-width="1.85" class="dz-icon"></i></span>
                        <div><strong>Identificación del cliente</strong><small>Primero verificamos la base local y luego consultamos API Perú.</small></div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Tipo de documento</label>
                            <select name="tipo_documento" class="form-select ui-input client-document-type" required>
                                <option value="DNI">DNI</option><option value="RUC">RUC</option>
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Número de documento</label>
                            <div class="input-group provider-document-input">
                                <input type="text" name="numero_documento" class="form-control ui-input client-document-number"
                                    inputmode="numeric" autocomplete="off" required>
                                <button type="button" class="ds-btn ds-btn-primary client-query-button"><i data-lucide="search" width="15" height="15" stroke-width="1.85" class="dz-icon"></i><span>Consultar</span></button>
                            </div>
                            <div class="provider-query-status client-query-status" aria-live="polite"></div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Nombre o razón social</label>
                            <div class="input-icon-field"><i data-lucide="user" width="15" height="15" stroke-width="1.85" class="dz-icon"></i><input type="text" name="nombre" class="form-control ui-input" required></div>
                        </div>
                    </div>
                </section>
                <section class="provider-form-section">
                    <div class="provider-section-heading">
                        <span class="provider-section-icon provider-section-icon-green"><i data-lucide="users" width="15" height="15" stroke-width="1.85" class="dz-icon"></i></span>
                        <div><strong>Datos de contacto</strong><small>Información opcional para identificar y contactar al cliente.</small></div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-5"><label class="form-label">Teléfono</label><input type="tel" name="telefono" class="form-control ui-input" inputmode="tel" placeholder="Ej. 987 654 321"></div>
                        <div class="col-md-7"><label class="form-label">Dirección</label><input type="text" name="direccion" class="form-control ui-input" placeholder="Dirección o referencia"></div>
                    </div>
                </section>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-soft btn-soft-info" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn-soft btn-soft-primary client-save-button"><i data-lucide="save" width="15" height="15" stroke-width="1.85" class="dz-icon"></i> Guardar {{ strtolower($clientForm['title']) }}</button>
            </div>
        </form>
    </div>
</div>
@endforeach
@endsection

@push('scripts')
<script src="{{ asset('js/clientes.js') }}?v={{ filemtime(public_path('js/clientes.js')) }}" defer></script>
@endpush
