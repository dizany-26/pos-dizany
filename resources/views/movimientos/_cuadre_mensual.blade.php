@php
    $mediosCuadre = \App\Models\Caja::mediosConciliables();
    $declaradoGuardado = $conciliacionMensual?->declarado ?? [];
    $diferenciaGuardada = $conciliacionMensual ? (float) $conciliacionMensual->diferencia : null;
@endphp

<div class="monthly-reconciliation">
    <div class="monthly-summary-grid">
        <x-ui.kpi label="Total recibido" icon="wallet" tone="primary" value="S/ {{ number_format($cuadreMensual['total_recibido'], 2) }}" meta="Todos los métodos de pago" class="h-100" />
        <x-ui.kpi label="Cobrado al vender" icon="calculator" tone="success" value="S/ {{ number_format($cuadreMensual['ventas_cobradas_directo'], 2) }}" meta="Ventas pagadas y adelantos" class="h-100" />
        <x-ui.kpi label="Fiados cobrados" icon="coins" tone="info" value="S/ {{ number_format($cuadreMensual['cobros_fiados'], 2) }}" meta="Pagos recibidos posteriormente" class="h-100" />
        <x-ui.kpi label="Pendiente por cobrar" icon="clock" tone="warning" value="S/ {{ number_format($cuadreMensual['por_cobrar'], 2) }}" meta="No está incluido en lo recibido" class="h-100" />
    </div>

    <details class="monthly-breakdown-collapsible monthly-collapsible">
        <summary class="monthly-panel monthly-panel-heading monthly-breakdown-heading">
            <div class="d-inline-flex align-items-center gap-2"><x-ui.icon name="pie-chart" size="16" class="text-primary" /><span>Detalle de ingresos y salidas</span></div>
            <x-ui.icon name="chevron-down" size="16" class="monthly-panel-chevron" />
        </summary>

        <div class="monthly-breakdown-grid">
            <section class="monthly-panel">
                <div class="monthly-panel-heading">
                    <div class="d-inline-flex align-items-center gap-2"><x-ui.icon name="layers" size="16" class="text-primary" /><span>Ingresos recibidos por método</span></div>
                    <strong class="ds-num">S/ {{ number_format($cuadreMensual['total_recibido'], 2) }}</strong>
                </div>
                <div class="monthly-method-list">
                    @foreach($mediosCuadre as $medio => $etiqueta)
                        <div><span>{{ $etiqueta }}</span><strong class="ds-num">S/ {{ number_format($cuadreMensual['por_metodo'][$medio] ?? 0, 2) }}</strong></div>
                    @endforeach
                </div>
            </section>

            <section class="monthly-panel">
                <div class="monthly-panel-heading">
                    <div class="d-inline-flex align-items-center gap-2"><x-ui.icon name="trending-down" size="16" class="text-danger" /><span>Salidas y control</span></div>
                </div>
                <div class="monthly-method-list monthly-control-list">
                    <div><span>Gastos operativos</span><strong class="ds-num">S/ {{ number_format($cuadreMensual['gastos'], 2) }}</strong></div>
                    <div><span>Reembolsos por devoluciones</span><strong class="text-danger ds-num">S/ {{ number_format($cuadreMensual['devoluciones'] ?? 0, 2) }}</strong></div>
                    <div class="monthly-purchases-row"><span>Compras de mercadería pagadas</span><strong class="ds-num">S/ {{ number_format($cuadreMensual['compras_pagadas'], 2) }}</strong></div>
                    <div><span>Retiros de caja</span><strong class="ds-num">S/ {{ number_format($cuadreMensual['retiros'], 2) }}</strong></div>
                    <div><span>Refuerzos de caja</span><strong class="ds-num">S/ {{ number_format($cuadreMensual['refuerzos'], 2) }}</strong></div>
                    <div class="monthly-net-row"><span>Disponible después de gastos y devoluciones</span><strong class="ds-num">S/ {{ number_format($cuadreMensual['disponible_despues_salidas'], 2) }}</strong></div>
                    <div><span>Ganancia reconocida</span><strong class="ds-num">S/ {{ number_format($ganancias ?? 0, 2) }}</strong></div>
                </div>
                <p class="small text-muted mt-3 mb-0 d-flex align-items-start gap-2">
                    <x-ui.icon name="info" size="15" class="mt-0.5 flex-shrink-0 text-primary" />
                    <span>Las devoluciones reducen lo disponible en el periodo en que se reembolsa el dinero. Las compras de mercadería son informativas y los retiros solo cambian la ubicación del efectivo.</span>
                </p>
            </section>
        </div>
    </details>

    <form method="POST" action="{{ route('movimientos.cuadre-mensual.guardar') }}" class="monthly-form" id="monthlyReconciliationForm">
        @csrf
        <input type="hidden" name="periodo" value="{{ $cuadreMensual['periodo'] }}">
        <input type="hidden" name="editar" value="0" id="monthlyEditMode">
        <div class="monthly-form-heading">
            <div>
                <span class="ds-page-eyebrow mb-1">Verificación</span>
                <h4 class="h5 fw-bold mb-1">¿Cuánto puedes comprobar realmente?</h4>
                <p class="small text-muted mb-0">Usa los cierres de efectivo y los movimientos de Yape, Plin, tarjeta y transferencias del mes.</p>
            </div>
            <button type="button" class="ds-btn ds-btn-info ds-btn-sm" id="copyMonthlyExpected" @disabled($conciliacionMensual)>
                <x-ui.icon name="copy" size="15" /> Copiar montos del sistema
            </button>
        </div>

        <div class="monthly-form-table">
            <div class="monthly-form-row monthly-form-header">
                <span>Método</span><span>Sistema</span><span>Verificado por ti</span><span>Diferencia</span>
            </div>
            @foreach($mediosCuadre as $medio => $etiqueta)
                @php
                    $esperadoMedio = (float) ($cuadreMensual['por_metodo'][$medio] ?? 0);
                    $valorDeclarado = old(
                        "declarado.$medio",
                        array_key_exists($medio, $declaradoGuardado)
                            ? $declaradoGuardado[$medio]
                            : ($esperadoMedio == 0.0 ? 0 : null)
                    );
                @endphp
                <div class="monthly-form-row" data-monthly-row data-expected="{{ number_format($esperadoMedio, 2, '.', '') }}">
                    <label for="monthly-{{ $medio }}" class="fw-semibold">{{ $etiqueta }}</label>
                    <strong class="ds-num">S/ {{ number_format($esperadoMedio, 2) }}</strong>
                    <div class="monthly-money-input">
                        <span>S/</span>
                        <input id="monthly-{{ $medio }}" type="number" name="declarado[{{ $medio }}]"
                               min="0" step="0.01" inputmode="decimal" @if($esperadoMedio > 0) required @endif
                               value="{{ $valorDeclarado === null ? '' : number_format((float)$valorDeclarado, 2, '.', '') }}"
                               placeholder="0.00" data-monthly-declared @readonly($conciliacionMensual)>
                    </div>
                    <strong class="monthly-row-difference ds-num" data-monthly-difference>—</strong>
                </div>
                @error("declarado.$medio")<small class="text-danger d-block mb-2">{{ $message }}</small>@enderror
            @endforeach
        </div>

        <div class="monthly-form-footer">
            <div>
                <label for="monthly-observations" class="form-label">Observaciones</label>
                <textarea id="monthly-observations" name="observaciones" class="form-control ds-textarea" rows="3" maxlength="1000" placeholder="Explica cualquier diferencia encontrada..." @readonly($conciliacionMensual)>{{ old('observaciones', $conciliacionMensual?->observaciones) }}</textarea>
                @error('observaciones')<small class="text-danger d-block mt-1">{{ $message }}</small>@enderror
            </div>
            <div class="monthly-totals">
                <div><span>Total del sistema</span><strong class="ds-num">S/ {{ number_format($cuadreMensual['total_recibido'], 2) }}</strong></div>
                <div><span>Total verificado</span><strong id="monthlyDeclaredTotal" class="ds-num">S/ 0.00</strong></div>
                <div class="monthly-final-difference fw-bold"><span>Diferencia</span><strong id="monthlyDifferenceTotal" class="ds-num">S/ 0.00</strong></div>
                <small class="text-muted">Positivo: sobra · Negativo: falta</small>
                @if($conciliacionMensual)
                    <button type="button" class="ds-btn ds-btn-outline monthly-edit-button" id="editMonthlyReconciliation">
                        <x-ui.icon name="pencil" size="15" /> Editar cuadre
                    </button>
                @endif
                <button type="submit" class="ds-btn ds-btn-success monthly-save-button" @disabled($conciliacionMensual)>
                    <x-ui.icon :name="$conciliacionMensual ? 'check-circle-2' : 'save'" size="15" />
                    {{ $conciliacionMensual ? 'Cuadre ya guardado' : 'Guardar cuadre mensual' }}
                </button>
            </div>
        </div>
        @if($conciliacionMensual)
            <small class="text-muted d-block mt-3">Guardado por {{ $conciliacionMensual->usuario?->nombre ?? 'Administrador' }} el {{ $conciliacionMensual->updated_at->format('d/m/Y H:i') }}.</small>
        @endif
    </form>
</div>
