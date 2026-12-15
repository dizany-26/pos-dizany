@php
    $footerConfig = \App\Models\Configuracion::first();
    $footerBrand = $footerConfig?->nombre_empresa ?: 'Sistema Comercial POS';
@endphp
<footer id="footer">
    &copy; {{ date('Y') }} {{ $footerBrand }}. Todos los derechos reservados. · POS v{{ config('app.version') }}
</footer>
