<?php
namespace App\Http\Controllers;


use App\Exports\VentasExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Validation\Rule;
use App\Models\Venta;
use App\Models\User; 
use Carbon\Carbon;
use App\Models\DetalleVenta;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Factura;
use App\Models\Configuracion;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use App\Models\Movimiento;
use App\Models\PagoVenta;
use App\Models\Lote;
use App\Models\Caja;
use App\Services\SaleLineCalculator;
use App\Services\DocumentNumberService;
use App\Jobs\SendElectronicInvoice;
use App\Models\SunatSetting;
use App\Models\PedidoCatalogo;
use App\Models\VentaBorrador;
use App\Services\Tax\TaxProfileService;


class VentaController extends Controller
{
    // Mostrar la interfaz para registrar una nueva venta
    public function index()
    {
        // Configuración (IGV, empresa, etc.)
        $config = Configuracion::first();

        // Categorías activas y ordenadas
        $categorias = \App\Models\Categoria::orderBy('nombre', 'ASC')->get();

        // Productos visibles disponibles
        $productos = Producto::where('activo', true)
            ->where('visible_en_catalogo', true)
            ->orderBy('nombre', 'ASC')
            ->get();

        $taxProfile = app(TaxProfileService::class)->current();
        $taxCapabilities = $taxProfile?->capabilities->where('enabled', true)->pluck('capability')->all() ?? [];

        return view('ventas.index', compact('config', 'categorias', 'productos', 'taxProfile', 'taxCapabilities'));
    }


public function filtrarPorCategoria(Request $request)
{
    $productos = Producto::where('categoria_id', $request->id)
        ->where('activo', true)
        ->where('visible_en_catalogo', true)
        ->orderBy('nombre', 'ASC')
        ->get();

    return response()->json($productos);
}

public function registrarVenta(Request $request)
    {
        $request->validate([
            'tipo_comprobante' => 'required|in:boleta,factura,nota_venta',
            'cliente_id'       => 'nullable|integer',
            'cliente_modo'     => 'required|in:sin_documento,con_documento',
            'tipo_documento'   => 'nullable|required_if:cliente_modo,con_documento|in:dni,ruc',
            'documento'        => 'nullable|string|max:11',
            'informacion_adicional' => 'nullable|string|max:500',
            'fecha'            => 'required|date',
            'hora'             => 'required',
            'productos'        => 'required|array|min:1',
            'productos.*.producto_id' => 'required|integer|exists:productos,id',
            'productos.*.cantidad' => 'required|integer|min:1',
            'productos.*.presentacion' => 'required|in:unidad,paquete,caja',
            'productos.*.descuento_tipo' => 'nullable|in:monto,porcentaje',
            'productos.*.descuento_valor' => 'nullable|numeric|min:0',
            'productos.*.descuento_motivo' => 'nullable|string|max:255',
            'descuento_autorizacion_token' => 'nullable|string|size:40',

            'monto_pagado'     => 'required|numeric|min:0',
            'efectivo_recibido'=> 'nullable|numeric|min:0',
            'metodo_pago'      => 'nullable|string',
            'estado_pago'      => 'nullable|in:pagado,credito,pendiente',
            'pagos'            => 'nullable|array|max:6',
            'pagos.*.metodo_pago' => 'required_with:pagos|in:efectivo,tarjeta,transferencia,plin,yape,otro',
            'pagos.*.monto'    => 'required_with:pagos|numeric|min:0.01',
            'pagos.*.efectivo_recibido' => 'nullable|numeric|min:0',
            'formato'          => 'nullable|in:a4,ticket,ticket_80,ticket_58,ticket_50',
            'credit_due_date'  => 'nullable|date|after_or_equal:fecha',
            'pedido_catalogo_id' => 'nullable|integer|exists:pedidos_catalogo,id',
            'request_key'      => 'required|string|max:100',
        ]);

        $requestKey = (string) $request->input('request_key');
        if ($ventaExistente = Venta::where('request_key', $requestKey)->first()) {
            return $this->saleSuccessResponse($ventaExistente, false, true);
        }

        $descuentoAutorizadoPor = null;
        $descuentoAutorizacionToken = (string) $request->input('descuento_autorizacion_token', '');
        $tieneDescuentos = collect($request->input('productos', []))
            ->contains(fn ($item) => (float) ($item['descuento_valor'] ?? 0) > 0);

        if ($tieneDescuentos) {
            if (auth()->user()->esAdmin()) {
                $descuentoAutorizadoPor = auth()->id();
            } else {
                $autorizacion = $request->session()->get("discount_authorizations.{$descuentoAutorizacionToken}");
                $fingerprint = $this->discountAuthorizationFingerprint($request->input('productos', []));

                if (! is_array($autorizacion)
                    || (int) ($autorizacion['seller_id'] ?? 0) !== (int) auth()->id()
                    || (int) ($autorizacion['expires_at'] ?? 0) < now()->timestamp
                    || ! hash_equals((string) ($autorizacion['fingerprint'] ?? ''), $fingerprint)) {
                    return response()->json([
                        'success' => false,
                        'type' => 'discount_authorization_required',
                        'message' => 'Los descuentos requieren una autorización vigente del administrador.',
                    ], 422);
                }

                $descuentoAutorizadoPor = (int) $autorizacion['admin_id'];
            }
        }

        if (! Caja::where('usuario_id', auth()->id())->where('estado', 'abierta')->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Debes abrir tu caja antes de registrar una venta.',
            ], 422);
        }

        DB::beginTransaction();

        try {
            $pedidoCatalogo = null;
            if ($request->filled('pedido_catalogo_id')) {
                $pedidoCatalogo = PedidoCatalogo::whereKey($request->integer('pedido_catalogo_id'))
                    ->lockForUpdate()
                    ->firstOrFail();
                if ($pedidoCatalogo->estado !== 'pendiente') {
                    throw new \Exception('Este pedido del catálogo ya fue atendido.');
                }
            }

            /* ================= CLIENTE ================= */
            $tipo = $request->tipo_comprobante;
            $sinDocumento = $request->cliente_modo === 'sin_documento';
            $documento = preg_replace('/\D+/', '', (string) $request->documento);

            if ($tipo === 'factura' && ($sinDocumento || $request->tipo_documento !== 'ruc' || strlen($documento) !== 11)) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'type' => 'client_not_found',
                    'message' => 'La factura requiere seleccionar un cliente registrado con RUC de 11 dígitos.',
                ], 422);
            }

            if ($tipo === 'boleta' && ! $sinDocumento && $request->tipo_documento !== 'dni') {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'type' => 'invalid_document_type',
                    'message' => 'La boleta permite identificar al cliente únicamente con DNI.',
                ], 422);
            }

            if ($sinDocumento && ! in_array($tipo, ['boleta', 'nota_venta'], true)) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'type' => 'client_not_found',
                    'message' => 'Este comprobante requiere identificar al cliente.',
                ], 422);
            }

            $cliente = null;
            if (! $sinDocumento) {
                $longitudEsperada = $request->tipo_documento === 'ruc' ? 11 : 8;
                if (strlen($documento) !== $longitudEsperada) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'type' => 'client_not_found',
                        'message' => $request->tipo_documento === 'ruc'
                            ? 'Ingresa un RUC válido de 11 dígitos.'
                            : 'Ingresa un DNI válido de 8 dígitos.',
                    ], 422);
                }

                $cliente = $request->filled('cliente_id')
                    ? Cliente::find($request->integer('cliente_id'))
                    : null;

                if ($cliente && (string) $cliente->{$request->tipo_documento} !== $documento) {
                    $cliente = null;
                }

                if (! $cliente) {
                    $cliente = Cliente::where($request->tipo_documento, $documento)->first();
                }

                if (! $cliente) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'type' => 'client_not_found',
                        'message' => 'El cliente todavía no está registrado. Guárdalo antes de confirmar la venta.',
                    ], 422);
                }
            }

            /* ================= FECHA ================= */
            $hora = strlen($request->hora) === 5 ? $request->hora . ':00' : $request->hora;
            $fechaHora = Carbon::createFromFormat('Y-m-d H:i:s', "{$request->fecha} {$hora}");

            /* ================= SERIE ================= */
            $taxProfiles = app(TaxProfileService::class);
            $taxProfile = $taxProfiles->current();
            if ($tipo === 'factura' && $taxProfile && !$taxProfiles->has($taxProfile, 'issue_factura')) {
                throw new \Exception('El perfil tributario activo no permite emitir facturas.');
            }
            if ($tipo === 'boleta' && $taxProfile && !$taxProfiles->has($taxProfile, 'issue_boleta')) {
                throw new \Exception('El perfil tributario activo no permite emitir boletas.');
            }
            $numbering = app(DocumentNumberService::class);
            $serie = $numbering->seriesFor($tipo);
            $correlativo = $numbering->next($serie);

            /* ================= CONFIG ================= */
            $config = Configuracion::first();
            if (! $taxProfile) {
                throw new \Exception('No existe un perfil tributario activo. Configúralo antes de registrar nuevas ventas.');
            }
            $taxTreatment = $taxProfile->default_tax_treatment;
            $igvPercent = $taxTreatment === 'gravada' ? (float) $taxProfile->igv_rate : 0;

            /* ================= VENTA BASE ================= */
            $venta = Venta::create([
                'request_key'      => $requestKey,
                'cliente_id'       => $cliente?->id,
                'usuario_id'       => auth()->id(),
                'descuento_autorizado_por' => $descuentoAutorizadoPor,
                'descuento_autorizado_at' => $descuentoAutorizadoPor ? now() : null,
                'tax_profile_id'   => $taxProfile?->id,
                'fecha'            => $fechaHora,
                'tipo_comprobante' => $tipo,
                'emission_system'  => $taxProfile?->emission_system,
                'tax_treatment'    => $taxTreatment,
                'igv_rate'         => $igvPercent,
                'serie'            => $serie,
                'correlativo'      => $correlativo,

                'metodo_pago'      => null,
                'estado'           => 'pendiente',

                'estado_sunat'     => 'pendiente',
                'op_gravadas'      => 0,
                'op_nrus'          => 0,
                'igv'              => 0,
                'total'            => 0,
                'saldo'            => 0,
                'activo'           => 1
            ]);

            /* ================= DETALLE + STOCK (POR LOTES) ================= */
            $operationBase = 0;
            \Log::info($request->productos);

            $calculator = app(SaleLineCalculator::class);

            foreach ($request->productos as $item) {

                $productoId = $item['producto_id'] ?? null;
                if (!$productoId) {
                    throw new \Exception("Producto inválido en el carrito.");
                }

                $producto = Producto::findOrFail($productoId);

                $cantidadPresentaciones = (int)($item['cantidad'] ?? 0);
                $presentacion = (string)($item['presentacion'] ?? 'unidad');

                if ($cantidadPresentaciones <= 0) {
                    throw new \Exception("Cantidad inválida para {$producto->nombre}");
                }

                // 🔒 Obtener lotes FEFO reales (bloqueados)
                $lotes = Lote::where('producto_id', $producto->id)
                    ->where('activo', 1)
                    ->where('stock_actual', '>', 0)
                    ->orderByRaw('fecha_vencimiento IS NULL')
                    ->orderBy('fecha_vencimiento', 'asc')
                    ->orderBy('fecha_ingreso', 'asc')
                    ->orderBy('id', 'asc')
                    ->lockForUpdate()
                    ->get();

                $calculation = $calculator->calculate(
                    $producto,
                    $lotes,
                    $cantidadPresentaciones,
                    $presentacion
                );

                $unidadesAfectadas = $calculation['required_units'];
                $subtotalOriginal = $calculation['subtotal'];
                $descuentoTipo = $item['descuento_tipo'] ?? null;
                $descuentoValor = round((float) ($item['descuento_valor'] ?? 0), 4);
                $descuentoMotivo = trim((string) ($item['descuento_motivo'] ?? ''));
                $factorImpuesto = 1 + ($igvPercent / 100);
                $precioPresentacionOriginal = (float) $calculation['average_presentation_price'];
                $precioPublicoOriginal = $precioPresentacionOriginal * $factorImpuesto;
                $descuentoPublicoUnitario = 0.0;

                if ($descuentoValor > 0) {
                    if (! in_array($descuentoTipo, ['monto', 'porcentaje'], true)) {
                        throw new \Exception("Selecciona un tipo de descuento válido para {$producto->nombre}.");
                    }
                    if ($descuentoTipo === 'porcentaje' && $descuentoValor >= 100) {
                        throw new \Exception("El porcentaje de descuento de {$producto->nombre} debe ser menor que 100%.");
                    }
                    if (! $descuentoAutorizadoPor) {
                        throw new \Exception('Solo un administrador puede aplicar descuentos.');
                    }
                    if ($descuentoMotivo === '') {
                        throw new \Exception("Indica el motivo del descuento para {$producto->nombre}.");
                    }
                    $descuentoPublicoUnitario = $descuentoTipo === 'porcentaje'
                        ? round($precioPublicoOriginal * ($descuentoValor / 100), 4)
                        : round($descuentoValor / $cantidadPresentaciones, 4);
                    $descuentoPublicoTotalCalculado = $descuentoTipo === 'porcentaje'
                        ? round($descuentoPublicoUnitario * $cantidadPresentaciones, 2)
                        : round($descuentoValor, 2);
                    $totalPublicoOriginal = round($precioPublicoOriginal * $cantidadPresentaciones, 2);
                    if ($descuentoPublicoTotalCalculado <= 0 || $descuentoPublicoTotalCalculado >= $totalPublicoOriginal) {
                        throw new \Exception("El descuento de {$producto->nombre} debe ser menor que el total de la línea.");
                    }
                } else {
                    $descuentoTipo = null;
                    $descuentoValor = 0;
                    $descuentoMotivo = '';
                }

                $descuentoBaseTotal = round(($descuentoPublicoUnitario / $factorImpuesto) * $cantidadPresentaciones, 2);
                $descuentoPublicoTotal = $descuentoTipo === 'monto'
                    ? round($descuentoValor, 2)
                    : round($descuentoPublicoUnitario * $cantidadPresentaciones, 2);
                $subtotal = round($subtotalOriginal - $descuentoBaseTotal, 2);
                $precioPresentacionFinal = round($subtotal / $cantidadPresentaciones, 4);
                $ganancia = round($calculation['profit'] - $descuentoBaseTotal, 2);
                $operationBase += $subtotal;

                $detalle = DetalleVenta::create([
                    'venta_id'            => $venta->id,
                    'producto_id'         => $producto->id,
                    'presentacion'        => $presentacion,
                    'cantidad'            => $cantidadPresentaciones, // ✅ YA NO ES 1
                    'unidades_afectadas'  => $unidadesAfectadas,
                    'precio_presentacion' => $precioPresentacionFinal,
                    'precio_original_presentacion' => $precioPresentacionOriginal,
                    'descuento_tipo'      => $descuentoTipo,
                    'descuento_valor'     => $descuentoValor,
                    'descuento_monto'     => $descuentoPublicoTotal,
                    'descuento_motivo'    => $descuentoMotivo ?: null,
                    'precio_unitario'     => round($subtotal / $unidadesAfectadas, 4),
                    'subtotal'            => $subtotal,
                    'ganancia'            => $ganancia,
                    'activo'              => 1
                ]);

                foreach ($calculation['allocations'] as $allocation) {
                    $lote = $allocation['lot'];
                    $lote->stock_actual -= $allocation['units'];
                    $lote->save();

                    DB::table('detalle_lote_ventas')->insert([
                        'detalle_venta_id' => $detalle->id,
                        'lote_id'          => $lote->id,
                        'cantidad'         => $allocation['units'],
                        'precio_lote'      => $allocation['presentation_price'],
                        'fecha_vencimiento'=> $lote->fecha_vencimiento,
                        'created_at'       => now(),
                        'updated_at'       => now(),
                    ]);
                }
            }

            /* ================= IGV + TOTAL ================= */
            $operationBase = round($operationBase, 2);
            $opGravadas = $taxTreatment === 'gravada' ? $operationBase : 0;
            $opExoneradas = $taxTreatment === 'exonerada' ? $operationBase : 0;
            $opInafectas = $taxTreatment === 'inafecta' ? $operationBase : 0;
            $opNrus = $taxTreatment === 'nrus_no_desglosado' ? $operationBase : 0;
            $igvMonto = round($opGravadas * ($igvPercent / 100), 2);
            $total    = round($operationBase + $igvMonto, 2);

            /* ================= PAGO / ESTADO ================= */
            $pagosEntrada = collect($request->input('pagos', []))
                ->filter(fn ($pago) => (float) ($pago['monto'] ?? 0) > 0)
                ->values();

            $pagos = $pagosEntrada
                ->map(function (array $pago) {
                    $metodo = strtolower(trim((string) $pago['metodo_pago']));
                    $monto = round((float) $pago['monto'], 2);
                    $recibido = $metodo === 'efectivo'
                        ? round((float) ($pago['efectivo_recibido'] ?? $monto), 2)
                        : null;

                    if ($metodo === 'efectivo' && $recibido < $monto) {
                        throw new \Exception('El efectivo recibido no puede ser menor que la parte pagada en efectivo.');
                    }

                    return [
                        'metodo_pago' => $metodo,
                        'monto' => $monto,
                        'efectivo_recibido' => $recibido,
                        'vuelto' => $metodo === 'efectivo' ? round($recibido - $monto, 2) : null,
                    ];
                })
                ->values();

            // Compatibilidad total con el formulario y clientes anteriores.
            if ($pagos->isEmpty() && (float) $request->monto_pagado > 0) {
                if (empty($request->metodo_pago)) {
                    throw new \Exception('Debe seleccionar un método de pago.');
                }

                $metodo = strtolower(trim((string) $request->metodo_pago));
                $recibido = $metodo === 'efectivo'
                    ? round((float) ($request->efectivo_recibido ?? $request->monto_pagado), 2)
                    : null;
                $montoAplicado = min(round((float) $request->monto_pagado, 2), $total);
                $pagos->push([
                    'metodo_pago' => $metodo,
                    'monto' => $montoAplicado,
                    'efectivo_recibido' => $recibido,
                    'vuelto' => $metodo === 'efectivo' ? max(0, round($recibido - $montoAplicado, 2)) : null,
                ]);
            }

            if ($pagos->pluck('metodo_pago')->duplicates()->isNotEmpty()) {
                throw new \Exception('Cada método de pago debe aparecer una sola vez.');
            }

            $montoPagado = round((float) $pagos->sum('monto'), 2);
            if ($montoPagado > $total) {
                throw new \Exception('La suma de los pagos no puede superar el total de la venta.');
            }
            if ($request->estado_pago === 'pagado' && abs($montoPagado - $total) > 0.009) {
                throw new \Exception('Distribuye el total completo entre los métodos de pago.');
            }

            $pagosEfectivo = $pagos->where('metodo_pago', 'efectivo');
            $efectivoRecibido = $pagosEfectivo->isNotEmpty()
                ? round((float) $pagosEfectivo->sum('efectivo_recibido'), 2)
                : null;
            $vuelto = $pagosEfectivo->isNotEmpty()
                ? round((float) $pagosEfectivo->sum('vuelto'), 2)
                : null;

            if ($montoPagado <= 0) {
                $estado = 'pendiente';
                $saldo  = $total;
                $metodoPagoVenta = null;
            } elseif ($montoPagado < $total) {
                $estado = 'credito';
                $saldo  = round($total - $montoPagado, 2);
                $metodoPagoVenta = $pagos->count() > 1 ? 'mixto' : $pagos->first()['metodo_pago'];
            } else {
                $estado = 'pagado';
                $saldo  = 0;
                $metodoPagoVenta = $pagos->count() > 1 ? 'mixto' : $pagos->first()['metodo_pago'];
            }

            if (in_array($estado, ['credito', 'pendiente'], true) && ! $request->filled('credit_due_date')) {
                throw new \Exception('Una venta al crédito requiere la fecha de vencimiento de la cuota.');
            }

            $venta->update([
                'op_gravadas' => $opGravadas,
                'op_exoneradas' => $opExoneradas,
                'op_inafectas' => $opInafectas,
                'op_nrus' => $opNrus,
                'igv'         => $igvMonto,
                'total'       => $total,
                'saldo'       => $saldo,
                'efectivo_recibido' => $efectivoRecibido,
                'vuelto'      => $vuelto,
                'estado'      => $estado,
                'metodo_pago' => $metodoPagoVenta,
                'credit_due_date' => in_array($estado, ['credito', 'pendiente'], true) ? $request->credit_due_date : null,
                'informacion_adicional' => $request->filled('informacion_adicional')
                    ? trim((string) $request->informacion_adicional)
                    : null,
            ]);

            foreach ($pagos as $pago) {
                PagoVenta::create([
                    'venta_id'    => $venta->id,
                    'usuario_id'  => auth()->id(),
                    'monto'       => $pago['monto'],
                    'metodo_pago' => $pago['metodo_pago'],
                    'efectivo_recibido' => $pago['efectivo_recibido'],
                    'vuelto' => $pago['vuelto'],
                ]);
            }

            // ============================== GENERAR PDF ==============================
            $formato = $request->input('formato', 'a4');
            $vista = match ($formato) {
                'ticket', 'ticket_80', 'ticket_58' => "comprobantes.{$tipo}_ticket",
                default  => "comprobantes.{$tipo}_a4",
            };

            if (!view()->exists($vista)) {
                throw new \Exception("La vista [$vista] no existe.");
            }

            $venta->load(['cliente', 'usuario', 'detalleVentas.producto', 'pagos']);

            // LOGO
            $logoBase64 = null;
            if ($config && $config->logo && file_exists(public_path($config->logo))) {
                $path = public_path($config->logo);
                $logoBase64 = 'data:image/' . pathinfo($path, PATHINFO_EXTENSION) .
                    ';base64,' . base64_encode(file_get_contents($path));
            }
