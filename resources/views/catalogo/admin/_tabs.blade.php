<nav class="catalogo-admin-tabs" aria-label="Secciones del catálogo">
    <a href="{{ route('catalogo.admin.index') }}" class="{{ request()->routeIs('catalogo.admin.index') ? 'active' : '' }}">
        <i class="fas fa-eye"></i><span>Vista catálogo</span>
    </a>
    @if(auth()->user()->rol->nombre === 'Administrador' || auth()->user()->tienePermiso('catalogo.config'))
        <a href="{{ route('catalogo.admin.config') }}" class="{{ request()->routeIs('catalogo.admin.config') ? 'active' : '' }}">
            <i class="fas fa-cog"></i><span>Configurar catálogo</span>
        </a>
        <a href="{{ route('catalogo.admin.carrusel') }}" class="{{ request()->routeIs('catalogo.admin.carrusel') ? 'active' : '' }}">
            <i class="fas fa-images"></i><span>Carrusel</span>
        </a>
    @endif
</nav>
