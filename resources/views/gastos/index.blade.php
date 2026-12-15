@extends('layouts.app')

@push('styles')
    <!-- Bootstrap CSS -->
        <!-- Font Awesome -->
        <!-- Flatpickr CSS -->
    @endpush

{{-- BOTÓN ATRÁS (opcional) --}}
@section('header-back')
<button class="btn-header-back" onclick="history.back()">
    <i data-lucide="arrow-left" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
</button>
@endsection

{{-- TÍTULO --}}
@section('header-title')
Gastos
@endsection

{{-- BOTONES DERECHA --}}
@section('header-buttons')
<button type="button" class="btn-gasto" data-bs-toggle="modal" data-bs-target="#modalNuevoGasto">
    <i data-lucide="plus" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
    <span class="btn-text">Nuevo gasto</span>
</button>
@endsection

@section('content')
    <div class="container-fluid px-3">
    <div class="card ui-card container-card my-4 gastos-panel">
        <div class="card-header gastos-panel-header">
            <div class="gastos-heading-icon"><i data-lucide="receipt" width="15" height="15" stroke-width="1.85" class="dz-icon"></i></div>
            <div><span class="gastos-eyebrow">CONTROL DE EGRESOS</span><h4 class="mb-0 fw-semibold">Gastos registrados</h4><p class="mb-0">Consulta y administra los movimientos de tu caja.</p></div>
        </div>
        <div class="card-body px-4 pb-4">
            <!-- Filtros Dinámicos -->
            <form method="GET" action="{{ route('gastos.index') }}" id="filtrosGastos" class="row g-3 mb-4 filters-group align-items-end">
                <div class="col-12 col-sm-6 col-lg-4">
                    <label for="filter-date" class="form-label">Fecha</label>
                    <input type="text" id="filter-date" name="fecha" value="{{ request('fecha', now()->toDateString()) }}" class="form-control ui-input" placeholder="Selecciona una fecha">
                </div>
                <div class="col-12 col-sm-6 col-lg-4">
                    <label for="filter-descripcion" class="form-label">Descripción</label>
                    <input type="text" id="filter-descripcion" name="descripcion" value="{{ request('descripcion') }}" class="form-control ui-input" placeholder="Filtrar por descripción">
                </div>
                <div class="col-12 col-lg-4">
                    <label for="filter-usuario" class="form-label">Usuario</label>
                    <select id="filter-usuario" name="usuario" class="form-select ui-input">
                        <option value="">Todos los usuarios</option>
                        @foreach($usuarios as $usuario)
                            <option value="{{ $usuario->id }}" @selected((string) request('usuario') === (string) $usuario->id)>{{ $usuario->nombre }}</option>
                        @endforeach
                    </select>
                </div>
            </form>

            {{-- KPIs Homologados con Dashboard --}}
            <section class="ds-kpi-grid mb-4" style="grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));">
                <x-ui.kpi
                    label="Gastos encontrados"
                    :value="$gastos->total() . ' ' . ($gastos->total() === 1 ? 'registro' : 'registros')"
                    meta="Según los filtros seleccionados"
                    icon="receipt"
                    tone="info"
                />
                <x-ui.kpi
                    label="Total filtrado"
                    :value="'S/ ' . number_format($totalFiltrado, 2)"
                    meta="Egresos operativos acumulados"
                    icon="wallet"
                    tone="danger"
                    valueId="total-gastos"
                />
            </section>

            <!-- Tabla Gastos -->
            <div class="table-responsive ui-scroll gastos-table-wrap">
                <table class="table table-hover align-middle mb-0 ui-table gastos-table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Descripción</th>
                            <th class="text-end">Monto</th>
                            <th>Método</th>
                            <th>Usuario</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>

                    <tbody id="tabla-gastos">
                    @forelse($gastos as $gasto)
                        <tr>
                            <td data-label="Fecha" class="gastos-date">
                                <span>{{ date('d/m/Y', strtotime($gasto->fecha)) }}</span><small>{{ date('H:i', strtotime($gasto->fecha)) }}</small>
                            </td>

                            <td data-label="Descripción" class="gastos-description">
                                <strong>{{ $gasto->descripcion }}</strong>
                            </td>

                            <td data-label="Monto" class="text-end gastos-amount ds-num">
                                - S/ {{ number_format($gasto->monto, 2) }}
                            </td>

                            <td data-label="Método">
                                <span class="ui-badge ui-badge-secondary text-capitalize">
                                    {{ $gasto->metodo_pago }}
                                </span>
                            </td>

                            <td data-label="Usuario" class="gastos-user">
                                {{ $gasto->usuario->nombre ?? '—' }}
                            </td>

                            <td data-label="Acciones" class="text-center">
                                @if(auth()->user()->esAdmin())
                                    <div class="action-buttons">
                                        <a href="{{ route('gastos.edit', $gasto->id) }}"
                                           class="btn-soft btn-soft-warning btn-soft-icon"
                                           title="Editar gasto"
                                           aria-label="Editar gasto">
                                            <i data-lucide="pencil" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                                        </a>

                                        <form action="{{ route('gastos.destroy', $gasto->id) }}"
                                              method="POST"
                                              class="js-confirm-delete-gasto">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="btn-soft btn-soft-danger btn-soft-icon"
                                                    title="Anular gasto"
                                                    aria-label="Anular gasto">
                                                <i data-lucide="trash-2" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr class="gastos-empty-row"><td colspan="6"><div class="py-4 text-center"><i data-lucide="receipt" width="24" height="24" stroke-width="1.85" class="d-block mx-auto mb-2 text-subtle dz-icon"></i><strong class="d-block">Sin gastos para estos filtros</strong><span class="small text-muted">Prueba con otra fecha, descripción o usuario.</span></div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Paginación -->
            <div class="mt-3">
                {{ $gastos->links() }}
            </div>
        </div>
    </div>
