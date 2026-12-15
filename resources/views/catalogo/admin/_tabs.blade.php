<nav class="catalogo-admin-tabs" aria-label="Secciones del catálogo">
    <a href="{{ route('catalogo.admin.index') }}" class="{{ request()->routeIs('catalogo.admin.index') ? 'active' : '' }}">
        <i data-lucide="eye" width="16" height="16" stroke-width="1.85" class="dz-icon"></i><span>Vista catálogo</span>
    </a>
    @if(auth()->user()->rol->nombre === 'Administrador' || auth()->user()->tienePermiso('catalogo.config'))
        <a href="{{ route('catalogo.admin.config') }}" class="{{ request()->routeIs('catalogo.admin.config') ? 'active' : '' }}">
            <i data-lucide="settings" width="16" height="16" stroke-width="1.85" class="dz-icon"></i><span>Configurar catálogo</span>
        </a>
        <a href="{{ route('catalogo.admin.carrusel') }}" class="{{ request()->routeIs('catalogo.admin.carrusel') ? 'active' : '' }}">
            <i data-lucide="image" width="16" height="16" stroke-width="1.85" class="dz-icon"></i><span>Carrusel</span>
        </a>
    @endif
</nav>
