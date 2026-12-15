@extends('layouts.app')

@section('header-back')
<button type="button" class="btn-header-back" onclick="history.back()" aria-label="Volver">
    <x-ui.icon name="arrow-left" size="16" />
</button>
@endsection

@section('header-title')
Nueva venta
@endsection

@section('header-buttons')
<button type="button" id="btn-atajos-venta" class="ds-btn ds-btn-info ds-btn-icon ds-btn-sm ventas-f1-btn"
        data-tooltip="Atajos de teclado (F1)" aria-label="Ver atajos de teclado">
    <span class="fw-bold ds-mono" style="font-size: 0.72rem;">F1</span>
</button>

<div class="pos-espera-wrapper">
    <button type="button" id="btn-pos-espera" class="ds-btn ds-btn-info ds-btn-sm btn-pos-espera">
        <x-ui.icon name="receipt" size="15" />
        <span class="btn-text">Ventas en espera</span>
        <span id="pos-espera-count" class="ds-badge ds-badge-primary">0</span>
    </button>

    <div id="pos-espera-panel" class="pos-espera-panel d-none"></div>
</div>

<div class="ordenar-wrapper">
    <button type="button" id="btn-ordenar" class="ds-btn ds-btn-outline ds-btn-icon ds-btn-sm btn-ordenar"
            data-tooltip="Ordenar productos" aria-label="Ordenar productos">
        <x-ui.icon name="arrow-up-down" size="15" />
    </button>
</div>

<button type="button" class="ds-btn ds-btn-outline ds-btn-sm btn-gasto" data-bs-toggle="modal" data-bs-target="#modalNuevoGasto">
    <x-ui.icon name="wallet" size="15" />
    <span class="btn-text">Nuevo gasto</span>
</button>
@endsection

