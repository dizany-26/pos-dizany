@extends('layouts.app')
{{-- BOTÓN ATRÁS --}}
@section('header-back')
<button class="btn-header-back" onclick="history.back()">
    <i data-lucide="arrow-left" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
</button>
@endsection

{{-- TÍTULO --}}
@section('header-title')
Categorías y marcas
@endsection

{{-- BOTONES DERECHA --}}
@section('header-buttons')

@endsection

@section('content')
<div class="container py-4 parametros-page">
    <div class="parametros-tabs" role="tablist" aria-label="Tipo de parámetro">
        <button type="button" class="parametros-tab active" id="tab-categorias"
                data-parametros-tab="categorias" role="tab" aria-selected="true"
                aria-controls="panel-categorias">
            <i data-lucide="layers" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
            <span>Categorías</span>
            <span class="parametros-count">{{ $categorias->count() }}</span>
        </button>
        <button type="button" class="parametros-tab" id="tab-marcas"
                data-parametros-tab="marcas" role="tab" aria-selected="false"
                aria-controls="panel-marcas">
            <i data-lucide="tags" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
            <span>Marcas</span>
            <span class="parametros-count">{{ $marcas->count() }}</span>
        </button>
    </div>

    <section class="card ui-card container-card parametros-card parametros-panel active" id="panel-categorias"
             data-parametros-panel="categorias" role="tabpanel" aria-labelledby="tab-categorias">
        <div class="card-header parametros-toolbar">
            <div class="parametros-actions">
                <div class="ui-search-wrapper">
                    <i data-lucide="search" width="15" height="15" stroke-width="1.85" class="ui-search-icon dz-icon"></i>
                    <input type="text" id="buscador-categoria" class="form-control ui-input ui-search-input"
                           placeholder="Buscar categoría..." autocomplete="off">
                </div>
                <button class="btn-soft btn-soft-success parametros-new" data-bs-toggle="modal" data-bs-target="#modalCategoria">
                    <i data-lucide="plus" width="15" height="15" stroke-width="1.85" class="dz-icon"></i><span>Nueva categoría</span>
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="ui-scroll parametros-items-scroll">
                <div class="parametros-items-grid" id="tabla-categorias">
                    @forelse($categorias as $categoria)
                    <article class="parametro-item">
                        <div class="parametro-item-icon" aria-hidden="true"><i data-lucide="layers" width="15" height="15" stroke-width="1.85" class="dz-icon"></i></div>
                        <strong class="parametro-item-name" title="{{ $categoria->nombre }}">{{ $categoria->nombre }}</strong>
                        <div class="parametro-item-actions action-buttons">
                            <button type="button" class="btn-soft btn-soft-warning btn-soft-icon btn-editar-categoria"
                                    data-id="{{ $categoria->id }}" data-nombre="{{ $categoria->nombre }}"
                                    data-bs-toggle="modal" data-bs-target="#modalEditarCategoria" title="Editar categoría" aria-label="Editar categoría">
                                <i data-lucide="pencil" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                            </button>
                            <button type="button" class="btn-soft btn-soft-danger btn-soft-icon btn-eliminar-categoria"
                                    data-id="{{ $categoria->id }}" title="Eliminar categoría" aria-label="Eliminar categoría">
                                <i data-lucide="trash-2" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                            </button>
                        </div>
                    </article>
                    @empty
                    <div class="parametros-empty">Sin categorías registradas.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </section>

    <section class="card ui-card container-card parametros-card parametros-panel" id="panel-marcas"
             data-parametros-panel="marcas" role="tabpanel" aria-labelledby="tab-marcas" hidden>
        <div class="card-header parametros-toolbar">
            <div class="parametros-actions">
                <div class="ui-search-wrapper">
                    <i data-lucide="search" width="15" height="15" stroke-width="1.85" class="ui-search-icon dz-icon"></i>
                    <input type="text" id="buscador-marca" class="form-control ui-input ui-search-input"
                           placeholder="Buscar marca..." autocomplete="off">
                </div>
                <button class="btn-soft btn-soft-success parametros-new" data-bs-toggle="modal" data-bs-target="#modalMarca">
                    <i data-lucide="plus" width="15" height="15" stroke-width="1.85" class="dz-icon"></i><span>Nueva marca</span>
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="ui-scroll parametros-items-scroll">
                <div class="parametros-items-grid" id="tabla-marca">
                    @forelse($marcas as $marca)
                    <article class="parametro-item">
                        <div class="parametro-item-icon" aria-hidden="true"><i data-lucide="tag" width="15" height="15" stroke-width="1.85" class="dz-icon"></i></div>
                        <strong class="parametro-item-name" title="{{ $marca->nombre }}">{{ $marca->nombre }}</strong>
                        <div class="parametro-item-actions action-buttons">
                            <button type="button" class="btn-soft btn-soft-warning btn-soft-icon btn-editar-marca"
                                    data-id="{{ $marca->id }}" data-nombre="{{ $marca->nombre }}"
                                    data-bs-toggle="modal" data-bs-target="#modalEditarMarca" title="Editar marca" aria-label="Editar marca">
                                <i data-lucide="pencil" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                            </button>
                            <button type="button" class="btn-soft btn-soft-danger btn-soft-icon btn-eliminar-marca"
                                    data-id="{{ $marca->id }}" title="Eliminar marca" aria-label="Eliminar marca">
                                <i data-lucide="trash-2" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
                            </button>
                        </div>
                    </article>
                    @empty
                    <div class="parametros-empty">Sin marcas registradas.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Modal Nueva Categoría -->