//........................
            // QR (evita usar $venta->hash si no existe)
            //$qrData = "{$config->ruc}|{$tipo}|{$serie}|{$correlativo}|{$venta->total}|{$venta->igv}|{$venta->fecha->format('d/m/Y')}";
            //$qr = base64_encode(\QrCode::format('png')->size(120)->generate($qrData));

            //$pdf = \PDF::setOptions([
                //'isRemoteEnabled'   => true,
               // 'dpi'               => 96,
               // 'defaultMediaType'  => 'screen',
           // ])->loadView($vista, [
                //'venta' => $venta,
                //'config' => $config,
                //'qr' => $qr,
                //'logoBase64' => $logoBase64,
                //'subtotal' => $venta->op_gravadas,
               // 'igv' => $venta->igv,
               // 'total' => $venta->total,
            //]);
//.........................
// QR en SVG: no depende de Imagick
$sunatSetting = SunatSetting::current();
$tipoSunat = $tipo === 'factura' ? '01' : ($tipo === 'boleta' ? '03' : '00');
$documentoCliente = $cliente?->ruc ?: ($cliente?->dni ?: '');
$tipoDocumentoCliente = $cliente?->ruc ? '6' : ($cliente?->dni ? '1' : '0');
$qrData = implode('|', [
    $sunatSetting->fiscal_ruc ?: ($config->ruc ?? ''),
    $tipoSunat,
    $serie,
    $correlativo,
    number_format($venta->igv, 2, '.', ''),
    number_format($venta->total, 2, '.', ''),
    $venta->fecha->format('Y-m-d'),
    $tipoDocumentoCliente,
    $documentoCliente,
]);