@section('content')
<div class="container-fluid ventas-treinta">
    <div class="treinta-body">

        {{-- COLUMNA IZQUIERDA: BÚSQUEDA + CATEGORÍAS + GRILLA --}}
        <div class="treinta-col izquierda">
            <div class="contenedor-buscador">
                <div class="ventas-search-row">
                    <div class="ventas-search-field">
                        <x-ui.icon name="search" size="16" class="ventas-search-icon" />
                        <input type="text" id="buscar_producto" class="form-control ds-input ventas-search-input"
                               placeholder="Buscar productos por nombre o código...">
                        <button type="button" id="limpiar_busqueda_producto"
                                class="ventas-search-clear" aria-label="Limpiar búsqueda" hidden>
                            <x-ui.icon name="x" size="15" />
                        </button>
                    </div>
                    <button type="button"
                            id="btnEscanearVenta"
                            class="ds-btn ds-btn-info ventas-scan-btn"
                            title="Escanear código de barras"
                            aria-label="Escanear código de barras">
                        <x-ui.icon name="scan-barcode" size="18" />
                    </button>
                </div>

                <div id="ventas-categorias-panel" class="ventas-categorias-collapse">
                    <div class="ventas-categorias" role="tablist" aria-label="Categorías de productos">
                        <button type="button" class="btn-filtro-categoria active" data-cat="0">Todos</button>
                        @foreach($categorias as $cat)
                            <button type="button" class="btn-filtro-categoria" data-cat="{{ $cat->id }}">
                                {{ strtoupper($cat->nombre) }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <div id="resultados-busqueda" class="productos-scroll row g-3">
                {{-- Productos renderizados por ventas_productos.js --}}
            </div>
        </div>

        {{-- COLUMNA DERECHA: CARRITO & FLUJO DE COBRO --}}
        <div class="treinta-col derecha">
            <div class="mobile-cart-header">
                <div class="mobile-cart-header-left">
                    <div class="min-w-0">
                        <small id="mobile-cart-header-subtitle" class="text-muted d-block">Venta actual</small>
                        <div class="d-flex align-items-center gap-2">
                            <strong id="mobile-cart-header-title">Mi carrito</strong>
                            <span id="mobile-cart-panel-count" class="ds-badge ds-badge-primary">0 productos</span>
                        </div>
                    </div>
                </div>
                <button type="button" id="btn-cerrar-carrito-movil" class="mobile-cart-close" aria-label="Cerrar carrito">
                    <x-ui.icon name="x" size="15" />
                    <span>Cerrar</span>
                </button>
            </div>

            <div class="venta-steps">
                {{-- PASO 1: CARRITO --}}
                <div id="step-1" class="step-panel is-active">
                    <div class="pos-cart-header">
                        <span class="d-inline-flex align-items-center gap-2">
                            <x-ui.icon name="shopping-cart" size="16" class="text-primary" />
                            <span>Productos en canasta</span>
                        </span>
                        <a href="#" id="vaciar-canasta" class="pos-cart-clear-link">Vaciar canasta</a>
                    </div>

                    <div id="carrito-lista" class="carrito-scroll">
                        {{-- Productos agregados dinámicamente por ventas_carrito.js --}}
                    </div>

                    <div class="pos-cart-footer">
                        <button type="button" id="btn-ir-step2" class="ds-btn ds-btn-primary ds-btn-lg w-100 justify-content-between">
                            <span><span id="contador-items" class="ds-badge ds-badge-secondary me-1">0</span> Continuar</span>
                            <span class="ds-num">S/ <span id="total-general-footer">0.00</span></span>
                        </button>
                    </div>
                </div>

                {{-- PASO 2: FINALIZAR VENTA (PANTALLA ÚNICA DE CHECKOUT) --}}
                <div id="step-2" class="step-panel step-modal-backdrop step2-scroll">
                    <div class="step2-dialog" role="dialog" aria-modal="true" aria-labelledby="step2-title">
                        <div class="step2-dialog-header">
                            <span class="step2-dialog-icon"><x-ui.icon name="receipt" size="18" /></span>
                            <div>
                                <strong id="step2-title">Finalizar venta</strong>
                                <small>Paso 2 de 2 · Completa los datos y confirma la venta</small>
                            </div>
                            <button type="button" id="btn-cerrar-step2" class="sale-flow-close" aria-label="Cerrar y volver al carrito" title="Cerrar">
                                <x-ui.icon name="x" size="16" />
                            </button>
                        </div>

                        <div class="step2-modal-scroll">
                            <div class="step2-modal-grid">
                                <div class="step2-modal-col">
                                    <div class="step2-voucher-picker step2-card-section">
                                        <span class="step2-section-label">Comprobante</span>
                                        <div class="step2-voucher-options" role="group" aria-label="Tipo de comprobante">
                                            @if(!$taxProfile || in_array('issue_boleta', $taxCapabilities, true))
                                                <button type="button" class="step2-voucher-option" data-comprobante="boleta">
                                                    <x-ui.icon name="receipt" size="14" /> Boleta
                                                </button>
                                            @endif
                                            @if(!$taxProfile || in_array('issue_factura', $taxCapabilities, true))
                                                <button type="button" class="step2-voucher-option" data-comprobante="factura">
                                                    <x-ui.icon name="file-text" size="14" /> Factura
                                                </button>
                                            @endif
                                            <button type="button" class="step2-voucher-option" data-comprobante="nota_venta">
                                                <x-ui.icon name="file-check" size="14" /> Nota de venta
                                            </button>
                                        </div>
                                        <select id="tipo_comprobante" class="visually-hidden" data-native-select aria-label="Tipo de comprobante">
                                            @if(!$taxProfile || in_array('issue_boleta', $taxCapabilities, true))<option value="boleta">Boleta</option>@endif
                                            @if(!$taxProfile || in_array('issue_factura', $taxCapabilities, true))<option value="factura">Factura</option>@endif
                                            <option value="nota_venta">Nota de Venta</option>
                                        </select>
                                        @if($taxProfile)
                                            <small class="text-muted d-block mt-2">{{ strtoupper(str_replace('_',' ', $taxProfile->emission_system)) }} · {{ $taxProfile->default_tax_treatment === 'nrus_no_desglosado' ? 'Nuevo RUS · IGV no desglosado' : ucfirst($taxProfile->default_tax_treatment) }}</small>
                                        @endif
                                    </div>

                                    <details class="step2-disclosure" id="step2-cliente-disclosure">
                                        <summary>
                                            <span class="step2-dialog-icon" style="width: 30px; height: 30px;"><x-ui.icon name="user-check" size="15" /></span>
                                            <span class="flex-grow-1 min-w-0">
                                                <small id="step2-cliente-estado" class="d-block text-muted">Cliente</small>
                                                <strong id="step2-cliente-resumen" class="small">Público general</strong>
                                            </span>
                                            <span class="step2-client-actions">
                                                <button type="button" id="step2-agregar-documento" class="step2-client-action">
                                                    <x-ui.icon name="user-plus" size="13" />
                                                    <span>Agregar documento</span>
                                                </button>
                                            </span>
                                        </summary>
                                        <div class="step2-disclosure-body small">
                                            <div class="cliente-documento-modo visually-hidden" role="group" aria-label="Identificación del cliente">
                                                <input type="radio" class="btn-check" name="cliente_documento_modo" id="cliente-sin-documento" value="sin_documento" checked>
                                                <label class="btn btn-sm btn-outline-primary" for="cliente-sin-documento">Sin documento</label>
                                                <input type="radio" class="btn-check" name="cliente_documento_modo" id="cliente-con-documento" value="con_documento">
                                                <label class="btn btn-sm btn-outline-primary" for="cliente-con-documento">Con documento</label>
                                            </div>

                                            <div id="cliente-documento-campos" hidden>
                                                <div class="input-group input-group-sm mb-2">
                                                    <span class="input-group-text"><x-ui.icon name="file-text" size="14" /></span>
                                                    <select id="tipo_documento_cliente" class="form-select cliente-tipo-documento" data-native-select aria-label="Tipo de documento">
                                                        <option value="dni">DNI</option>
                                                        <option value="ruc">RUC</option>
                                                    </select>
                                                    <input type="text" id="documento" class="form-control" placeholder="DNI" inputmode="numeric" autocomplete="off">
                                                    <button id="btn-cliente-accion" class="btn btn-outline-secondary" type="button" aria-label="Registrar o guardar cliente">
                                                        <span id="icono-plus"><x-ui.icon name="plus" size="14" /></span>
                                                        <span id="icono-save" class="d-none"><x-ui.icon name="save" size="14" /></span>
                                                    </button>
                                                </div>

                                                <p id="estado_ruc" class="text-success small mb-1"></p>

                                                <div class="row g-2">
                                                    <div class="col-12 col-sm-6">
                                                        <label for="razon_social" id="razon_social_label" class="form-label small fw-semibold mb-1">Nombre completo</label>
                                                        <div class="input-group input-group-sm">
                                                            <span class="input-group-text"><x-ui.icon name="user" size="14" /></span>
                                                            <input type="text" id="razon_social" class="form-control" placeholder="Nombre completo" readonly>
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-sm-6">
                                                        <label for="direccion" class="form-label small fw-semibold mb-1">Dirección</label>
                                                        <div class="input-group input-group-sm">
                                                            <span class="input-group-text"><x-ui.icon name="building" size="14" /></span>
                                                            <input type="text" id="direccion" class="form-control" placeholder="Dirección" readonly>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </details>

                                    <details class="step2-disclosure" id="step2-extra-disclosure">
                                        <summary>
                                            <span class="step2-dialog-icon" style="width: 30px; height: 30px;"><x-ui.icon name="sliders-horizontal" size="15" /></span>
                                            <span class="flex-grow-1"><strong>Más datos de la venta</strong><small class="d-block text-muted">Fecha, hora y observaciones</small></span>
                                            <x-ui.icon name="chevron-down" size="15" />
                                        </summary>
                                        <div class="step2-disclosure-body">
                                            <div class="row g-2">
                                                <div class="col-6">
                                                    <label class="form-label small" for="fecha-emision-resumen">Fecha</label>
                                                    <div class="input-group input-group-sm">
                                                        <span class="input-group-text"><x-ui.icon name="calendar" size="13" /></span>
                                                        <input id="fecha-emision-resumen" type="text" class="form-control" value="{{ date('d/m/Y') }}" readonly>
                                                    </div>
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label small" for="hora_actual">Hora</label>
                                                    <div class="input-group input-group-sm">
                                                        <span class="input-group-text"><x-ui.icon name="clock" size="13" /></span>
                                                        <input type="time" id="hora_actual" class="form-control" value="{{ date('H:i') }}" readonly>
                                                    </div>
                                                </div>
                                                <div class="col-12 mt-2">
                                                    <label class="form-label fw-bold mb-1" for="informacion_adicional">Información adicional <span class="text-muted fw-normal">(opcional)</span></label>
                                                    <textarea id="informacion_adicional" class="form-control form-control-sm" rows="2" maxlength="500" placeholder="Referencia, entrega u otra observación"></textarea>
                                                    <small class="text-muted">Solo aparecerá en el comprobante cuando escribas algo.</small>
                                                </div>
                                            </div>
                                        </div>
                                    </details>
                                </div>

                                <div class="step2-modal-col step2-main-body">
                                    <input type="hidden" id="igv-config" value="{{ $taxProfile?->default_tax_treatment === 'gravada' ? $taxProfile->igv_rate : 0 }}">
                                    <input type="hidden" id="tax-treatment" value="{{ $taxProfile?->default_tax_treatment ?? 'nrus_no_desglosado' }}">

                                    <div class="step2-total-payment-row">
                                        <div class="resumen-box step2-total-summary">
                                            <div class="resumen-row" id="resumen-descuento-row" style="display:none">
                                                <div class="resumen-label">Descuento total:</div>
                                                <div class="resumen-value text-success ds-num" id="resumen-descuento-monto">- S/ 0.00</div>
                                            </div>
                                            <div class="resumen-row">
                                                <div class="resumen-label" id="resumen-operacion-label">{{ match($taxProfile?->default_tax_treatment) {'exonerada'=>'Op. Exoneradas:', 'inafecta'=>'Op. Inafectas:', 'nrus_no_desglosado'=>'Valor de venta:', default=>'Op. Gravadas:'} }}</div>
                                                <div class="resumen-value ds-num" id="resumen-op-gravadas">S/ 0.00</div>
                                            </div>
                                            <div class="resumen-row" @if($taxProfile?->default_tax_treatment !== 'gravada') style="display:none" @endif>
                                                <div class="resumen-label">IGV (<span id="resumen-igv-porcentaje">0%</span>):</div>
                                                <div class="resumen-value ds-num" id="resumen-igv-monto">S/ 0.00</div>
                                            </div>
                                            <div class="resumen-row resumen-total">
                                                <div class="resumen-label">TOTAL:</div>
                                                <div class="resumen-value" id="resumen-total">S/ 0.00</div>
                                            </div>
                                        </div>

                                        <div class="step2-condition-card">
                                            <label class="form-label fw-bold mb-1" for="estado_pago">Condición de pago</label>
                                            <select id="estado_pago" class="form-select ds-select" data-select-dropdown-parent="#step-2">
                                                <option value="pagado">Pagado</option>
                                                <option value="pendiente">Pendiente</option>
                                                <option value="credito">Crédito</option>
                                            </select>
                                        </div>
                                    </div>

                                    <input type="hidden" name="op_gravadas" value="0">
                                    <input type="hidden" name="total" value="0">
                                    <input type="hidden" name="monto_pagado" value="0">
                                    <input type="hidden" id="vuelto-total-venta" value="0.00">

                                    <div id="step2-metodo-pago-section">
                                        <label class="form-label fw-bold mb-2">Método de pago:</label>
                                        <div class="metodo-pago-opciones">
                                            @foreach([
                                                ['efectivo','efectivo.svg','Efectivo'],
                                                ['tarjeta','tarjeta.svg','Tarjeta'],
                                                ['transferencia','transferencia.svg','Transf.'],
                                                ['plin','plin.svg','Plin'],
                                                ['yape','yape.svg','Yape'],
                                                ['otro','otro.svg','Otro'],
                                            ] as $mp)
                                                <div class="metodo-pago-item" data-value="{{ $mp[0] }}" title="{{ $mp[0] === 'transferencia' ? 'Transferencia' : $mp[2] }}">
                                                    <img src="/images/{{ $mp[1] }}" class="icon-img" alt="{{ $mp[2] }}">
                                                    <span class="label">{{ $mp[2] }}</span>
                                                </div>
                                            @endforeach
                                            <div class="metodo-pago-item metodo-pago-mixto" data-value="mixto" title="Pago mixto">
                                                <img src="/images/mixto.svg" class="icon-img" alt="Mixto">
                                                <span class="label">Mixto</span>
                                            </div>
                                        </div>
                                        <input type="hidden" id="metodo_pago" name="metodo_pago" value="">
                                    </div>

                                    {{-- SECCIÓN DINÁMICA SEGÚN CONDICIÓN Y MÉTODO DE PAGO --}}
                                    <div id="checkout-dynamic-panel" class="checkout-dynamic-panel d-none">
                                        <div id="step3-pago-wrap" class="step3-field-card d-none">
                                            <label class="form-label d-flex align-items-center gap-2 mb-1" id="step3-pago-label" for="vuelto-paga">
                                                <x-ui.icon name="banknote" size="15" class="text-primary" /> Efectivo recibido
                                            </label>
                                            <div class="step3-money-input">
                                                <span>S/</span>
                                                <input type="number" id="vuelto-paga" class="form-control ds-input" min="0" step="0.01" placeholder="Opcional">
                                            </div>
                                            <div id="step3-quick-cash" class="step3-quick-cash d-none" aria-label="Montos rápidos de efectivo"></div>
                                        </div>

                                        <div id="step3-resultado-wrap" class="step3-field-card step3-result-card d-none">
                                            <label class="form-label d-flex align-items-center gap-2 mb-1" id="step3-resultado-label" for="vuelto-mostrar">
                                                <x-ui.icon name="coins" size="15" class="text-success" /> Vuelto
                                            </label>
                                            <input type="text" id="vuelto-mostrar" class="form-control ds-input ds-num fw-bold" value="S/ 0.00" readonly>
                                        </div>

                                        <div id="pago-mixto-wrap" class="d-none">
                                            <x-ui.alert variant="info" class="py-2 mb-2 small">
                                                Divide el total entre 2 o más métodos.
                                            </x-ui.alert>
                                            <div class="row g-2" id="pago-mixto-metodos">
                                                @foreach([
                                                    'efectivo' => 'Parte en efectivo', 'yape' => 'Parte en Yape', 'plin' => 'Parte en Plin',
                                                    'tarjeta' => 'Tarjeta', 'transferencia' => 'Transferencia', 'otro' => 'Otro'
                                                ] as $value => $label)
                                                    <div class="col-6">
                                                        <label class="form-label small mb-1" for="pago-mixto-{{ $value }}">{{ $label }}</label>
                                                        <div class="input-group input-group-sm">
                                                            <span class="input-group-text">S/</span>
                                                            <input type="number" class="form-control pago-mixto-monto"
                                                                   id="pago-mixto-{{ $value }}" data-metodo="{{ $value }}"
                                                                   min="0" step="0.01" placeholder="0.00">
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                            <div id="pago-mixto-efectivo-recibido-wrap" class="mt-2 d-none">
                                                <label class="form-label fw-bold small mb-1" for="pago-mixto-efectivo-recibido">Efectivo entregado</label>
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text">S/</span>
                                                    <input type="number" id="pago-mixto-efectivo-recibido" class="form-control" min="0" step="0.01" placeholder="Opcional: importe exacto">
                                                </div>
                                                <small class="text-muted">Ingresa el monto entregado en efectivo para calcular el vuelto.</small>
                                            </div>
                                            <div class="pago-mixto-resumen mt-2">
                                                <div><span>Total asignado</span><strong id="pago-mixto-asignado">S/ 0.00</strong></div>
                                                <div><span id="pago-mixto-diferencia-label">Falta distribuir</span><strong id="pago-mixto-diferencia">S/ 0.00</strong></div>
                                                <div id="pago-mixto-vuelto-row" class="d-none"><span>Vuelto</span><strong id="pago-mixto-vuelto">S/ 0.00</strong></div>
                                            </div>
                                        </div>

                                        <div id="credito-vencimiento-wrap" class="step3-field-card d-none">
                                            <label class="form-label d-flex align-items-center gap-2 mb-1" for="credito-vencimiento">
                                                <x-ui.icon name="calendar" size="15" class="text-warning" /> Vencimiento del pago pendiente
                                            </label>
                                            <input type="date" id="credito-vencimiento" class="form-control ds-input" min="{{ date('Y-m-d') }}">
                                            <small class="text-muted d-block mt-1">Requerido cuando la venta queda pendiente o con saldo al crédito.</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="pos-cart-footer d-flex justify-content-between gap-2">
                            <button type="button" id="btn-volver-step1" class="ds-btn ds-btn-outline venta-step-btn venta-step-btn-back">
                                <x-ui.icon name="arrow-left" size="15" /> Volver
                            </button>
                            <button type="button" id="btn-confirmar-venta" class="ds-btn ds-btn-success flex-grow-1 justify-content-center venta-step-btn venta-step-btn-primary">
                                <x-ui.icon name="check" size="15" /> Confirmar venta
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<button type="button"
        id="btn-carrito-movil"
        class="mobile-cart-launcher"
        aria-controls="step-1"
        aria-expanded="false"
        aria-label="Abrir carrito">
    <span class="mobile-cart-launcher-icon">
        <x-ui.icon name="shopping-cart" size="18" />
        <span id="mobile-cart-count" class="mobile-cart-launcher-count">0</span>
    </span>
    <span class="mobile-cart-launcher-meta">
        <small class="mobile-cart-launcher-label">Mi carrito</small>
        <strong id="mobile-cart-total" class="mobile-cart-launcher-total ds-num">S/ 0.00</strong>
    </span>
    <x-ui.icon name="chevron-right" size="16" class="mobile-cart-launcher-arrow" />
</button>

{{-- MODAL ORDENAR PRODUCTOS --}}
<x-ui.modal id="modalOrdenar" title="Ordenar inventario" icon="arrow-up-down">
    <p class="text-muted small mb-3">Solo puedes aplicar un orden a la vez</p>

    <label class="fw-bold small text-muted mb-1 d-block">Por stock</label>
    <div class="d-flex gap-2 mb-3">
        <button type="button" class="orden-btn ds-btn ds-btn-info ds-btn-sm w-100 justify-content-center" data-type="stock_asc">Menos stock</button>
        <button type="button" class="orden-btn ds-btn ds-btn-info ds-btn-sm w-100 justify-content-center" data-type="stock_desc">Más stock</button>
    </div>

    <label class="fw-bold small text-muted mb-1 d-block">Por ventas (últimos 30 días)</label>
    <div class="d-flex gap-2 mb-3">
        <button type="button" class="orden-btn ds-btn ds-btn-info ds-btn-sm w-100 justify-content-center" data-type="menos_vendidos">Menos vendidos</button>
        <button type="button" class="orden-btn ds-btn ds-btn-info ds-btn-sm w-100 justify-content-center" data-type="mas_vendidos">Más vendidos</button>
    </div>

    <label class="fw-bold small text-muted mb-1 d-block">Por nombre</label>
    <div class="d-flex gap-2 mb-3">
        <button type="button" class="orden-btn ds-btn ds-btn-info ds-btn-sm w-100 justify-content-center" data-type="az">Nombre A-Z</button>
        <button type="button" class="orden-btn ds-btn ds-btn-info ds-btn-sm w-100 justify-content-center" data-type="za">Nombre Z-A</button>
    </div>

    <label class="fw-bold small text-muted mb-1 d-block">Por fecha de creación</label>
    <div class="d-flex gap-2 mb-3">
        <button type="button" class="orden-btn ds-btn ds-btn-info ds-btn-sm w-100 justify-content-center" data-type="fecha_asc">Más antiguo</button>
        <button type="button" class="orden-btn ds-btn ds-btn-info ds-btn-sm w-100 justify-content-center" data-type="fecha_desc">Más reciente</button>
    </div>

    <label class="fw-bold small text-muted mb-1 d-block">Por precio</label>
    <div class="d-flex gap-2">
        <button type="button" class="orden-btn ds-btn ds-btn-info ds-btn-sm w-100 justify-content-center" data-type="precio_asc">Más bajo</button>
        <button type="button" class="orden-btn ds-btn ds-btn-info ds-btn-sm w-100 justify-content-center" data-type="precio_desc">Más alto</button>
    </div>

    <x-slot:footer>
        <button type="button" class="ds-btn ds-btn-outline" id="btn-limpiar-orden">Limpiar</button>
        <button type="button" class="ds-btn ds-btn-primary" id="btn-aplicar-orden">Aplicar</button>
    </x-slot:footer>
</x-ui.modal>

{{-- MODAL REGISTRAR CLIENTE --}}
<div class="modal fade" id="clientModal" tabindex="-1" aria-labelledby="clientModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content client-quick-modal">
            <form id="clientForm">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="clientModalLabel">
                            <x-ui.icon name="user-plus" size="17" class="text-primary" />
                            <span>Registrar cliente</span>
                        </h5>
                        <small class="text-muted">Registro manual cuando la consulta no esté disponible.</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 mb-2">
                        <div class="col-4">
                            <label for="client_document_type" class="form-label">Tipo</label>
                            <select class="form-select ds-select" id="client_document_type" data-native-select>
                                <option value="DNI">DNI</option>
                                <option value="RUC">RUC</option>
                            </select>
                        </div>
                        <div class="col-8">
                            <label for="client_document" class="form-label">Documento</label>
                            <input type="text" class="form-control ds-input" id="client_document" inputmode="numeric" autocomplete="off" maxlength="8" placeholder="8 dígitos" required>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label for="client_name" id="client_name_label" class="form-label">Nombre completo</label>
                        <input type="text" class="form-control ds-input" id="client_name" placeholder="Nombre completo" autocomplete="off" required>
                    </div>

                    <div class="row g-2">
                        <div class="col-7">
                            <label for="client_address" class="form-label">Dirección <span class="text-muted fw-normal">(opcional)</span></label>
                            <input type="text" class="form-control ds-input" id="client_address" autocomplete="off">
                        </div>
                        <div class="col-5">
                            <label for="client_phone" class="form-label">Teléfono <span class="text-muted fw-normal">(opcional)</span></label>
                            <input type="tel" class="form-control ds-input" id="client_phone" inputmode="tel" autocomplete="off">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="ds-btn ds-btn-outline" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="ds-btn ds-btn-success"><x-ui.icon name="save" size="15" /> Guardar cliente</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL ESCANEAR CÓDIGO DE BARRAS --}}