</div>
@include('gastos._modal_create')
@endsection

@push('scripts')
<script>
document.addEventListener("DOMContentLoaded", function () {
    const form               = document.getElementById("filtrosGastos");
    const inputFecha         = document.getElementById("filter-date");
    const filterDescripcion  = document.getElementById("filter-descripcion");
    const filterUsuario      = document.getElementById("filter-usuario");
    const initialDescription = filterDescripcion.value;

    // Usar flatpickr para seleccionar la fecha
    flatpickr("#filter-date", {
        dateFormat: "Y-m-d", // Formato de la fecha
        defaultDate: inputFecha.value,
        onChange: function () {
            form.requestSubmit();
        }
    });

    filterDescripcion.addEventListener("keydown", event => {
        if (event.key !== "Enter") return;
        event.preventDefault();
        form.requestSubmit();
    });
    filterDescripcion.addEventListener("blur", () => {
        if (filterDescripcion.value !== initialDescription) form.requestSubmit();
    });
    filterUsuario.addEventListener("change", () => form.requestSubmit());

    document.addEventListener("submit", async event => {
        const deleteForm = event.target.closest(".js-confirm-delete-gasto");
        if (!deleteForm || deleteForm.dataset.confirmed === "1") return;
        event.preventDefault();

        const btn = deleteForm.querySelector("button[type='submit']");
        if (typeof Swal === "undefined") {
            if (!window.confirm("¿Anular este gasto?")) return;
            deleteForm.dataset.confirmed = "1";
            if (btn) btn.disabled = true;
            deleteForm.submit();
            return;
        }

        const result = await Swal.fire({
            icon: "warning",
            title: "¿Anular este gasto?",
            text: "El movimiento quedará anulado en tu control de egresos.",
            showCancelButton: true,
            confirmButtonText: "Sí, anular",
            cancelButtonText: "Cancelar",
            confirmButtonColor: "#dc3545",
            reverseButtons: true
        });
        if (!result.isConfirmed) return;
        deleteForm.dataset.confirmed = "1";
        if (btn) btn.disabled = true;
        deleteForm.submit();
    });
});
</script>

@endpush