$qr = base64_encode(
    QrCode::format('svg')
        ->size(120)
        ->generate($qrData)
);

$pdf = Pdf::setOptions([
    'isRemoteEnabled'  => true,
    'dpi'              => 96,
    'defaultMediaType' => 'screen',
])->loadView($vista, [
    'venta'      => $venta,
    'config'     => $config,
    'qr'         => $qr,
    'logoBase64' => $logoBase64,
    'subtotal'   => $venta->op_gravadas + $venta->op_exoneradas + $venta->op_inafectas + $venta->op_nrus,
    'igv'        => $venta->igv,
    'total'      => $venta->total,
    'ticketWidth'=> $formato === 'ticket_58' ? 58 : 80,
]);


            if (in_array($formato, ['ticket', 'ticket_80', 'ticket_58'], true)) {
                $ticketWidth = $formato === 'ticket_58' ? 58 : 80;
                $paperWidth = $ticketWidth === 58 ? 164.41 : 226.77;
                $lineHeight = $ticketWidth === 58 ? 26 : 28;
                $baseHeight = $ticketWidth === 58 ? 377 : 426;
                $additionalLines = $venta->informacion_adicional
                    ? max(1, (int) ceil(mb_strlen($venta->informacion_adicional) / ($ticketWidth === 58 ? 34 : 48)))
                    : 0;
                $alto = $baseHeight
                    + count($venta->detalleVentas) * $lineHeight
                    + $venta->detalleVentas->filter(fn ($detalle) => (float) $detalle->descuento_monto > 0)->count() * 10
                    + $additionalLines * ($ticketWidth === 58 ? 10 : 9)
                    + ($additionalLines > 0 ? 10 : 0)
                    + max(0, $venta->pagos->count() - 1) * ($ticketWidth === 58 ? 10 : 11)
                    + ($venta->efectivo_recibido !== null ? ($ticketWidth === 58 ? 16 : 18) : 0);
                $pdf->setPaper([0, 0, $paperWidth, $alto]);
            } else {
                $pdf->setPaper('A4');
            }

            $nombreArchivo = "{$serie}-" . str_pad($correlativo, 6, '0', STR_PAD_LEFT) . ".pdf";
            $ruta = public_path("comprobantes");
            if (!is_dir($ruta)) mkdir($ruta, 0775, true);

            $pdf->save("$ruta/$nombreArchivo");
            // Una ruta relativa funciona en localhost, IP local, ngrok o cualquier
            // dominio futuro sin conservar el host donde se creó la venta.
            $pdfUrl = "/comprobantes/{$nombreArchivo}";
            $venta->pdf_url = $pdfUrl;
            $venta->save();

            /* ================= MOVIMIENTOS ================= */
            if ($estado === 'pagado') {
                Movimiento::create([
                    'fecha' => $fechaHora->toDateString(),
                    'tipo'  => 'ingreso',
                    'subtipo' => 'venta',
                    'concepto' => "Venta {$tipo} {$serie}-" . str_pad($correlativo, 6, '0', STR_PAD_LEFT),
                    'monto' => $total,
                    'metodo_pago' => $metodoPagoVenta,
                    'estado' => 'pagado',
                    'referencia_id' => $venta->id,
                    'referencia_tipo' => 'venta',
                ]);
            } elseif ($estado === 'pendiente') {
                Movimiento::create([
                    'fecha' => $fechaHora->toDateString(),
                    'tipo' => 'ingreso',
                    'subtipo' => 'venta',
                    'concepto' => "Venta pendiente {$tipo} {$serie}-" . str_pad($correlativo, 6, '0', STR_PAD_LEFT),
                    'monto' => $total,
                    'metodo_pago' => 'fiado',
                    'estado' => 'pendiente',
                    'referencia_id' => $venta->id,
                    'referencia_tipo' => 'venta',
                ]);
            } elseif ($estado === 'credito') {

                if ($montoPagado > 0) {
                    Movimiento::create([
                        'fecha' => $fechaHora->toDateString(),
                        'tipo' => 'ingreso',
                        'subtipo' => 'venta',
                        'concepto' => "Adelanto venta {$tipo} {$serie}-" . str_pad($correlativo, 6, '0', STR_PAD_LEFT),
                        'monto' => $montoPagado,
                        'metodo_pago' => $metodoPagoVenta,
                        'estado' => 'pagado',
                        'referencia_id' => $venta->id,
                        'referencia_tipo' => 'venta',
                    ]);
                }

                Movimiento::create([
                    'fecha' => $fechaHora->toDateString(),
                    'tipo' => 'ingreso',
                    'subtipo' => 'venta',
                    'concepto' => "Saldo venta {$tipo} {$serie}-" . str_pad($correlativo, 6, '0', STR_PAD_LEFT),
                    'monto' => $saldo,
                    'metodo_pago' => 'credito',
                    'estado' => 'pendiente',
                    'referencia_id' => $venta->id,
                    'referencia_tipo' => 'venta',
                ]);
            }

            if ($pedidoCatalogo) {
                $pedidoCatalogo->update([
                    'estado' => 'atendido',
                    'venta_id' => $venta->id,
                    'atendido_en' => now(),
                ]);
            }

            DB::commit();

            if ($descuentoAutorizacionToken !== '') {
                $request->session()->forget("discount_authorizations.{$descuentoAutorizacionToken}");
            }

            if ($pedidoCatalogo) {
                app(\App\Services\PedidoCatalogoNotificationService::class)
                    ->markAsRead($pedidoCatalogo);
            }

            if (
                in_array($tipo, ['factura', 'boleta'], true)
                && in_array($estado, ['pagado', 'credito', 'pendiente'], true)
                && (!$taxProfile || $taxProfiles->has($taxProfile, 'automatic_submission'))
                && SunatSetting::current()->enabled
            ) {
                if ($tipo === 'factura') {
                    SendElectronicInvoice::dispatchAfterResponse($venta->id);
                }
            }

            return $this->saleSuccessResponse($venta, (bool) $pedidoCatalogo);

        } catch (\Exception $e) {

            DB::rollBack();

            if ($request->filled('request_key')) {
                $ventaConfirmada = Venta::where('request_key', (string) $request->input('request_key'))->first();
                if ($ventaConfirmada) {
                    Log::warning('Respuesta de venta recuperada mediante idempotencia', [
                        'venta_id' => $ventaConfirmada->id,
                        'request_key' => (string) $request->input('request_key'),
                    ]);
                    return $this->saleSuccessResponse($ventaConfirmada, false, true);
                }
            }

            $msg = $e->getMessage();

            // 🚨 Manejo especial para errores de stock
           if (strpos($msg, "STOCK|") === 0) {

                $partes = explode("|", $msg);

                return response()->json([
                    'success' => false,
                    'type' => 'stock',
                    'producto_id' => (int)($partes[1] ?? 0),
                    'producto_nombre' => $partes[2] ?? '',
                    'disponible' => (int)($partes[3] ?? 0),
                    'solicitado' => (int)($partes[4] ?? 0),
                    'lote' => $partes[5] ?? null,
                    'message' => "Stock insuficiente"
                ], 422);
            }


            \Log::error('Error registrarVenta', [
                'exception' => get_class($e),
                'message' => $msg,
                'usuario_id' => auth()->id(),
            ]);

            if ($e instanceof ModelNotFoundException) {
                return response()->json([
                    'success' => false,
                    'type' => 'product_not_found',
                    'message' => 'Uno de los productos del carrito ya no está disponible. Actualiza el listado y vuelve a agregarlo.',
                ], 422);
            }

            $businessMessages = [
                'El perfil tributario activo no permite emitir facturas.',
                'El perfil tributario activo no permite emitir boletas.',
                'No existe un perfil tributario activo. Configúralo antes de registrar nuevas ventas.',
                'Debe seleccionar un método de pago.',
                'Una venta al crédito requiere la fecha de vencimiento de la cuota.',
            ];

            if (
                in_array($msg, $businessMessages, true)
                || str_starts_with($msg, 'Cantidad inválida para ')
                || str_starts_with($msg, 'No hay precio público de ')
                || str_starts_with($msg, 'La presentación ')
                || $msg === 'Este pedido del catálogo ya fue atendido.'
            ) {
                return response()->json([
                    'success' => false,
                    'type' => 'business_rule',
                    'message' => $msg,
                ], 422);
            }

            $publicMessage = $e instanceof QueryException
                ? 'No se pudo guardar la venta en este momento. No se realizó ningún cobro ni movimiento de stock; inténtalo nuevamente.'
                : 'Ocurrió un problema al procesar la venta. No se guardaron cambios; inténtalo nuevamente o comunícate con el administrador.';

            return response()->json([
                'success' => false,
                'type' => 'server_error',
                'message' => $publicMessage,
            ], 500);
        }
    }

    private function saleSuccessResponse(Venta $venta, bool $pedidoCatalogoAtendido = false, bool $recovered = false)
    {
        if (filled($venta->request_key) && auth()->check()) {
            VentaBorrador::updateOrCreate(
                [
                    'usuario_id' => auth()->id(),
                    'uuid' => (string) $venta->request_key,
                ],
                [
                    'datos' => null,
                    'eliminado_en' => now(),
                ]
            );
        }

        $venta->loadMissing(['pagos', 'cliente']);
        $pdfUrl = $this->comprobanteUrl($venta);
        $archivo = $pdfUrl ? basename((string) parse_url($pdfUrl, PHP_URL_PATH)) : null;

        return response()->json([
            'success' => true,
            'message' => 'Venta registrada correctamente.',
            'serie' => $venta->serie,
            'correlativo' => str_pad((string) $venta->correlativo, 6, '0', STR_PAD_LEFT),
            'total' => (float) $venta->total,
            'cliente_nombre' => $venta->cliente?->nombre ?? 'Público General',
            'cliente_telefono' => (string) ($venta->cliente?->telefono ?? ''),
            'pdf_url' => $pdfUrl,
            'nombre_archivo' => $archivo,
            'comprobante_a4_url' => route('ventas.comprobante', ['venta' => $venta->id, 'formato' => 'a4'], false),
            'comprobante_ticket_80_url' => route('ventas.comprobante', ['venta' => $venta->id, 'formato' => 'ticket_80'], false),
            'comprobante_ticket_50_url' => route('ventas.comprobante', ['venta' => $venta->id, 'formato' => 'ticket_50'], false),
            'estado' => $venta->estado,
            'saldo' => (float) $venta->saldo,
            'monto_pagado' => (float) $venta->pagos->sum('monto'),
            'efectivo_recibido' => $venta->efectivo_recibido !== null ? (float) $venta->efectivo_recibido : null,
            'vuelto' => (float) ($venta->vuelto ?? 0),
            'pedido_catalogo_atendido' => $pedidoCatalogoAtendido,
            'recovered' => $recovered,
        ]);
    }

    private function normalizeComprobanteFormato(?string $formato): string
    {
        return match (strtolower((string) $formato)) {
            'ticket', 'ticket_80' => 'ticket_80',
            'ticket_58' => 'ticket_58',
            'ticket_50' => 'ticket_50',
            default => 'a4',
        };
    }

    private function comprobanteSuffix(string $formato): string
    {
        return match ($formato) {
            'ticket_50' => 'Ticket50',
            'ticket_58' => 'Ticket58',
            'ticket_80' => 'Ticket80',
            default => 'A4',
        };
    }

    private function formatNombrePdfSalida(string $baseFilename, string $formato): string
    {
        $sufijo = $this->comprobanteSuffix($formato);

        return preg_replace('/\.pdf$/i', "-{$sufijo}.pdf", $baseFilename) ?: "{$baseFilename}-{$sufijo}.pdf";
    }

    /**
     * @return array{widthMm: int, paperWidth: float, lineHeight: int, baseHeight: int, infoWrapChars: int, nameWrapChars: int}
     */
    private function ticketPaperMetrics(string $formato): array
    {
        return match ($formato) {
            'ticket_50' => [
                'widthMm' => 50,
                'paperWidth' => 141.73,
                'lineHeight' => 30,
                'baseHeight' => 445,
                'infoWrapChars' => 26,
                'nameWrapChars' => 22,
            ],
            'ticket_58' => [
                'widthMm' => 58,
                'paperWidth' => 164.41,
                'lineHeight' => 26,
                'baseHeight' => 377,
                'infoWrapChars' => 34,
                'nameWrapChars' => 30,
            ],
            default => [
                'widthMm' => 80,
                'paperWidth' => 226.77,
                'lineHeight' => 28,
                'baseHeight' => 426,
                'infoWrapChars' => 48,
                'nameWrapChars' => 42,
            ],
        };
    }

    private function renderComprobantePdf(Venta $venta, ?Configuracion $config, string $formato = 'a4'): array
    {
        $formato = $this->normalizeComprobanteFormato($formato);
        $tipo = (string) ($venta->tipo_comprobante ?: 'boleta');
        $serie = (string) ($venta->serie ?? '');
        $correlativo = (string) ($venta->correlativo ?? '');
        $esTicket = $formato !== 'a4';
        $vista = $esTicket ? "comprobantes.{$tipo}_ticket" : "comprobantes.{$tipo}_a4";

        if (! view()->exists($vista)) {
            throw new \Exception("La vista [$vista] no existe.");
        }

        $venta->loadMissing(['cliente', 'usuario', 'detalleVentas.producto', 'pagos']);
        $cliente = $venta->cliente;
        $logoBase64 = null;
        if ($config && $config->logo && file_exists(public_path($config->logo))) {
            $path = public_path($config->logo);
            $logoBase64 = 'data:image/' . pathinfo($path, PATHINFO_EXTENSION) . ';base64,' . base64_encode(file_get_contents($path));
        }
        $metrics = $esTicket ? $this->ticketPaperMetrics($formato) : null;

        $sunatSetting = SunatSetting::current();
        $tipoSunat = $tipo === 'factura' ? '01' : ($tipo === 'boleta' ? '03' : '00');
        $documentoCliente = $cliente?->ruc ?: ($cliente?->dni ?: '');
        $tipoDocumentoCliente = $cliente?->ruc ? '6' : ($cliente?->dni ? '1' : '0');
        $qrData = implode('|', [
            $sunatSetting->fiscal_ruc ?: ($config->ruc ?? ''),
            $tipoSunat,
            $serie,
            $correlativo,
            number_format($venta->igv, 2, '.', ''),
            number_format($venta->total, 2, '.', ''),
            $venta->fecha->format('Y-m-d'),
            $tipoDocumentoCliente,
            $documentoCliente,
        ]);

        $qr = base64_encode(
            QrCode::format('svg')
                ->size(120)
                ->generate($qrData)
        );

        $pdf = Pdf::setOptions([
            'isRemoteEnabled'  => true,
            'dpi'              => 96,
            'defaultMediaType' => 'screen',
        ])->loadView($vista, [
            'venta'       => $venta,
            'config'      => $config,
            'qr'          => $qr,
            'logoBase64'  => $logoBase64,
            'subtotal'    => $venta->op_gravadas + $venta->op_exoneradas + $venta->op_inafectas + $venta->op_nrus,
            'igv'         => $venta->igv,
            'total'       => $venta->total,
            'ticketWidth' => $metrics ? $metrics['widthMm'] : 80,
        ]);

        if ($metrics !== null) {
            $additionalLines = $venta->informacion_adicional
                ? max(1, (int) ceil(mb_strlen($venta->informacion_adicional) / $metrics['infoWrapChars']))
                : 0;
            $wrappedProductLines = $venta->detalleVentas->sum(function ($detalle) use ($metrics) {
                $len = mb_strlen((string) ($detalle->producto?->nombre ?? 'Producto'));

                return max(0, (int) ceil($len / $metrics['nameWrapChars']) - 1);
            });
            $clientWrapLines = max(0, (int) ceil(mb_strlen((string) ($cliente?->nombre ?? '')) / $metrics['nameWrapChars']) - 1);
            $alto = $metrics['baseHeight']
                + count($venta->detalleVentas) * $metrics['lineHeight']
                + $wrappedProductLines * 10
                + $clientWrapLines * 9
                + $venta->detalleVentas->filter(fn ($detalle) => (float) $detalle->descuento_monto > 0)->count() * 10
                + $additionalLines * ($metrics['widthMm'] <= 58 ? 10 : 9)
                + ($additionalLines > 0 ? 12 : 0)
                + ($venta->credit_due_date ? 12 : 0)
                + max(0, $venta->pagos->count() - 1) * 11
                + ($venta->efectivo_recibido !== null ? 18 : 0);
            $pdf->setPaper([0, 0, $metrics['paperWidth'], $alto]);
        } else {
            $pdf->setPaper('A4');
        }

        $filename = "{$serie}-" . str_pad($correlativo, 6, '0', STR_PAD_LEFT) . '.pdf';

        return [
            'pdf' => $pdf,
            'filename' => $filename,
        ];
    }

    public function descargarPorFormato(Request $request, Venta $venta)
    {
        $formato = $this->normalizeComprobanteFormato((string) $request->query('formato', 'a4'));

        $config = Configuracion::first();
        ['pdf' => $pdf, 'filename' => $baseFilename] = $this->renderComprobantePdf($venta, $config, $formato);
        $nombreSalida = $this->formatNombrePdfSalida($baseFilename, $formato);
        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"{$nombreSalida}\"",
        ]);
    }

    public function anular(Request $request, Venta $venta)
    {
        $data = $request->validate([
            'motivo' => ['required', 'string', 'min:10', 'max:500'],
        ]);

        DB::transaction(function () use ($venta, $data) {
            $venta = Venta::whereKey($venta->id)->lockForUpdate()->firstOrFail();
            abort_if(! $venta->activo || $venta->estado === 'anulada', 422, 'La venta ya se encuentra anulada.');
            abort_if(
                $venta->devoluciones()->exists(),
                422,
                'Esta venta ya tiene una devolución registrada. No puede anularse porque duplicaría la reposición de stock y el ajuste de caja.'
            );
            abort_if(
                $venta->electronicDocument()->whereIn('status', ['accepted', 'observed'])->exists()
                    || $venta->manualTaxDocument()->exists(),
                422,
                'Este comprobante ya tiene validez tributaria y debe corregirse mediante una nota de crédito.'
            );

            $detalles = DetalleVenta::where('venta_id', $venta->id)->lockForUpdate()->get();
            foreach ($detalles as $detalle) {
                $asignaciones = DB::table('detalle_lote_ventas')
                    ->where('detalle_venta_id', $detalle->id)
                    ->get();
                foreach ($asignaciones as $asignacion) {
                    $lote = Lote::whereKey($asignacion->lote_id)->lockForUpdate()->firstOrFail();
                    $lote->increment('stock_actual', (int) $asignacion->cantidad);
                }
                $detalle->update(['activo' => 0]);
            }

            Movimiento::where('referencia_tipo', 'venta')
                ->where('referencia_id', $venta->id)
                ->update(['estado' => 'anulado']);

            $venta->update([
                'estado' => 'anulada',
                'activo' => 0,
                'saldo' => 0,
                'anulada_por' => auth()->id(),
                'anulada_at' => now(),
                'motivo_anulacion' => trim($data['motivo']),
            ]);
        });

        return back()->with('success', 'Venta '.$venta->serie.'-'.str_pad((string) $venta->correlativo, 6, '0', STR_PAD_LEFT).' anulada. El stock y el cuadre fueron corregidos.');
    }

    public function cambiarMetodoPago(Request $request, Venta $venta)
    {
        $data = $request->validate([
            'metodo_pago' => ['required', 'in:efectivo,yape,plin,transferencia,tarjeta,otro,mixto'],
            'motivo' => ['required', 'string', 'min:10', 'max:500'],
            'pagos' => ['nullable', 'required_if:metodo_pago,mixto', 'array', 'min:2'],
            'pagos.*.metodo_pago' => ['required_with:pagos', 'distinct', 'in:efectivo,yape,plin,transferencia,tarjeta,otro'],
            'pagos.*.monto' => ['required_with:pagos', 'numeric', 'min:0.01'],
        ]);

        $resultado = DB::transaction(function () use ($venta, $data) {
            $venta = Venta::whereKey($venta->id)->lockForUpdate()->firstOrFail();

            abort_if(! $venta->activo || $venta->estado === 'anulada', 422, 'No se puede modificar una venta anulada.');
            abort_if($venta->estado !== 'pagado' || (float) $venta->saldo > 0, 422, 'Solo se puede corregir una venta totalmente pagada.');

            $esComprobanteTributario = in_array($venta->tipo_comprobante, ['boleta', 'factura'], true);
            $tieneValidezTributaria = $venta->electronicDocument()
                    ->whereIn('status', ['accepted', 'observed'])
                    ->exists()
                || $venta->manualTaxDocument()->exists();

            abort_if(
                $esComprobanteTributario && $tieneValidezTributaria,
                422,
                'Esta boleta o factura ya tiene validez tributaria. La corrección debe realizarse mediante el procedimiento tributario correspondiente.'
            );

            $pagos = PagoVenta::where('venta_id', $venta->id)->lockForUpdate()->get();
            abort_if($pagos->isEmpty(), 422, 'La venta no tiene un pago registrado que pueda corregirse.');

            $metodoAnterior = strtolower((string) ($venta->metodo_pago ?: ($pagos->count() > 1 ? 'mixto' : $pagos->first()->metodo_pago)));
            $metodoSolicitado = strtolower($data['metodo_pago']);

            if ($metodoSolicitado === 'mixto') {
                $pagosNuevos = collect($data['pagos'] ?? [])->map(fn (array $pago) => [
                    'metodo_pago' => strtolower($pago['metodo_pago']),
                    'monto' => round((float) $pago['monto'], 2),
                ])->values();
                abort_if($pagosNuevos->count() < 2, 422, 'El pago mixto requiere por lo menos dos métodos.');
                abort_if(abs((float) $pagosNuevos->sum('monto') - (float) $venta->total) > 0.009, 422, 'La distribución del pago mixto debe sumar exactamente el total de la venta.');
                $metodoNuevo = 'mixto';
            } else {
                abort_if($metodoAnterior === $metodoSolicitado, 422, 'Selecciona un método distinto al actual.');
                $pagosNuevos = collect([[
                    'metodo_pago' => $metodoSolicitado,
                    'monto' => round((float) $venta->total, 2),
                ]]);
                $metodoNuevo = $metodoSolicitado;
            }

            $movimientos = Movimiento::where('referencia_tipo', 'venta')
                ->where('referencia_id', $venta->id)
                ->where('estado', 'pagado')
                ->lockForUpdate()
                ->get();
            abort_if($movimientos->count() !== 1, 422, 'Esta venta posee varios cobros. Corrige cada cobro mediante un flujo especializado.');

            $movimiento = $movimientos->first();
            abort_if($movimiento->caja?->estado === 'cerrada', 422, 'La caja de esta venta ya está cerrada. Reabre la caja antes de corregir el método de pago.');

            $fechaPagoOriginal = $pagos->min('fecha_pago') ?: now();
            PagoVenta::where('venta_id', $venta->id)->delete();
            foreach ($pagosNuevos as $pagoNuevo) {
                $esEfectivo = $pagoNuevo['metodo_pago'] === 'efectivo';
                PagoVenta::create([
                    'venta_id' => $venta->id,
                    'usuario_id' => auth()->id(),
                    'monto' => $pagoNuevo['monto'],
                    'metodo_pago' => $pagoNuevo['metodo_pago'],
                    'efectivo_recibido' => $esEfectivo ? $pagoNuevo['monto'] : null,
                    'vuelto' => $esEfectivo ? 0 : null,
                    'fecha_pago' => $fechaPagoOriginal,
                ]);
            }

            $pagoEfectivo = $pagosNuevos->firstWhere('metodo_pago', 'efectivo');
            $efectivoRecibido = $pagoEfectivo ? (float) $pagoEfectivo['monto'] : null;
            $vuelto = $pagoEfectivo ? 0 : null;

            $venta->update([
                'metodo_pago' => $metodoNuevo,
                'efectivo_recibido' => $efectivoRecibido,
                'vuelto' => $vuelto,
            ]);

            $movimiento->update(['metodo_pago' => $metodoNuevo]);

            DB::table('venta_metodo_pago_cambios')->insert([
                'venta_id' => $venta->id,
                'movimiento_id' => $movimiento->id,
                'cambiado_por' => auth()->id(),
                'metodo_anterior' => $metodoAnterior,
                'metodo_nuevo' => $metodoNuevo,
                'motivo' => trim($data['motivo']),
                'created_at' => now(),
            ]);

            return [
                'anterior' => $metodoAnterior,
                'nuevo' => $metodoNuevo,
                'comprobante' => $venta->serie.'-'.str_pad((string) $venta->correlativo, 6, '0', STR_PAD_LEFT),
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Método de pago corregido correctamente.',
            'data' => $resultado,
        ]);
    }


// VentaController.php
public function detalle(Request $request, $id)
{
    $venta = Venta::with([
        'usuario',
        'cliente',
        'detalleVentas.producto',
        'pagos',
        'manualTaxDocument',
        'taxProfile.capabilities',
    ])->findOrFail($id);

    abort_if(
        ! auth()->user()->esAdmin() && (int) $venta->usuario_id !== (int) auth()->id(),
        403
    );

    $taxProfiles = app(TaxProfileService::class);
    $esBoletaSol = $venta->tipo_comprobante === 'boleta'
        && $venta->emission_system === 'see_sol'
        && $taxProfiles->has($venta->taxProfile, 'manual_sunat_link');
    $saldo = max(0, (float) $venta->saldo);
    $montoPagado = max(0, round((float) $venta->total - $saldo, 2));
    $esVentaCredito = in_array($venta->estado, ['pendiente', 'credito'], true);
    $vencimiento = $venta->credit_due_date;
    $gananciaTotal = (float) $venta->detalleVentas->sum('ganancia');
    $movimientoDetalle = null;
    if ($request->integer('movimiento_id') > 0) {
        $movimientoDetalle = Movimiento::query()
            ->whereKey($request->integer('movimiento_id'))
            ->where('referencia_tipo', 'venta')
            ->where('referencia_id', $venta->id)
            ->first();
    }

    $gananciaMovimiento = $movimientoDetalle && (float) $venta->total > 0
        ? round($gananciaTotal * (float) $movimientoDetalle->monto / (float) $venta->total, 2)
        : null;
    $etiquetaGananciaMovimiento = null;
    if ($movimientoDetalle) {
        $etiquetaGananciaMovimiento = match (true) {
            $movimientoDetalle->estado === 'pendiente' => 'Ganancia pendiente de este saldo',
            in_array($movimientoDetalle->subtipo, ['cobro_fiado', 'cobro_credito'], true) => 'Ganancia reconocida en este pago',
            (float) $movimientoDetalle->monto + 0.009 < (float) $venta->total => 'Ganancia reconocida en este adelanto',
            default => 'Ganancia de esta venta',
        };
    }

    return response()->json([
        'id' => $venta->id,

        // === Comprobante (para que salga F001-000001) ===
        'tipo_comprobante' => $venta->tipo_comprobante,               // "factura" | "boleta"
        'tipo'             => ucfirst($venta->tipo_comprobante),      // texto superior (compat)
        'serie'            => $venta->serie,                          // "F001"
        'numero'           => str_pad($venta->correlativo, 6, '0', STR_PAD_LEFT), // "000001"

        // === Estados ===
        'estado'       => $venta->estado,        // pagado | pendiente | credito
        'estado_sunat' => $venta->estado_sunat,  // aceptado | enviado | rechazado | pendiente | etc

        // === Totales FE ===
        'subtotal' => (float) ($venta->op_gravadas + $venta->op_exoneradas + $venta->op_inafectas + $venta->op_nrus),
        'igv'      => (float) $venta->igv,
        'total'    => (float) $venta->total,
        'saldo'    => $saldo,
        'monto_pagado' => $montoPagado,
        'efectivo_recibido' => $venta->efectivo_recibido !== null ? (float) $venta->efectivo_recibido : null,
        'vuelto' => $venta->vuelto !== null ? (float) $venta->vuelto : null,
        'condicion_pago' => match ($venta->estado) {
            'pendiente' => 'Fiado sin adelanto',
            'credito' => 'Crédito con adelanto',
            default => 'Contado',
        },
        'fecha_vencimiento' => $esVentaCredito && $vencimiento
            ? $vencimiento->format('d/m/Y')
            : null,
        'credito_vencido' => $esVentaCredito && $vencimiento
            ? $vencimiento->copy()->endOfDay()->isPast()
            : false,

        // === Fecha ===
        'fecha_formato' => ucfirst(optional($venta->fecha)->locale('es')->translatedFormat('h:i A | d F Y')),

        // === Método pago ===
        'metodo_pago' => $venta->metodo_pago,
        'pagos' => $venta->pagos->map(fn (PagoVenta $pago) => [
            'metodo_pago' => $pago->metodo_pago,
            'monto' => (float) $pago->monto,
            'efectivo_recibido' => $pago->efectivo_recibido !== null ? (float) $pago->efectivo_recibido : null,
            'vuelto' => $pago->vuelto !== null ? (float) $pago->vuelto : null,
        ])->values(),

        // === Cliente (sigues enviándolo como string para tu JS actual) ===
        'cliente' => optional($venta->cliente)->razon_social
            ?? optional($venta->cliente)->nombre
            ?? optional($venta->cliente)->nombres
            ?? '—',

        // (opcional) si quieres mostrar RUC/DNI luego:
        'cliente_doc' => optional($venta->cliente)->ruc
            ?? optional($venta->cliente)->dni
            ?? null,

        'vendedor' => $venta->usuario->nombre ?? '—',

        // === Ganancia ===
        'ganancia' => auth()->user()->esAdmin()
            ? $gananciaTotal
            : null,
        'ganancia_movimiento' => auth()->user()->esAdmin() ? $gananciaMovimiento : null,
        'ganancia_movimiento_etiqueta' => auth()->user()->esAdmin() ? $etiquetaGananciaMovimiento : null,

        // === Archivos FE ===
        'pdf_url' => $this->comprobanteUrl($venta),
        'xml_url' => $venta->xml_url ?? null,
        'cdr_url' => $venta->cdr_url ?? null,

        // === Vinculación manual con la boleta oficial emitida en SEE-SOL ===
        'sunat_sol' => [
            'aplica' => $esBoletaSol,
            'puede_vincular' => $esBoletaSol
                && !$venta->manualTaxDocument
                && auth()->user()->esAdmin(),
            'link_url' => $esBoletaSol && !$venta->manualTaxDocument
                ? route('sunat.sol.link', $venta)
                : null,
            'documento' => $venta->manualTaxDocument ? [
                'serie' => $venta->manualTaxDocument->series,
                'numero' => str_pad((string) $venta->manualTaxDocument->number, 8, '0', STR_PAD_LEFT),
                'fecha' => optional($venta->manualTaxDocument->issued_at)->format('d/m/Y H:i'),
                'total' => (float) $venta->manualTaxDocument->total,
                'estado' => $venta->manualTaxDocument->status,
            ] : null,
        ],

        // === Productos ===
        'productos' => $venta->detalleVentas->map(function ($d) {
            return [
                'nombre' => $d->producto->nombre,
                'descripcion' => $d->producto->descripcion,
                'imagen' => $d->producto->imagen
                    ? asset('uploads/productos/' . $d->producto->imagen)
                    : asset('img/sin-imagen.png'),
                'cantidad_txt' => "{$d->cantidad} {$d->presentacion}",
                'subtotal' => (float) $d->subtotal,
            ];
        })->values(),
    ]);
}
public function pagarCredito(Request $request, Venta $venta)
{
    $request->validate([
        'monto_pagado' => 'required|numeric|min:0.01',
        'metodo_pago'  => ['required', 'string', Rule::in(array_keys(Caja::mediosConciliables()))],
    ]);

    if (! Caja::where('usuario_id', auth()->id())->where('estado', 'abierta')->exists()) {
        return response()->json([
            'success' => false,
            'message' => 'Debes abrir tu caja antes de registrar el cobro.',
        ], 422);
    }

    try {
        $resultado = DB::transaction(function () use ($request, $venta) {
            $ventaBloqueada = Venta::query()->lockForUpdate()->findOrFail($venta->id);

            abort_if($ventaBloqueada->estado !== 'credito' || (float) $ventaBloqueada->saldo <= 0, 422, 'La venta ya no tiene un crédito pendiente.');

            $monto = min(round((float) $request->monto_pagado, 2), round((float) $ventaBloqueada->saldo, 2));
            $nuevoSaldo = max(0, round((float) $ventaBloqueada->saldo - $monto, 2));

            PagoVenta::create([
                'venta_id' => $ventaBloqueada->id,
                'usuario_id' => auth()->id(),
                'monto' => $monto,
                'metodo_pago' => $request->metodo_pago,
            ]);

            $metodosUsados = PagoVenta::where('venta_id', $ventaBloqueada->id)
                ->distinct()->pluck('metodo_pago')->map(fn ($metodo) => strtolower((string) $metodo));

            $ventaBloqueada->update([
                'saldo' => $nuevoSaldo,
                'estado' => $nuevoSaldo <= 0 ? 'pagado' : 'credito',
                'metodo_pago' => $metodosUsados->count() > 1 ? 'mixto' : $metodosUsados->first(),
            ]);

            Movimiento::create([
                'fecha' => now()->toDateString(),
                'hora' => now()->toTimeString(),
                'tipo' => 'ingreso',
                'subtipo' => 'cobro_credito',
                'concepto' => "Cobro crédito venta {$ventaBloqueada->serie}-" . str_pad($ventaBloqueada->correlativo, 6, '0', STR_PAD_LEFT),
                'monto' => $monto,
                'metodo_pago' => $request->metodo_pago,
                'estado' => 'pagado',
                'referencia_id' => $ventaBloqueada->id,
                'referencia_tipo' => 'venta',
            ]);

            $movimientoPendiente = Movimiento::where('referencia_tipo', 'venta')
                ->where('referencia_id', $ventaBloqueada->id)
                ->where('subtipo', 'venta')
                ->whereRaw('LOWER(metodo_pago) = ?', ['credito'])
                ->whereIn('estado', ['pendiente', 'anulado'])
                ->latest('id')
                ->first();

            if ($movimientoPendiente) {
                $movimientoPendiente->update($nuevoSaldo > 0
                    ? ['monto' => $nuevoSaldo, 'estado' => 'pendiente']
                    : ['estado' => 'anulado']
                );
            }

            return ['saldo' => $nuevoSaldo, 'monto' => $monto];
        });

        return response()->json([
            'success' => true,
            'message' => $resultado['saldo'] > 0
                ? 'Abono registrado correctamente. Saldo pendiente: S/ '.number_format($resultado['saldo'], 2)
                : 'Crédito pagado por completo.',
            'saldo' => $resultado['saldo'],
            'monto_aplicado' => $resultado['monto'],
        ]);
    } catch (\Throwable $e) {
        if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
            throw $e;
        }
        return response()->json([
            'success' => false,
            'message' => 'No se pudo registrar el abono. Inténtalo nuevamente.'
        ], 500);
    }
}