<div class="modal fade" id="modalEscanearVenta" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><x-ui.icon name="scan-barcode" size="18" class="text-primary" /> Escanear para venta</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="barcode-scanner-shell">
                    <div class="barcode-reader-frame">
                        <div id="venta-barcode-reader" class="barcode-reader"></div>
                    </div>

                    <div class="barcode-camera-controls">
                        <label class="barcode-camera-select-wrap d-none" id="ventaBarcodeCameraSelectWrap">
                            <span><x-ui.icon name="camera" size="14" /> Cámara</span>
                            <select id="ventaBarcodeCameraSelect" class="form-select ds-select"></select>
                        </label>
                        <label class="barcode-zoom-control d-none" id="ventaBarcodeZoomControl">
                            <span><x-ui.icon name="search" size="14" /> Zoom <b id="ventaBarcodeZoomValue">1.0×</b></span>
                            <input type="range" id="ventaBarcodeZoomRange" min="1" max="3" step="0.1" value="1">
                        </label>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-2">
                        <button type="button" class="ds-btn ds-btn-info ds-btn-sm d-none" id="btnVentaBarcodeTorch" title="Encender o apagar linterna" aria-label="Encender o apagar linterna">
                            <x-ui.icon name="zap" size="14" />
                            <span>Linterna</span>
                        </button>
                        <button type="button" class="ds-btn ds-btn-info ds-btn-sm d-none" id="btnVentaBarcodeZoom" title="Optimizar para códigos pequeños" aria-label="Optimizar para códigos pequeños">
                            <x-ui.icon name="search" size="14" />
                            <span>Código pequeño</span>
                        </button>
                        <button type="button" class="ds-btn ds-btn-info ds-btn-sm" id="btnVentaBarcodePhoto" title="Tomar una foto o elegir una imagen" aria-label="Escanear código desde una fotografía">
                            <x-ui.icon name="camera" size="14" />
                            <span>Usar foto</span>
                        </button>
                        <input type="file" id="ventaBarcodePhotoInput" accept="image/*" capture="environment" hidden>
                    </div>

                    <p id="ventaBarcodeScannerStatus" class="small text-muted mt-2 mb-1">
                        Escanea un código para enviarlo directo al carrito.
                    </p>
                    <small class="text-muted">
                        Para códigos pequeños usa <b>Código pequeño</b>, ajusta el zoom o toma una foto nítida.
                    </small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="ds-btn ds-btn-outline" id="btnCerrarEscanerVenta">Cerrar</button>
            </div>
        </div>
    </div>
