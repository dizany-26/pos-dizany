@php
$is50 = $ticketWidth <= 50;
$isNarrow = $ticketWidth <= 58;
$bodyPadding = $is50 ? '1.8' : ($isNarrow ? '2.2' : '3');
$bodyFontSize = $is50 ? '6.2' : ($isNarrow ? '6.8' : '8.1');
$logoMaxW = $is50 ? '28' : ($isNarrow ? '34' : '44');
$logoMaxH = $is50 ? '26' : ($isNarrow ? '32' : '42');
$companyFontSize = $is50 ? '8.5' : ($isNarrow ? '9.5' : '12');
$sloganFontSize = $is50 ? '4.6' : ($isNarrow ? '4.8' : '6.1');
$docTitleFontSize = $is50 ? '7.4' : ($isNarrow ? '8.4' : '10.2');
$docNumberFontSize = $is50 ? '8.2' : ($isNarrow ? '9' : '11');
$totalFontSize = $is50 ? '8.1' : ($isNarrow ? '9.2' : '11.2');
$wordsFontSize = $is50 ? '5.4' : ($isNarrow ? '5.9' : '7');
$qrSize = $is50 ? '48' : ($isNarrow ? '56' : '70');
$legalFontSize = $is50 ? '5.2' : ($isNarrow ? '5.7' : '6.8');
@endphp
<!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><title>{{ $documentTitle }}</title><style>
@page{margin:0}*{box-sizing:border-box}body{margin:0;padding:{{ $bodyPadding }}mm;font-family:DejaVu Sans,sans-serif;font-size:{{ $bodyFontSize }}px;line-height:{{ $is50 ? '1.28' : '1.35' }};color:#111;word-wrap:break-word;overflow-wrap:break-word}table{width:100%;border-collapse:collapse;table-layout:fixed}.header td{vertical-align:middle}.brand{width:43%;padding-right:5px;text-align:center}.issuer{width:57%;padding-left:6px;border-left:1px solid #174b8d;line-height:1.45}.logo img{max-width:{{ $logoMaxW }}px;max-height:{{ $logoMaxH }}px}.company{color:#092a59;font-size:{{ $companyFontSize }}px;font-weight:bold;line-height:1.2}.slogan{color:#6b7280;font-size:{{ $sloganFontSize }}px}.rule{margin:{{ $is50 ? '4' : '5' }}px 0;border-top:1px dashed #111}.document{text-align:center}.doc-title{font-size:{{ $docTitleFontSize }}px;font-weight:bold}.doc-number{margin-top:2px;font-size:{{ $docNumberFontSize }}px;font-weight:bold}.info td{padding:1px 0;vertical-align:top}.info-label{width:{{ $is50 ? '32%' : '24%' }};font-weight:bold}.product{padding:{{ $is50 ? '3.5' : '4' }}px 1px;border-bottom:1px dashed #555}.product-name{font-weight:bold}.product-line{margin-top:2px}.product-amount{float:right}.product-meta{width:100%;margin-top:2px}.product-meta td{padding:0;vertical-align:bottom}.product-meta-total{width:38%;text-align:right;white-space:nowrap;font-weight:bold}.right{text-align:right}.totals td{padding:2px 0}.totals td:first-child{width:{{ $is50 ? '63%' : '68%' }}}.totals .right{width:{{ $is50 ? '37%' : '32%' }};white-space:nowrap}.total-row td{padding:{{ $is50 ? '4' : '5' }}px 0;border-top:1px solid #111;border-bottom:1px solid #111;font-size:{{ $totalFontSize }}px;font-weight:bold}.words{padding-top:4px;text-align:center;font-size:{{ $wordsFontSize }}px;font-weight:bold}.payment{padding:4px 0;text-align:center}.additional{padding:4px 0}.footer{page-break-inside:avoid;text-align:center}.qr img{width:{{ $qrSize }}px;height:{{ $qrSize }}px}.legal{margin-top:2px;font-size:{{ $legalFontSize }}px}.thanks{margin-top:4px;font-style:italic}@if($is50).header,.header tbody,.header tr,.header td{display:block;width:100%}.brand{width:100%;padding:0 0 3px 0}.issuer{width:100%;padding:3px 0 0 0;border-left:0;border-top:1px solid #174b8d;text-align:center;line-height:1.32}@endif
</style></head><body>
@php
$currency=$config->moneda?:'S/';$client=$venta->cliente;$clientDocument=$client?->ruc?:($client?->dni?:'Sin documento');$amountWords=app(\App\Services\Sunat\AmountInWords::class)->soles((float)$venta->total);$discount=(float)$venta->detalleVentas->sum('descuento_monto');$lineSubtotal=round((float)$venta->total+$discount,2);$isPending=$venta->estado==='pendiente';$isCredit=$venta->estado==='credito';$isDeferred=$isPending||$isCredit;$methodText=$venta->metodo_pago==='mixto'?'Pago mixto':ucfirst($venta->metodo_pago?:'-');$paymentLabel=$isPending?'Pendiente de pago':($isCredit?'Venta a crédito':"Pagado · {$methodText}");
@endphp
<table class="header"><tr><td class="brand">@if($logoBase64)<div class="logo"><img src="{{ $logoBase64 }}" alt="Logo"></div>@endif<div class="company">{{ $config->nombre_empresa?:'DIZANY' }}</div>@if($config->lema)<div class="slogan">{{ $config->lema }}</div>@endif</td><td class="issuer"><strong>RUC: {{ $config->ruc?:'-' }}</strong><br>{{ $config->direccion?:'Dirección no registrada' }}@if($config->telefono)<br>Tel: {{ $config->telefono }}@endif @if($config->correo)<br>{{ $config->correo }}@endif</td></tr></table>
<div class="rule"></div><div class="document"><div class="doc-title">{{ $documentTitle }}</div><div class="doc-number">{{ $venta->serie }}-{{ str_pad($venta->correlativo,8,'0',STR_PAD_LEFT) }}</div></div><div class="rule"></div>
<table class="info"><tr><td class="info-label">Fecha:</td><td>{{ $venta->fecha->format('d/m/Y H:i') }}</td></tr><tr><td class="info-label">Cajero:</td><td>{{ $venta->usuario?->nombre?:'Personal de venta' }}</td></tr><tr><td class="info-label">Cliente:</td><td>{{ $client?->nombre?:'Público General' }}</td></tr><tr><td class="info-label">DNI/RUC:</td><td>{{ $client?$clientDocument:'Sin documento' }}</td></tr></table><div class="rule"></div>
@foreach($venta->detalleVentas as $detalle)<div class="product"><div class="product-name">{{ rtrim(rtrim(number_format($detalle->cantidad,2),'0'),'.') }} x {{ $detalle->producto?->nombre?:'Producto' }}</div>@if($is50)<table class="product-meta"><tr><td>U.M. {{ strtoupper($detalle->presentacion?:'NIU') }} · P.U. {{ $currency }}{{ number_format(($detalle->precio_original_presentacion ?? $detalle->precio_presentacion)*(1+((float)$venta->igv_rate/100)),2) }}</td><td class="product-meta-total">{{ $currency }}{{ number_format($detalle->subtotal*(1+((float)$venta->igv_rate/100)),2) }}</td></tr></table>@else<div class="product-line">U.M. {{ strtoupper($detalle->presentacion?:'NIU') }} &nbsp; P.Unit {{ $currency }}{{ number_format(($detalle->precio_original_presentacion ?? $detalle->precio_presentacion)*(1+((float)$venta->igv_rate/100)),2) }} <span class="product-amount">{{ $currency }}{{ number_format($detalle->subtotal*(1+((float)$venta->igv_rate/100)),2) }}</span></div>@endif @if(($detalle->descuento_monto??0)>0)<div>Descuento: - {{ $currency }}{{ number_format($detalle->descuento_monto,2) }}</div>@endif</div>@endforeach
<table class="totals"><tr><td>Subtotal:</td><td class="right">{{ $currency }}{{ number_format($lineSubtotal,2) }}</td></tr><tr><td>Descuento total:</td><td class="right">{{ $currency }}{{ number_format($discount,2) }}</td></tr><tr><td>Operaciones gravadas:</td><td class="right">{{ $currency }}{{ number_format($venta->op_gravadas,2) }}</td></tr><tr><td>Operaciones exoneradas:</td><td class="right">{{ $currency }}{{ number_format($venta->op_exoneradas,2) }}</td></tr><tr><td>{{ $venta->tax_treatment==='nrus_no_desglosado'?'Valor de venta:':'Operaciones inafectas:' }}</td><td class="right">{{ $currency }}{{ number_format($venta->tax_treatment==='nrus_no_desglosado'?$venta->op_nrus:$venta->op_inafectas,2) }}</td></tr><tr><td>IGV ({{ number_format($venta->igv_rate,0) }}%):</td><td class="right">{{ $currency }}{{ number_format($venta->igv,2) }}</td></tr><tr class="total-row"><td>IMPORTE TOTAL:</td><td class="right">{{ $currency }}{{ number_format($venta->total,2) }}</td></tr></table>
<div class="words">SON {{ $amountWords }}</div>
<div class="payment">
Pago: {{ $paymentLabel }}
@if($isDeferred)
    <br>Vencimiento: {{ $venta->credit_due_date?->format('d/m/Y') ?? 'No registrado' }}
@endif
@if(($isCredit && $venta->pagos->isNotEmpty()) || (!$isDeferred && $venta->pagos->count() > 1))
    @foreach($venta->pagos as $pago)
        <br>{{ $isCredit ? 'Adelanto ' : '' }}{{ ucfirst($pago->metodo_pago) }}: {{ $currency }}{{ number_format($pago->monto,2) }}
    @endforeach
@endif
@if($isCredit)
    <br>Saldo pendiente: {{ $currency }}{{ number_format($venta->saldo ?? $venta->total,2) }}
@elseif(!$isPending && $venta->efectivo_recibido !== null)
    <br>Recibido: {{ $currency }}{{ number_format($venta->efectivo_recibido,2) }} &nbsp; Vuelto: {{ $currency }}{{ number_format($venta->vuelto??0,2) }}
@endif
</div>
@if($venta->informacion_adicional)<div class="rule"></div><div class="additional"><strong>Información adicional:</strong><br>{{ $venta->informacion_adicional }}</div>@endif
<div class="rule"></div><div class="footer"><div class="qr"><img src="data:image/svg+xml;base64,{{ $qr }}" alt="Código QR"></div><div class="legal">Representación impresa de {{ strtolower($documentTitle) }}.@if(!$isElectronic)<br>Documento interno de control comercial.@endif</div><div class="thanks">¡Gracias por su preferencia!</div><div>{{ $config->nombre_empresa?:'DIZANY' }}</div></div>
</body></html>