public function cerrarPendiente(Request $request, Venta $venta)
{
    $request->validate([
        'monto_pagado' => 'required|numeric|min:0.01',
        'metodo_pago'  => 'required|string',
    ]);

    if (! Caja::where('usuario_id', auth()->id())->where('estado', 'abierta')->exists()) {
        return response()->json([
            'success' => false,
            'message' => 'Debes abrir tu caja antes de cobrar esta venta fiada.',
        ], 422);
    }

    // 🔴 USAR ESTADO REAL
    if ($venta->estado !== 'pendiente') {
        return response()->json([
            'success' => false,
            'message' => 'La venta no está pendiente'
        ], 400);
    }

    $total = (float) $venta->total;
    $monto = (float) $request->monto_pagado;

    if ($monto < $total) {
        return response()->json([
            'success' => false,
            'message' => 'El monto recibido no puede ser menor al total'
        ], 400);
    }

    DB::transaction(function () use ($venta, $request, $total) {

        // 1️⃣ Registrar pago
        PagoVenta::create([
            'venta_id'    => $venta->id,
            'usuario_id'  => auth()->id(),
            'monto'       => $total,
            'metodo_pago' => $request->metodo_pago,
        ]);

        // 2️⃣ Cerrar venta (CAMPO CORRECTO)
        $venta->update([
            'estado'      => 'pagado',
            'saldo'       => 0,
            'metodo_pago' => $request->metodo_pago,
        ]);

        // El pendiente pertenece al momento en que se originó la deuda.
        // Se anula y el pago genera un ingreso nuevo en la caja actualmente abierta.
        Movimiento::where('referencia_tipo', 'venta')
            ->where('referencia_id', $venta->id)
            ->where('estado', 'pendiente')
            ->update([
                'estado' => 'anulado',
            ]);

        Movimiento::create([
            'fecha' => now()->toDateString(),
            'hora' => now()->toTimeString(),
            'tipo' => 'ingreso',
            'subtipo' => 'cobro_fiado',
            'concepto' => "Cobro fiado venta {$venta->serie}-" . str_pad($venta->correlativo, 6, '0', STR_PAD_LEFT),
            'monto' => $total,
            'metodo_pago' => $request->metodo_pago,
            'estado' => 'pagado',
            'referencia_id' => $venta->id,
            'referencia_tipo' => 'venta',
        ]);
    });

    return response()->json([
        'success' => true,
        'vuelto'  => round($monto - $total, 2),
    ]);
}