<div class="modal fade" id="modalCategoria" tabindex="-1" aria-labelledby="modalCategoriaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <form action="{{ route('parametros.categorias.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Registrar Categoría</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <label class="form-label">Nombre</label>
                <input type="text" name="nombre" id="nombre_categoria" class="form-control" required>
                <small id="alerta-categoria" class="text-danger  d-block mt-1"></small>

            </div>
            <div class="modal-footer">
                <button id="btn-guardar-categoria" class="btn-soft btn-soft-success btn-soft-icon px-5" type="submit">Guardar</button>
                <button type="button" class="btn-soft btn-soft-info" data-bs-dismiss="modal">Cancelar</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalEditarCategoria" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <form method="POST" id="formEditarCategoria" class="modal-content">
            @csrf
            @method('PUT')

            <div class="modal-header">
                <h5 class="modal-title">Editar Categoría</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <label class="form-label">Nombre</label>
                <input type="text" name="nombre" id="edit_nombre_categoria" class="form-control" required>
            </div>

            <div class="modal-footer">
                <button class="btn-soft btn-soft-success" type="submit">Guardar cambios</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Nueva Marca -->
<div class="modal fade" id="modalMarca" tabindex="-1" aria-labelledby="modalMarcaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <form action="{{ route('parametros.marcas.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Registrar Marca</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <label class="form-label">Nombre</label>
                <input type="text" name="nombre" id="nombre_marca" class="form-control" required>
                <small id="alerta-marca" class="text-danger  d-block mt-1"></small>
            </div>
            <div class="modal-footer">
                <button id="btn-guardar-marca" class="btn-soft btn-soft-success btn-soft-icon px-5" type="submit">Guardar</button>
                <button type="button" class="btn-soft btn-soft-info" data-bs-dismiss="modal">Cancelar</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalEditarMarca" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <form method="POST" id="formEditarMarca" class="modal-content">
            @csrf
            @method('PUT')

            <div class="modal-header">
                <h5 class="modal-title">Editar Marca</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <label class="form-label">Nombre</label>
                <input type="text" name="nombre" id="edit_nombre_marca" class="form-control" required>
            </div>

            <div class="modal-footer">
                <button class="btn-soft btn-soft-success" type="submit">Guardar cambios</button>
            </div>
        </form>
    </div>
</div>

@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const tabs = document.querySelectorAll('[data-parametros-tab]');
        const panels = document.querySelectorAll('[data-parametros-panel]');

        function mostrarPanel(nombre, guardar = true) {
            tabs.forEach(tab => {
                const activo = tab.dataset.parametrosTab === nombre;
                tab.classList.toggle('active', activo);
                tab.setAttribute('aria-selected', activo ? 'true' : 'false');
                tab.setAttribute('tabindex', activo ? '0' : '-1');
            });

            panels.forEach(panel => {
                const activo = panel.dataset.parametrosPanel === nombre;
                panel.classList.toggle('active', activo);
                panel.hidden = !activo;
            });

            if (guardar) {
                sessionStorage.setItem('dizany-parametros-tab', nombre);
            }
        }

        tabs.forEach((tab, indice) => {
            tab.addEventListener('click', () => mostrarPanel(tab.dataset.parametrosTab));
            tab.addEventListener('keydown', event => {
                if (!['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
                event.preventDefault();
                const siguiente = event.key === 'ArrowRight'
                    ? (indice + 1) % tabs.length
                    : (indice - 1 + tabs.length) % tabs.length;
                tabs[siguiente].focus();
                mostrarPanel(tabs[siguiente].dataset.parametrosTab);
            });
        });

        const tabGuardada = sessionStorage.getItem('dizany-parametros-tab');
        if (tabGuardada && document.querySelector(`[data-parametros-tab="${tabGuardada}"]`)) {
            mostrarPanel(tabGuardada, false);
        }
    });
</script>
<script>
    function eliminarElemento(url, mensajeConfirmacion, mensajeExito) {
        Swal.fire({
            title: '¿Estás seguro?',
            text: mensajeConfirmacion,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(url, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    }
                })
                .then(res => res.json())
                .then(data => {
                    if (data.exito) {
                        Swal.fire({
                            icon: 'success',
                            title: mensajeExito,
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => location.reload());
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.mensaje || 'No se pudo eliminar.'
                        });
                    }
                })
                .catch(() => {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Ocurrió un error inesperado.'
                    });
                });
            }
        });
    }

    // Eliminar Marca
    document.querySelectorAll('.btn-eliminar-marca').forEach(button => {
        button.addEventListener('click', function () {
            const id = this.dataset.id;
            eliminarElemento(`/marcas/${id}`, 'La marca será eliminada permanentemente.', 'Marca eliminada correctamente');
        });
    });

    // Eliminar Categoría
    document.querySelectorAll('.btn-eliminar-categoria').forEach(button => {
        button.addEventListener('click', function () {
            const id = this.dataset.id;
            eliminarElemento(`/categorias/${id}`, 'La categoría será eliminada permanentemente.', 'Categoría eliminada correctamente');
        });
    });
