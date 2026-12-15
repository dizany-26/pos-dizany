@extends('layouts.app')

@section('header-back')
<a class="btn-header-back" href="{{ route('inventario.lotes') }}" aria-label="Volver a lotes">
    <i data-lucide="arrow-left" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
</a>
@endsection

@section('header-title')
Panel de Editar
@endsection

@section('header-buttons')
<a href="{{ route('inventario.lotes') }}" class="btn-gasto">
    <i data-lucide="layers" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
    <span class="btn-text">Ver lotes</span>
</a>
@endsection

@section('content')
<div class="container-fluid px-3 my-4" style="max-width: 1020px;">

    <div class="card ui-card container-card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="mb-0 fw-semibold d-inline-flex align-items-center gap-2">
                <x-ui.icon name="truck" size="17" class="text-primary" />
                <span>Modificar lote LT-{{ str_pad($lote->numero_lote, 5, '0', STR_PAD_LEFT) }}</span>
            </h5>
            <span class="ui-badge ui-badge-info">Stock: {{ $lote->stock_actual }} / {{ $lote->stock_inicial }} unds.</span>
        </div>

        <div class="card-body p-3 p-md-4">
            <form action="{{ route('lotes.update', $lote->id) }}" method="POST" data-lote-update-form>
                @csrf
                @method('PUT')

                <div class="inventory-entry-card">
                    <div class="inventory-step">
                        <span>1</span>
                        <div><strong>Datos del lote y precios</strong><small>Actualiza comprobante, vencimiento y tarifas de venta</small></div>
                    </div>

                    <div class="row g-3">
                        <div class="col-12">
                            <div class="ds-alert" data-variant="info">
                                <x-ui.icon name="info" size="16" />
                                <div class="small">
                                    <strong>Precio público vigente:</strong>
                                    Unidad S/ {{ number_format($lote->producto->precio_venta ?? 0, 2) }}
                                    @if($lote->producto->precio_paquete)
                                        · Paquete S/ {{ number_format($lote->producto->precio_paquete, 2) }}
                                    @endif
                                    @if($lote->producto->precio_caja)
                                        · Caja S/ {{ number_format($lote->producto->precio_caja, 2) }}
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- COLUMNA IZQUIERDA --}}
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="inv-label">Cód. Comprobante</label>
                                <input type="text"
                                    name="codigo_comprobante"
                                    class="form-control ui-input"
                                    value="{{ old('codigo_comprobante', $lote->codigo_comprobante) }}"
                                    placeholder="E-000">
                            </div>

                            <div class="mb-3">
                                <label class="inv-label">Producto</label>
                                <input type="text" class="form-control ui-input" disabled
                                    value="{{ $lote->producto->nombre }}">
                            </div>

                            <div class="mb-2">
                                <label class="inv-label">Stock</label>
                                <input type="text" class="form-control ui-input" disabled
                                    value="{{ $lote->stock_actual }} / {{ $lote->stock_inicial }}">
                            </div>

                            <small class="field-help d-flex align-items-center mb-3 gap-1">
                                <x-ui.icon name="lock" size="13" />
                                <span>El stock directo está bloqueado porque puede tener movimientos de venta.</span>
                            </small>

                            @if ($lote->fecha_vencimiento)
                                <div class="mb-3">
                                    <label class="inv-label">Fecha de vencimiento</label>
                                    <input type="date"
                                        name="fecha_vencimiento"
                                        class="form-control ui-input fecha-vencimiento-edit"
                                        value="{{ $lote->fecha_vencimiento }}">
                                </div>
                            @endif

                            <div class="form-check mt-2">
                                <input type="hidden" name="actualizar_precio_producto" value="0">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    name="actualizar_precio_producto"
                                    id="actualizar_precio_producto"
                                    value="1"
                                >
                                <label class="form-check-label fw-semibold" for="actualizar_precio_producto">
                                    Aplicar estos precios a todos los lotes del producto
                                </label>
                                <div class="field-help">
                                    Márcalo solo si deseas cambiar el precio que verá el cliente en POS, catálogo y comprobante.
                                </div>
                            </div>
                        </div>

                        {{-- COLUMNA DERECHA --}}
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="inv-label">Precio unidad</label>
                                <div class="input-group">
                                    <span class="input-group-text">S/</span>
                                    <input type="text"
                                        name="precio_unidad"
                                        class="form-control ui-input precio-decimal"
                                        value="{{ $lote->precio_unidad }}">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="inv-label">Precio paquete</label>
                                <div class="input-group">
                                    <span class="input-group-text">S/</span>
                                    <input type="text"
                                        name="precio_paquete"
                                        class="form-control ui-input precio-decimal"
                                        value="{{ $lote->precio_paquete }}">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="inv-label">Precio caja</label>
                                <div class="input-group">
                                    <span class="input-group-text">S/</span>
                                    <input type="text"
                                        name="precio_caja"
                                        class="form-control ui-input precio-decimal"
                                        value="{{ $lote->precio_caja }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- AJUSTE DE INVENTARIO --}}
                <div class="inventory-entry-card">
                    <div class="inventory-step">
                        <span>2</span>
                        <div><strong>Ajuste de inventario</strong><small>Correcciones auditadas de stock (conteo físico o merma)</small></div>
                    </div>

                    <div class="ds-alert mb-3" data-variant="warning">
                        <x-ui.icon name="triangle-alert" size="16" />
                        <span class="small">Usa este ajuste solo para correcciones de stock. Todo cambio quedará registrado en el historial de movimientos.</span>
                    </div>

                    <div class="row align-items-end g-3">
                        {{-- TIPO DE AJUSTE --}}
                        <div class="col-md-4">
                            <label class="inv-label">Tipo de ajuste</label>
                            <div class="btn-group w-100" role="group">
                                <input type="radio" class="btn-check" name="tipo_ajuste" id="ajuste_restar" value="restar">
                                <label class="btn btn-outline-danger" for="ajuste_restar">
                                    − Restar
                                </label>

                                <input type="radio" class="btn-check" name="tipo_ajuste" id="ajuste_sumar" value="sumar">
                                <label class="btn btn-outline-success" for="ajuste_sumar">
                                    + Sumar
                                </label>
                            </div>
                        </div>

                        {{-- CANTIDAD --}}
                        <div class="col-md-4">
                            <label class="inv-label">Cantidad</label>
                            <div class="d-flex align-items-center qty-control">
                                <button type="button" id="btn_minus" class="btn-qty" data-action="minus" disabled>−</button>
                                <input type="number" id="ajuste_cantidad" class="form-control ui-input text-center mx-2" value="0">
                                <button type="button" id="btn_plus" class="btn-qty" data-action="plus" disabled>+</button>
                            </div>
                            <small id="stock_resultante" class="field-help">Stock resultante: — unidades</small>
                        </div>

                        {{-- MOTIVO --}}
                        <div class="col-md-4">
                            <label class="inv-label">Motivo</label>
                            <select id="ajuste_motivo" class="form-select ui-input">
                                <option value="">Seleccionar motivo</option>
                                <option value="conteo_fisico">Conteo físico</option>
                                <option value="merma">Merma</option>
                                <option value="error_registro">Error de registro</option>
                                <option value="ajuste_admin">Ajuste administrativo</option>
                                <option value="otro">Otro</option>
                            </select>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end mt-3">
                        <button type="button" id="btn_aplicar_ajuste" class="ds-btn ds-btn-warning" disabled>
                            <x-ui.icon name="save" size="15" />
                            <span>Aplicar ajuste</span>
                        </button>
                    </div>
                </div>

                <div class="inventory-entry-footer">
                    <a href="{{ route('inventario.lotes') }}" class="btn-soft btn-soft-info">
                        Cancelar
                    </a>
                    <button type="submit" class="ds-btn ds-btn-primary" id="btnGuardarEdicionLote">
                        <x-ui.icon name="check" size="15" />
                        <span>Guardar cambios</span>
                    </button>
                </div>
            </form>

            @if(auth()->user()->esAdmin())
                <div class="inventory-entry-card mt-4">
                    <div class="inventory-step">
                        <span>3</span>
                        <div><strong>Corrección del costo de compra</strong><small>Recalcula utilidades históricas sin alterar stock ni precio público</small></div>
                    </div>

                    <div class="ds-alert mb-3" data-variant="danger">
                        <x-ui.icon name="coins" size="16" />
                        <span class="small"><strong>Esta acción no modifica el stock ni el precio de venta.</strong> El sistema recalculará la utilidad de las ventas que utilizaron este lote.</span>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <div class="ds-kpi" data-tone="info">
                                <div class="ds-kpi-top"><span class="ds-kpi-label">Costo actual / unidad</span><span class="ds-kpi-icon"><x-ui.icon name="coins" size="16" /></span></div>
                                <div class="ds-kpi-value ds-num" style="font-size: 1.15rem;">S/ {{ number_format($lote->precio_compra, 6) }}</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="ds-kpi" data-tone="warning">
                                <div class="ds-kpi-top"><span class="ds-kpi-label">Unidades vendidas</span><span class="ds-kpi-icon"><x-ui.icon name="shopping-bag" size="16" /></span></div>
                                <div class="ds-kpi-value ds-num" style="font-size: 1.15rem;">{{ number_format($unidadesVendidas) }}</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="ds-kpi" data-tone="primary">
                                <div class="ds-kpi-top"><span class="ds-kpi-label">Stock actual / inicial</span><span class="ds-kpi-icon"><x-ui.icon name="layers" size="16" /></span></div>
                                <div class="ds-kpi-value ds-num" style="font-size: 1.15rem;">{{ $lote->stock_actual }} / {{ $lote->stock_inicial }}</div>
                            </div>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('lotes.corregir-costo', $lote) }}" data-cost-correction-form>
                        @csrf
                        <div class="row g-3 align-items-end">
                            <div class="col-12 col-md-5 col-lg-4">
                                <label class="inv-label" for="nuevo_costo">Nuevo costo por unidad (S/)</label>
                                <input type="number" class="form-control ui-input @error('nuevo_costo') is-invalid @enderror"
                                       id="nuevo_costo" name="nuevo_costo" min="0" step="0.000001"
                                       value="{{ old('nuevo_costo') }}" required>
                                @error('nuevo_costo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-7 col-lg-5">
                                <label class="inv-label" for="motivo_correccion_costo">Motivo de la corrección</label>
                                <input type="text" class="form-control ui-input @error('motivo') is-invalid @enderror"
                                       id="motivo_correccion_costo" name="motivo" maxlength="500"
                                       value="{{ old('motivo') }}" placeholder="Ejemplo: costo digitado incorrectamente" required>
                                @error('motivo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-lg-3 d-grid">
                                <button type="submit" class="ds-btn ds-btn-danger">
                                    <x-ui.icon name="calculator" size="15" />
                                    <span>Corregir y recalcular</span>
                                </button>
                            </div>
                        </div>
                    </form>

                    @if($correccionesCosto->isNotEmpty())
                        <div class="table-responsive ui-scroll mt-4">
                            <table class="table ui-table table-sm align-middle mb-0">
                                <thead>
                                    <tr><th>Fecha</th><th>Costo anterior</th><th>Costo nuevo</th><th>Motivo</th><th>Responsable</th></tr>
                                </thead>
                                <tbody>
                                    @foreach($correccionesCosto as $correccion)
                                        <tr>
                                            <td class="ds-num">{{ \Carbon\Carbon::parse($correccion->created_at)->format('d/m/Y H:i') }}</td>
                                            <td class="ds-num">S/ {{ number_format($correccion->costo_anterior, 6) }}</td>
                                            <td class="ds-num fw-semibold">S/ {{ number_format($correccion->costo_nuevo, 6) }}</td>
                                            <td>{{ $correccion->motivo }}</td>
                                            <td>{{ $correccion->usuario_nombre ?? 'Usuario eliminado' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            @endif

        </div>
    </div>

</div>
@endsection

{{-- ===================== SCRIPTS ===================== --}}

@push('scripts')
<script>
document.querySelector('[data-lote-update-form]')?.addEventListener('submit', function (event) {
    if (this.dataset.submitting === '1') {
        event.preventDefault();
        return;
    }
    this.dataset.submitting = '1';
    const btn = document.getElementById('btnGuardarEdicionLote');
    if (btn) btn.disabled = true;
});

document.querySelector('[data-cost-correction-form]')?.addEventListener('submit', async function (event) {
    if (this.dataset.confirmed === '1') return;
    event.preventDefault();
    const nuevoCosto = document.getElementById('nuevo_costo')?.value || '0';
    const result = await Swal.fire({
        icon: 'warning',
        title: '¿Corregir el costo de compra?',
        html: `El nuevo costo será <strong>S/ ${Number(nuevoCosto).toFixed(6)}</strong> por unidad.<br>Se recalcularán las ganancias relacionadas.`,
        showCancelButton: true,
        confirmButtonText: 'Sí, corregir y recalcular',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#dc3545'
    });
    if (result.isConfirmed) {
        this.dataset.confirmed = '1';
        const btn = this.querySelector('button[type="submit"]');
        if (btn) btn.disabled = true;
        this.submit();
    }
});
</script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        flatpickr('.fecha-vencimiento-edit', {
            locale: 'es',
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'd F Y',
            allowInput: true,
            disableMobile: true
        });
    });
</script>

<script>
    document.addEventListener("DOMContentLoaded", () => {

        const stockActual = {{ (int) $lote->stock_actual }};
        const inputCantidad = document.getElementById("ajuste_cantidad");
        const stockResultante = document.getElementById("stock_resultante");
        const btnAplicar = document.getElementById("btn_aplicar_ajuste");
        const motivo = document.getElementById("ajuste_motivo");
        const btnMinus = document.getElementById("btn_minus");
        const btnPlus  = document.getElementById("btn_plus");

        function tipoAjuste() {
            return document.querySelector('input[name="tipo_ajuste"]:checked')?.value || null;
        }

        function actualizarBotonesCantidad() {
            const tipo = tipoAjuste();
            const cantidad = parseInt(inputCantidad.value) || 0;

            if (!tipo) {
                btnMinus.disabled = true;
                btnPlus.disabled = true;
                return;
            }

            // Si cantidad es 0 solo habilita el principal
            if (cantidad === 0) {
                if (tipo === "restar") {
                    btnMinus.disabled = false;
                    btnPlus.disabled = true;
                }

                if (tipo === "sumar") {
                    btnMinus.disabled = true;
                    btnPlus.disabled = false;
                }
            } else {
                // Si ya empezó a ajustar, ambos activos
                btnMinus.disabled = false;
                btnPlus.disabled = false;
            }
        }

        function recalcular() {
            const tipo = tipoAjuste();
            const cantidad = parseInt(inputCantidad.value) || 0;
            const cantidadAbs = Math.abs(cantidad);

            // Mostrar stock resultante
            if (!tipo || cantidadAbs === 0) {
                stockResultante.textContent = "Stock resultante: — unidades";
            } else {
                let nuevoStock = stockActual;

                if (tipo === "sumar") nuevoStock += cantidadAbs;
                if (tipo === "restar") nuevoStock -= cantidadAbs;

                stockResultante.textContent = `Stock resultante: ${nuevoStock} unidades`;

                if (nuevoStock < 0) {
                    stockResultante.textContent =
                        `Stock resultante: ${nuevoStock} unidades (inválido)`;
                }
            }

            // Validación botón aplicar
            const puedeAplicar = (
                tipo &&
                cantidadAbs > 0 &&
                motivo.value &&
                (tipo !== "restar" || (stockActual - cantidadAbs) >= 0)
            );

            btnAplicar.disabled = !puedeAplicar;
        }

        function setCantidadMagnitud(magnitud) {
            const tipo = tipoAjuste();
            if (!tipo) return;

            magnitud = Math.max(0, magnitud);

            // No permitir restar más del stock
            if (tipo === "restar" && magnitud > stockActual) {
                magnitud = stockActual;
            }

            if (tipo === "sumar") {
                inputCantidad.value = magnitud;
            }

            if (tipo === "restar") {
                inputCantidad.value = -magnitud;
            }

            actualizarBotonesCantidad();
            recalcular();
        }

        btnPlus.addEventListener("click", () => {
            const tipo = tipoAjuste();
            if (!tipo) return;

            let val = parseInt(inputCantidad.value) || 0;
            let magnitud = Math.abs(val);

            if (tipo === "sumar") {
                setCantidadMagnitud(magnitud + 1);
            }

            if (tipo === "restar") {
                // En restar, + reduce la magnitud (acercarse a 0)
                setCantidadMagnitud(magnitud - 1);
            }
        });

        btnMinus.addEventListener("click", () => {
            const tipo = tipoAjuste();
            if (!tipo) return;

            let val = parseInt(inputCantidad.value) || 0;
            let magnitud = Math.abs(val);

            if (tipo === "restar") {
                // 🔥 Aquí está la clave
                setCantidadMagnitud(magnitud + 1);
            }

            if (tipo === "sumar") {
                setCantidadMagnitud(magnitud - 1);
            }
        });


        // Cambiar tipo
        document.querySelectorAll('input[name="tipo_ajuste"]').forEach(r =>
            r.addEventListener("change", () => {

                // 🔥 Resetear cantidad al cambiar tipo
                inputCantidad.value = 0;

                actualizarBotonesCantidad();
                recalcular();
            })
        );

        inputCantidad.addEventListener("input", recalcular);
        $('#ajuste_motivo').on('change', recalcular);

        // Inicializar
        actualizarBotonesCantidad();
        recalcular();
    });
</script>

<script>
    document.addEventListener("DOMContentLoaded", function () {

        $('#ajuste_motivo').select2({
            placeholder: 'Seleccionar motivo',
            allowClear: true,
            width: '100%',
            minimumResultsForSearch: Infinity, // 👈 oculta buscador
            dropdownParent: $('#ajuste_motivo').closest('.card-body')
        });

    });
</script>

<script>
    document.getElementById('btn_aplicar_ajuste').addEventListener('click', () => {

        const tipo = document.querySelector('input[name="tipo_ajuste"]:checked')?.value;
        const cantidadRaw = parseInt(document.getElementById('ajuste_cantidad').value) || 0;
        const cantidadAbs = Math.abs(cantidadRaw);
        const motivo = document.getElementById('ajuste_motivo').value;

        // 🔥 Validación correcta
        if (!tipo || cantidadAbs === 0 || !motivo) {
            Swal.fire({
                icon: 'warning',
                title: 'Datos incompletos',
                text: 'Completa todos los campos del ajuste',
                width: 320,
                confirmButtonText: 'Entendido'
            });
            return;
        }

        Swal.fire({
            title: 'Confirmar ajuste',
            text: `¿Deseas ${tipo === 'sumar' ? 'sumar' : 'restar'} ${cantidadAbs} unidades?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Aplicar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: tipo === 'sumar' ? '#198754' : '#dc3545',
            cancelButtonColor: '#6c757d',
            width: 360,
            reverseButtons: true
        }).then((result) => {

            if (!result.isConfirmed) return;

            fetch("{{ route('lotes.ajustar', $lote->id) }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    tipo: tipo,
                    cantidad: cantidadAbs, // 🔥 enviamos positivo
                    motivo: motivo
                })
            })
            .then(res => res.json())
            .then(data => {
                Swal.fire({
                    icon: 'success',
                    title: 'Ajuste aplicado',
                    text: data.message,
                    timer: 1500,
                    showConfirmButton: false,
                    width: 320
                }).then(() => {
                    location.reload();
                });
            })
            .catch(() => {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'No se pudo aplicar el ajuste',
                    width: 320
                });
            });

        });
    });
</script>

<script>
    document.addEventListener('DOMContentLoaded', function () {

        function formatearPrecio(input) {
            let valor = input.value.replace(',', '.').trim();

            if (valor === '' || isNaN(valor)) {
                input.value = '';
                return;
            }

            let numero = parseFloat(valor);

            // Máximo 3 decimales
            let formateado = numero.toFixed(3);

            // Quitar .000, .00 innecesarios
            formateado = formateado.replace(/\.?0+$/, '');

            // Asegurar mínimo 2 decimales
            if (!formateado.includes('.')) {
                formateado += '.00';
            } else {
                let decimales = formateado.split('.')[1].length;
                if (decimales === 1) {
                    formateado += '0';
                }
            }

            input.value = formateado;
        }

        document.querySelectorAll('.precio-decimal').forEach(input => {

            // 🔥 FORMATEAR AL CARGAR
            formatearPrecio(input);

            // 🔥 FORMATEAR AL SALIR
            input.addEventListener('blur', function () {
                formatearPrecio(this);
            });

        });

    });
</script>


@endpush