public function obtenerSerieCorrelativo(Request $request)
{
    $tipo = $request->query('tipo');

    $serie = match ($tipo) {
        'boleta' => 'B001',
        'factura' => 'F001',
        'nota_venta' => 'NV01',
        default => 'ND00',
    };

    $ultimoCorrelativo = DB::table('ventas')
        ->where('tipo_comprobante', $tipo)
        ->where('serie', $serie)
        ->max('correlativo');

    $nuevoCorrelativo = $ultimoCorrelativo ? $ultimoCorrelativo + 1 : 1;
    $correlativoFormateado = str_pad($nuevoCorrelativo, 6, '0', STR_PAD_LEFT);

    return response()->json([
        'serie' => $serie,
        'correlativo' => $correlativoFormateado,
    ]);
}

public function show($id)
{
    $venta = Venta::with(['cliente', 'detalleVentas.producto'])->findOrFail($id);

    // ================= SALDO SEGURO =================
    $saldo = $venta->estado === 'credito'
        ? (float) ($venta->saldo ?? 0)
        : 0;

    return response()->json([
        'id'            => $venta->id,
        'cliente'       => $venta->cliente->nombre ?? '—',
        'tipo'          => $venta->tipo_comprobante,
        'serie'         => $venta->serie,
        'correlativo'   => $venta->correlativo,
        'estado'        => $venta->estado,
        'total'         => (float) $venta->total,
        'saldo'         => $saldo, // 🔥 CLAVE
        'metodo_pago'   => $venta->metodo_pago
                                ? ucfirst($venta->metodo_pago)
                                : null,
        'fecha_formato' => $venta->fecha
                                ? Carbon::parse($venta->fecha)->format('h:i A | d F Y')
                                : '—',
        'ganancia'      => auth()->user()->esAdmin()
                                ? (float) $venta->detalleVentas->sum('ganancia')
                                : null,

        'productos' => $venta->detalleVentas->map(function ($item) {

            $cantidadTxt = match ($item->presentacion) {
                'caja'    => $item->cantidad . ' caja x' . $item->unidades_afectadas,
                'paquete' => $item->cantidad . ' paquete x' . $item->unidades_afectadas,
                default   => $item->cantidad . ' unidad'
            };

            return [
                'nombre'        => $item->producto->nombre,
                'descripcion'   => $item->producto->descripcion ?? '',
                'imagen'        => $item->producto->imagen
                    ? asset('uploads/productos/' . basename($item->producto->imagen))
                    : asset('images/producto-default.png'),
                'cantidad_txt'  => $cantidadTxt,
                'subtotal'      => (float) $item->subtotal,
            ];
        }),
    ]);
}



