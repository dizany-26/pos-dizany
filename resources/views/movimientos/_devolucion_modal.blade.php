<div class="modal fade" id="modalDevolucion" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content return-modal">
            <form id="return-form">
                @csrf
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title"><x-ui.icon name="rotate-ccw" size="18" class="text-primary" /> Registrar devolución</h5>
                        <small class="text-muted">La venta original y su caja permanecen intactas.</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="return-search-row">
                        <div class="input-group">
                            <span class="input-group-text"><x-ui.icon name="receipt" size="16" /></span>
                            <input id="return-sale-search" class="form-control ds-input" placeholder="Número de comprobante, ej. B001-000074" autocomplete="off">
                            <button class="ds-btn ds-btn-primary return-search-button" id="return-search-button" type="button" title="Buscar venta" aria-label="Buscar venta">
                                <x-ui.icon name="search" size="16" />
                            </button>
                        </div>
                    </div>
                    <div id="return-feedback" class="alert d-none mt-3" role="alert"></div>
                    <div id="return-sale-content" class="d-none">
                        <input type="hidden" name="venta_id" id="return-sale-id">
                        <div class="return-sale-header" id="return-sale-header"></div>
                        <div id="return-tax-warning" class="ds-alert d-none mb-3" data-variant="warning">
                            <x-ui.icon name="triangle-alert" size="16" />
                            <span>Este comprobante fue emitido fiscalmente. La devolución quedará marcada para emitir la nota de crédito correspondiente.</span>
                        </div>
                        <div class="ds-table-card mb-3">
                            <div class="table-responsive">
                                <table class="table ds-table return-items-table mb-0">
                                    <thead>
                                        <tr>
                                            <th>Producto</th>
                                            <th>Disponible</th>
                                            <th style="width:120px">Cantidad</th>
                                            <th class="text-end">Importe</th>
                                            <th>Inventario</th>
                                        </tr>
                                    </thead>
                                    <tbody id="return-items"></tbody>
                                </table>
                            </div>
                        </div>
                        <div class="row g-3 mt-1">
                            <div class="col-md-6">
                                <label class="form-label">Método de reembolso</label>
                                <select class="form-select ds-select" name="metodo_reembolso">
                                    <option value="efectivo">Efectivo</option>
                                    <option value="yape">Yape</option>
                                    <option value="plin">Plin</option>
                                    <option value="tarjeta">Tarjeta</option>
                                    <option value="transferencia">Transferencia</option>
                                    <option value="otro">Otro</option>
                                </select>
                                <small class="text-muted">Solo se usará si corresponde devolver dinero.</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Motivo</label>
                                <textarea class="form-control ds-textarea" name="motivo" rows="2" maxlength="500" required placeholder="Describe por qué se devuelve el producto"></textarea>
                            </div>
                        </div>
                        <div class="return-total">
                            <span>Total seleccionado</span>
                            <strong id="return-total" class="ds-num">S/ 0.00</strong>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="ds-btn ds-btn-outline ds-btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="ds-btn ds-btn-primary ds-btn-sm" id="return-submit" disabled>
                        <x-ui.icon name="save" size="15" /> Guardar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