</div>

{{-- MODAL VENTA EXITOSA --}}
<div class="modal fade" id="modalVentaExitosa" tabindex="-1" aria-labelledby="modalVentaExitosaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered post-sale-dialog">
        <div class="modal-content text-center">
            <div class="modal-body p-4">
                <div class="mx-auto mb-2 d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 54px; height: 54px; background: var(--ds-success-soft); color: var(--ds-success-ink);">
                    <x-ui.icon name="check-circle-2" size="28" />
                </div>
                <h4 class="fw-bold mb-1" id="modalVentaExitosaLabel">¡Venta registrada!</h4>
                <p class="text-muted small mb-3" id="post-sale-subtitle">Comprobante <strong id="post-sale-code">—</strong></p>

                <div class="post-sale-total-card mb-3">
                    <span class="post-sale-total-label">Importe total</span>
                    <strong class="post-sale-total-amount ds-num" id="post-sale-total">S/ 0.00</strong>
                </div>

                <div class="post-sale-format-section mb-3">
                    <span class="post-sale-section-label">Formato del comprobante</span>
                    <div class="post-sale-format-toggle" role="group" aria-label="Formato del comprobante">
                        <button type="button" class="post-sale-format-btn is-active" data-post-format="a4" aria-pressed="true">
                            <x-ui.icon name="file-text" size="14" /> A4
                        </button>
                        <button type="button" class="post-sale-format-btn" data-post-format="ticket_80" aria-pressed="false">
                            <x-ui.icon name="receipt" size="14" /> Ticket 80 mm
                        </button>
                        <button type="button" class="post-sale-format-btn" data-post-format="ticket_50" aria-pressed="false">
                            <x-ui.icon name="receipt" size="14" /> Ticket 50 mm
                        </button>
                    </div>
                </div>

                <div class="post-sale-actions-grid mb-3">
                    <a id="btnImprimir" target="_blank" rel="noopener" class="ds-btn ds-btn-primary justify-content-center">
                        <x-ui.icon name="printer" size="15" /> Imprimir
                    </a>
                    <a id="btn-descargar" href="#" class="ds-btn ds-btn-outline justify-content-center">
                        <x-ui.icon name="download" size="15" /> Descargar PDF
                    </a>
                </div>

                <button type="button" id="btnNuevaVenta" class="ds-btn ds-btn-success w-100 justify-content-center">
                    <x-ui.icon name="plus" size="15" /> Continuar vendiendo
                </button>
            </div>
        </div>
    </div>