public function stockFifo($productoId)
{
        $producto = Producto::findOrFail($productoId);
        $lotes = Lote::where('producto_id', $productoId)
        ->where('activo', 1)
        ->where('stock_actual', '>', 0)
        ->orderByRaw('fecha_vencimiento IS NULL') // null al final
        ->orderBy('fecha_vencimiento', 'asc')     // FEFO real
        ->orderBy('fecha_ingreso', 'asc')
        ->orderBy('id', 'asc')
        ->get();

    return response()->json(
        $lotes->map(fn($l) => [
            'id' => $l->id,
            'numero' => $l->numero_lote,
            'numero_lote' => $l->numero_lote,
            'stock' => (int) $l->stock_actual,     // 👈 OJO: stock en UNIDADES
            'precio_unidad' => (float) $producto->precio_venta,
            'precio_paquete' => (float) $producto->precio_paquete,
            'precio_caja' => (float) $producto->precio_caja,
            'fecha_vencimiento' => $l->fecha_vencimiento,
            'fecha_ingreso' => $l->fecha_ingreso,
        ])
    );
}
private function discountAuthorizationPayload(array $productos): array
{
    return collect($productos)
        ->filter(fn ($item) => (float) ($item['descuento_valor'] ?? 0) > 0)
        ->map(fn ($item) => [
            'producto_id' => (int) ($item['producto_id'] ?? 0),
            'cantidad' => (int) ($item['cantidad'] ?? 0),
            'presentacion' => (string) ($item['presentacion'] ?? ''),
            'descuento_tipo' => (string) ($item['descuento_tipo'] ?? ''),
            'descuento_valor' => number_format((float) ($item['descuento_valor'] ?? 0), 4, '.', ''),
            'descuento_motivo' => trim((string) ($item['descuento_motivo'] ?? '')),
        ])
        ->values()
        ->all();
}