</script>
<script>
    document.addEventListener('DOMContentLoaded', () => {

        function activarBuscador(inputId, tablaId) {

            const input = document.getElementById(inputId);

            input.addEventListener('input', () => {

                const filtro = input.value.toLowerCase();
                const filas = document.querySelectorAll(`#${tablaId} .parametro-item`);

                filas.forEach(fila => {
                    const texto = fila.textContent.toLowerCase();
                    fila.style.display = texto.includes(filtro) ? '' : 'none';
                });

            });
        }

        activarBuscador('buscador-categoria', 'tabla-categorias');
        activarBuscador('buscador-marca', 'tabla-marca');

    });
</script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const inputCategoria = document.getElementById('nombre_categoria');
        const btnGuardarCategoria = document.getElementById('btn-guardar-categoria');
        const alertaCategoria = document.getElementById('alerta-categoria');

        inputCategoria.addEventListener('input', () => {
            const nombre = inputCategoria.value.trim();

            if (nombre.length < 2) {
                alertaCategoria.textContent = '';
                btnGuardarCategoria.disabled = true;
                return;
            }

            fetch(`/validar-categoria?nombre=${encodeURIComponent(nombre)}`)
                .then(res => res.json())
                .then(data => {
                    if (data.existe) {
                        alertaCategoria.textContent = 'Ya existe una categoría con ese nombre';
                        alertaCategoria.classList.add('text-danger');
                        btnGuardarCategoria.disabled = true;
                    } else {
                        alertaCategoria.textContent = 'Nombre disponible';
                        alertaCategoria.classList.remove('text-danger');
                        alertaCategoria.classList.add('text-success');
                        btnGuardarCategoria.disabled = false;
                    }
                })
                .catch(() => {
                    alertaCategoria.textContent = 'No se pudo validar';
                    alertaCategoria.classList.add('text-danger');
                    btnGuardarCategoria.disabled = true;
                });
        });
    });