</div>

@include('gastos._modal_create')
<script src="{{ asset('js/ventas_dniruc.js') }}?v={{ filemtime(public_path('js/ventas_dniruc.js')) }}"></script>
<script src="https://unpkg.com/html5-qrcode"></script>
<script>
window.PRODUCTOS_INICIALES = @json($productos);
window.POS_PUEDE_DESCONTAR = @json(auth()->user()->esAdmin());
window.USUARIO_ES_ADMIN = @json(auth()->user()->esAdmin());
</script>

<script src="{{ asset('js/ventas_core.js') }}?v={{ filemtime(public_path('js/ventas_core.js')) }}"></script>
<script src="{{ asset('js/ventas_state.js') }}?v={{ filemtime(public_path('js/ventas_state.js')) }}"></script>
<script src="{{ asset('js/ventas_stock.js') }}?v={{ filemtime(public_path('js/ventas_stock.js')) }}"></script>
<script src="{{ asset('js/ventas_productos.js') }}?v={{ filemtime(public_path('js/ventas_productos.js')) }}"></script>
<script src="{{ asset('js/ventas_carrito.js') }}?v={{ filemtime(public_path('js/ventas_carrito.js')) }}"></script>
<script src="{{ asset('js/ventas_scanner.js') }}?v={{ filemtime(public_path('js/ventas_scanner.js')) }}"></script>
<script src="{{ asset('js/ventas_ui.js') }}?v={{ filemtime(public_path('js/ventas_ui.js')) }}"></script>
<script src="{{ asset('js/ventas_pagos_mixtos.js') }}?v={{ filemtime(public_path('js/ventas_pagos_mixtos.js')) }}"></script>
<script src="{{ asset('js/ventas_mobile_cart.js') }}?v={{ filemtime(public_path('js/ventas_mobile_cart.js')) }}"></script>
<script src="{{ asset('js/ventas_espera.js') }}?v={{ filemtime(public_path('js/ventas_espera.js')) }}"></script>
<script src="{{ asset('js/ventas_ordenar.js') }}?v={{ filemtime(public_path('js/ventas_ordenar.js')) }}"></script>
<script src="{{ asset('js/ventas_registro.js') }}?v={{ filemtime(public_path('js/ventas_registro.js')) }}"></script>
<script src="{{ asset('js/ventas_bootstrap.js') }}?v={{ filemtime(public_path('js/ventas_bootstrap.js')) }}"></script>
<script src="{{ asset('js/ventas_keyboard.js') }}?v={{ filemtime(public_path('js/ventas_keyboard.js')) }}"></script>