private function discountAuthorizationFingerprint(array $productos): string
{
    return hash('sha256', json_encode(
        $this->discountAuthorizationPayload($productos),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    ));
}

public function autorizarDescuentos(Request $request)
{
    $data = $request->validate([
        'usuario' => ['required', 'string', 'max:100'],
        'clave' => ['required', 'string', 'max:255'],
        'productos' => ['required', 'array', 'min:1'],
        'productos.*.producto_id' => ['required', 'integer', 'exists:productos,id'],
        'productos.*.cantidad' => ['required', 'integer', 'min:1'],
        'productos.*.presentacion' => ['required', 'in:unidad,paquete,caja'],
        'productos.*.descuento_tipo' => ['required', 'in:monto,porcentaje'],
        'productos.*.descuento_valor' => ['required', 'numeric', 'gt:0'],
        'productos.*.descuento_motivo' => ['required', 'string', 'max:255'],
    ]);

    $identidad = trim($data['usuario']);
    $admin = User::where(function ($query) use ($identidad) {
        $query->where('usuario', $identidad)
            ->orWhere('email', mb_strtolower($identidad));
    })->with('rol')->first();
    if (! $admin || ! $admin->esAdmin() || ! Hash::check($data['clave'], $admin->clave)) {
        return response()->json([
            'success' => false,
            'message' => 'Las credenciales del administrador no son correctas.',
        ], 401);
    }

    $token = bin2hex(random_bytes(20));
    $autorizaciones = $request->session()->get('discount_authorizations', []);
    $autorizaciones = array_filter(
        is_array($autorizaciones) ? $autorizaciones : [],
        fn ($item) => (int) ($item['expires_at'] ?? 0) >= now()->timestamp
    );
    $autorizaciones[$token] = [
        'seller_id' => auth()->id(),
        'admin_id' => $admin->id,
        'fingerprint' => $this->discountAuthorizationFingerprint($data['productos']),
        'expires_at' => now()->addMinutes(10)->timestamp,
    ];
    $request->session()->put('discount_authorizations', $autorizaciones);

    return response()->json([
        'success' => true,
        'token' => $token,
        'admin' => $admin->nombre ?: $admin->usuario,
        'expires_in' => 600,
    ]);
}