</script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
    const inputMarca = document.getElementById('nombre_marca');
    const btnGuardarMarca = document.getElementById('btn-guardar-marca');
    const alertaMarca = document.getElementById('alerta-marca');

    inputMarca.addEventListener('input', () => {
        const nombre = inputMarca.value.trim();

        if (nombre.length < 2) {
            alertaMarca.textContent = '';
            btnGuardarMarca.disabled = true;
            return;
        }

        fetch(`/validar-marca?nombre=${encodeURIComponent(nombre)}`)
            .then(res => res.json())
            .then(data => {
                if (data.existe) {
                    alertaMarca.textContent = 'Ya existe una marca con ese nombre';
                    alertaMarca.classList.add('text-danger');
                    alertaMarca.classList.remove('text-success');
                    btnGuardarMarca.disabled = true;
                } else {
                    alertaMarca.textContent = 'Nombre disponible';
                    alertaMarca.classList.remove('text-danger');
                    alertaMarca.classList.add('text-success');
                    btnGuardarMarca.disabled = false;
                }
            })
            .catch(() => {
                alertaMarca.textContent = 'No se pudo validar';
                alertaMarca.classList.add('text-danger');
                alertaMarca.classList.remove('text-success');
                btnGuardarMarca.disabled = true;
            });
        });
    });
</script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modalCategoria = document.getElementById('modalCategoria');
        const modalMarca = document.getElementById('modalMarca');

        const inputCategoria = document.getElementById('nombre_categoria');
        const alertaCategoria = document.getElementById('alerta-categoria');
        const btnGuardarCategoria = document.getElementById('btn-guardar-categoria');

        const inputMarca = document.getElementById('nombre_marca');
        const alertaMarca = document.getElementById('alerta-marca');
        const btnGuardarMarca = document.getElementById('btn-guardar-marca');

        // Al cerrar modal categoría
        modalCategoria.addEventListener('hidden.bs.modal', function () {
            inputCategoria.value = '';
            alertaCategoria.textContent = '';
            alertaCategoria.classList.remove('text-danger', 'text-success');
            btnGuardarCategoria.disabled = true;
        });

        // Al cerrar modal marca
        modalMarca.addEventListener('hidden.bs.modal', function () {
            inputMarca.value = '';
            alertaMarca.textContent = '';
            alertaMarca.classList.remove('text-danger', 'text-success');
            btnGuardarMarca.disabled = true;
        });
    });
</script>
<script>
    // Editar Categoría
    document.querySelectorAll('.btn-editar-categoria').forEach(button => {
        button.addEventListener('click', function () {
            const id = this.dataset.id;
            const nombre = this.dataset.nombre;

            document.getElementById('edit_nombre_categoria').value = nombre;
            document.getElementById('formEditarCategoria').action = `/categorias/${id}`;
        });
    });

    // Editar Marca
    document.querySelectorAll('.btn-editar-marca').forEach(button => {
        button.addEventListener('click', function () {
            const id = this.dataset.id;
            const nombre = this.dataset.nombre;

            document.getElementById('edit_nombre_marca').value = nombre;
            document.getElementById('formEditarMarca').action = `/marcas/${id}`;
        });
    });

</script>

@if(session('success'))
<script>
    document.addEventListener('DOMContentLoaded', function () {
        Swal.fire({
            toast: true,
            icon: 'success',
            title: '{{ session('success') }}',
            position: 'top-end',
            showConfirmButton: false,
            timer: 2500,
            timerProgressBar: true,
        });
    });
</script>
@endif

@endpush