<script>
document.getElementById("btn-ordenar")?.addEventListener("click", () => {
    if (window.matchMedia("(hover: none)").matches) {
        const btn = document.getElementById("btn-ordenar");
        btn.classList.add("show-tooltip");
        setTimeout(() => btn.classList.remove("show-tooltip"), 2000);
    }
});

// Cierre de modal de finalizar venta por fondo
document.addEventListener("DOMContentLoaded", () => {
    document.getElementById("step-2")?.addEventListener("click", (event) => {
        if (event.target.id === "step-2" && typeof window.showStep === "function") {
            window.showStep(1);
        }
    });
});
</script>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const horaInput = document.getElementById('hora_actual');
    if (horaInput) {
        function actualizarHora() {
            const ahora = new Date();
            const horas = String(ahora.getHours()).padStart(2, '0');
            const minutos = String(ahora.getMinutes()).padStart(2, '0');
            const segundos = String(ahora.getSeconds()).padStart(2, '0');
            horaInput.value = `${horas}:${minutos}:${segundos}`;
        }
        setInterval(actualizarHora, 1000);
        actualizarHora();
    }
});

$(document).ready(function () {
    const clientModalElement = document.getElementById('clientModal');
    const clientDocumentType = document.getElementById('client_document_type');
    const clientDocument = document.getElementById('client_document');
    const clientNameLabel = document.getElementById('client_name_label');
    const clientNameInput = document.getElementById('client_name');

    function configureManualDocument() {
        const isRuc = clientDocumentType.value === 'RUC';
        clientDocument.maxLength = isRuc ? 11 : 8;
        clientDocument.placeholder = isRuc ? '11 dígitos' : '8 dígitos';
        clientDocument.value = clientDocument.value.replace(/\D/g, '').slice(0, clientDocument.maxLength);
        const nameText = isRuc ? 'Razón social' : 'Nombre completo';
        if (clientNameLabel) clientNameLabel.textContent = nameText;
        if (clientNameInput) clientNameInput.placeholder = nameText;
    }

    clientDocumentType?.addEventListener('change', configureManualDocument);
    clientDocument?.addEventListener('input', configureManualDocument);

    clientModalElement?.addEventListener('show.bs.modal', function () {
        const mainType = document.getElementById('tipo_documento_cliente')?.value || 'dni';
        clientDocumentType.value = mainType.toUpperCase();
        clientDocument.value = document.getElementById('documento')?.value || '';
        $('#client_name').val($('#razon_social').val() || '');
        $('#client_address').val($('#direccion').val() || '');
        configureManualDocument();
    });

    $(document).on('click', '#open-modal-btn', function () {
        $('#clientModal').modal('show');
    });

    $('#clientForm').on('submit', function (e) {
        e.preventDefault();

        const tipoDocumento = clientDocumentType.value;
        const numeroDocumento = clientDocument.value.trim();
        const longitudEsperada = tipoDocumento === 'RUC' ? 11 : 8;

        if (numeroDocumento.length !== longitudEsperada) {
            Swal.fire('Documento incompleto', `El ${tipoDocumento} debe contener ${longitudEsperada} dígitos.`, 'warning');
            clientDocument.focus();
            return;
        }

        const submitButton = this.querySelector('button[type="submit"]');
        submitButton.disabled = true;
        submitButton.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Guardando...';

        $.ajax({
            url: '/clientes',
            method: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                tipo_documento: tipoDocumento,
                numero_documento: numeroDocumento,
                nombre: $('#client_name').val(),
                direccion: $('#client_address').val(),
                telefono: $('#client_phone').val()
            },
            success: function (response) {
                const cliente = response.cliente;
                $('#razon_social').val(cliente.nombre);
                $('#direccion').val(cliente.direccion || '');
                $('#documento').val(cliente.dni || cliente.ruc);

                if (window.setClienteVentaPOS) {
                    window.setClienteVentaPOS({
                        id: cliente.id,
                        documento: cliente.dni || cliente.ruc,
                        razon: cliente.nombre,
                        direccion: cliente.direccion || ''
                    });
                }

                Swal.fire({
                    title: '¡Éxito!',
                    text: 'Cliente registrado correctamente',
                    icon: 'success',
                    confirmButtonText: 'Aceptar'
                }).then(() => {
                    $('#clientForm')[0].reset();
                    bootstrap.Modal.getOrCreateInstance(clientModalElement).hide();
                });
            },
            error: function (xhr) {
                const errores = xhr.responseJSON?.errors;
                const mensaje = errores
                    ? Object.values(errores).flat()[0]
                    : (xhr.responseJSON?.message || 'No se pudo registrar el cliente.');
                Swal.fire('No se pudo guardar', mensaje, 'error');
            },
            complete: function () {
                submitButton.disabled = false;
                const saveIcon = window.DizanyUI ? window.DizanyUI.icon('save', 15) : '';
                submitButton.innerHTML = `${saveIcon} Guardar cliente`;
                window.DizanyUI?.refreshIcons(submitButton);
            }
        });
    });
});
</script>
@endpush