public function autorizar(Request $request)
{
    $usuario = $request->input('usuario');
    $clave = $request->input('clave');

    $user = User::where('usuario', $usuario)
                ->with('rol') // Cargar relación
                ->first();

    if ($user) {
        \Log::info('Usuario encontrado: ' . $user->nombre);
        \Log::info('Rol del usuario: ' . ($user->rol->nombre ?? 'No definido'));
        \Log::info('Clave hash en BD: ' . $user->clave);

        // ⚠️ Verificar si el rol no es ADMINISTRADOR (por rol_id)
        if ($user->rol_id != 1) {
            \Log::warning('⛔ Usuario no autorizado. No es administrador.');
            return response()->json([
                'success' => false,
                'message' => 'USUARIO NO AUTORIZADO (NO TIENES PERMISO DE ADMINISTRADOR PARA EDITAR ESTA VENTA)'
            ], 401);
        }

        // Verificar contraseña
        if (Hash::check($clave, $user->clave)) {
            \Log::info('✅ Clave correcta');
            return response()->json(['success' => true]);
        } else {
            \Log::warning('❌ Clave incorrecta');
        }
    } else {
        \Log::warning('❌ Usuario no encontrado');
    }

    return response()->json(['success' => false], 401);
}

public function descargarComprobante($filename)
{
    $path = public_path("comprobantes/{$filename}");

    if (!file_exists($path)) {
        abort(404, 'Archivo no encontrado');
    }

    return response()->download($path, $filename, [
        'Content-Type' => 'application/pdf'
    ]);
}

private function comprobanteUrl(Venta $venta): ?string
{
    $storedPath = (string) ($venta->getRawOriginal('pdf_url') ?? '');
    $filename = basename((string) parse_url($storedPath, PHP_URL_PATH));

    if ($filename === '' || ! str_ends_with(strtolower($filename), '.pdf')) {
        if (blank($venta->serie) || blank($venta->correlativo)) {
            return null;
        }

        $filename = $venta->serie.'-'.str_pad((string) $venta->correlativo, 6, '0', STR_PAD_LEFT).'.pdf';
    }

    if (! is_file(public_path('comprobantes'.DIRECTORY_SEPARATOR.$filename))) {
        return null;
    }

    return '/comprobantes/'.rawurlencode($filename);
}


public function imprimirFactura($id)
{
    $venta = Venta::with('cliente', 'detalleVentas.producto')->findOrFail($id);
    $config = Configuracion::first();

    // Texto para el QR (puede incluir RUC, serie, correlativo, total, etc.)
    $textoQR = "{$config->ruc}|{$venta->serie}-{$venta->correlativo}|{$venta->total}|{$venta->fecha->format('d/m/Y')}";

    // Generamos QR como imagen en Base64
    $qr = base64_encode(QrCode::format('png')->size(120)->generate($textoQR));

    return view('factura', compact('venta', 'config', 'qr'));
}

}
