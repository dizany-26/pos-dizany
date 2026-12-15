<aside id="sidebar">
    <div class="sidebar-content">
        @auth
            @if(auth()->user()->rol?->nombre == 'Administrador')

                <div class="sidebar-section-title">INICIO</div>

                <a href="{{ route('admin.dashboard') }}"
                   class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <x-ui.icon name="layout-dashboard" size="17" class="text-primary" />
                    <span class="menu-text">Dashboard</span>
                </a>

                <div class="sidebar-section-title">GESTIÓN</div>

                <a href="{{ route('usuarios.index') }}"
                   class="{{ request()->routeIs('usuarios.index') ? 'active' : '' }}">
                    <x-ui.icon name="users" size="17" class="text-info" />
                    <span class="menu-text">Usuarios</span>
                </a>

                <a href="{{ route('clientes.index') }}"
                   class="{{ request()->routeIs('clientes.index') ? 'active' : '' }}">
                    <x-ui.icon name="user-check" size="17" class="text-success" />
                    <span class="menu-text">Clientes</span>
                </a>

                <a href="{{ route('proveedores.index') }}"
                   class="{{ request()->routeIs('proveedores.*') ? 'active' : '' }}">
                    <x-ui.icon name="factory" size="17" class="text-warning" />
                    <span class="menu-text">Proveedores</span>
                </a>

                <div class="sidebar-section-title">INVENTARIO</div>

                <div class="submenu">
                    <button type="button" class="submenu-toggle {{ request()->is('productos*') ? 'active' : '' }}">
                        <span class="submenu-left">
                            <x-ui.icon name="package" size="17" class="text-primary" />
                            <span class="menu-text">Productos</span>
                        </span>
                        <x-ui.icon name="chevron-down" size="15" class="toggle-icon" />
                    </button>

                    <div class="submenu-items {{ request()->is('productos*') ? 'show' : '' }}">
                        <a href="{{ route('productos.index') }}"
                           class="{{ request()->routeIs('productos.index') ? 'active' : '' }}">
                            <x-ui.icon name="box" size="15" />
                            <span class="menu-text">Ver Productos</span>
                        </a>

                        <a href="{{ route('productos.create') }}"
                           class="{{ request()->routeIs('productos.create') ? 'active' : '' }}">
                            <x-ui.icon name="plus" size="15" />
                            <span class="menu-text">Nuevo producto</span>
                        </a>

                        <a href="{{ route('productos.parametros') }}"
                           class="{{ request()->routeIs('productos.parametros') ? 'active' : '' }}">
                            <x-ui.icon name="tags" size="15" />
                            <span class="menu-text">Categorías y marcas</span>
                        </a>
                    </div>
                </div>

                <div class="submenu">
                    <button type="button" class="submenu-toggle {{ request()->is('inventario*') ? 'active' : '' }}">
                        <span class="submenu-left">
                            <x-ui.icon name="warehouse" size="17" />
                            <span class="menu-text">Inventario</span>
                        </span>
                        <x-ui.icon name="chevron-down" size="15" class="toggle-icon" />
                    </button>

                    <div class="submenu-items {{ request()->is('inventario*') ? 'show' : '' }}">
                        <a href="{{ route('inventario.resumen') }}"
                           class="{{ request()->routeIs('inventario.resumen') ? 'active' : '' }}">
                            <x-ui.icon name="pie-chart" size="15" />
                            <span class="menu-text">Resumen</span>
                        </a>

                        <a href="{{ route('inventario.lote') }}"
                           class="{{ request()->routeIs('inventario.lote') ? 'active' : '' }}">
                            <x-ui.icon name="truck" size="15" />
                            <span class="menu-text">Ingreso de inventario</span>
                        </a>

                        <a href="{{ route('inventario.lotes') }}"
                           class="{{ request()->routeIs('inventario.lotes') ? 'active' : '' }}">
                            <x-ui.icon name="layers" size="15" />
                            <span class="menu-text">Lotes registrados</span>
                        </a>

                        <a href="{{ route('inventario.compras') }}"
                           class="{{ request()->routeIs('inventario.compras*') ? 'active' : '' }}">
                            <x-ui.icon name="history" size="15" />
                            <span class="menu-text">Historial de compras</span>
                        </a>
                    </div>
                </div>

                <div class="sidebar-section-title">OPERACIONES</div>

                <a href="{{ route('ventas.index') }}"
                   class="{{ request()->routeIs('ventas.index') ? 'active' : '' }}">
                    <x-ui.icon name="shopping-cart" size="17" class="text-success" />
                    <span class="menu-text">Ventas</span>
                </a>

                <a href="{{ route('movimientos.index') }}"
                   class="{{ request()->routeIs('movimientos.*') ? 'active' : '' }}">
                    <x-ui.icon name="coins" size="17" class="text-warning" />
                    <span class="menu-text">Movimientos</span>
                </a>

                <a href="{{ route('gastos.index') }}"
                   class="{{ request()->routeIs('gastos.index') ? 'active' : '' }}">
                    <x-ui.icon name="wallet" size="17" class="text-danger" />
                    <span class="menu-text">Gastos</span>
                </a>

                <div class="sidebar-section-title">ANÁLISIS</div>

                <a href="{{ route('reportes.index') }}"
                   class="{{ request()->routeIs('reportes.index') ? 'active' : '' }}">
                    <x-ui.icon name="trending-up" size="17" class="text-info" />
                    <span class="menu-text">Reportes</span>
                </a>

                <div class="sidebar-section-title">SISTEMA</div>

                <div class="submenu">
                    <button type="button" class="submenu-toggle {{ request()->is('configuracion*') ? 'active' : '' }}">
                        <span class="submenu-left">
                            <x-ui.icon name="settings" size="17" class="text-primary" />
                            <span class="menu-text">Configuración</span>
                        </span>
                        <x-ui.icon name="chevron-down" size="15" class="toggle-icon" />
                    </button>

                    <div class="submenu-items {{ request()->is('configuracion*') ? 'show' : '' }}">
                        <a href="{{ route('configuracion.index') }}"
                           class="{{ request()->routeIs('configuracion.index') ? 'active' : '' }}">
                            <x-ui.icon name="sliders-horizontal" size="15" />
                            <span class="menu-text">Configuración general</span>
                        </a>

                        <a href="{{ route('sunat.settings.edit') }}"
                           class="{{ request()->routeIs('sunat.settings.*') ? 'active' : '' }}">
                            <x-ui.icon name="file-text" size="15" />
                            <span class="menu-text">Facturación electrónica</span>
                        </a>

                        <a href="{{ route('backups.index') }}"
                           class="{{ request()->routeIs('backups.*') ? 'active' : '' }}">
                            <x-ui.icon name="database" size="15" />
                            <span class="menu-text">Copias de seguridad</span>
                        </a>
                    </div>
                </div>

                <div class="sidebar-section-title sidebar-section-catalogo">CATÁLOGO WEB</div>
                <a href="{{ route('catalogo.admin.index') }}" class="{{ request()->is('catalogo-admin*') ? 'active' : '' }}">
                    <x-ui.icon name="store" size="17" /><span class="menu-text">Catálogo</span>
                </a>

            @else
                @php($permisosUsuario = auth()->user()->permisos->pluck('permiso'))

                @if($permisosUsuario->contains('dashboard.empleado'))
                    <a href="{{ route('empleado.dashboard') }}"
                       class="{{ request()->routeIs('empleado.dashboard') ? 'active' : '' }}">
                        <x-ui.icon name="home" size="17" />
                        <span class="menu-text">Inicio</span>
                    </a>
                @endif

                @if($permisosUsuario->contains('usuarios'))
                    <a href="{{ route('usuarios.index') }}"
                       class="{{ request()->routeIs('usuarios.index') ? 'active' : '' }}">
                        <x-ui.icon name="users" size="17" />
                        <span class="menu-text">Usuarios</span>
                    </a>
                @endif

                @if($permisosUsuario->contains('clientes'))
                    <a href="{{ route('clientes.index') }}"
                       class="{{ request()->routeIs('clientes.index') ? 'active' : '' }}">
                        <x-ui.icon name="user-check" size="17" />
                        <span class="menu-text">Clientes</span>
                    </a>
                @endif

                @if($permisosUsuario->contains('proveedores'))
                    <a href="{{ route('proveedores.index') }}"
                       class="{{ request()->routeIs('proveedores.*') ? 'active' : '' }}">
                        <x-ui.icon name="factory" size="17" />
                        <span class="menu-text">Proveedores</span>
                    </a>
                @endif

                @if($permisosUsuario->contains('productos') || $permisosUsuario->contains('productos.create') || $permisosUsuario->contains('parametros.productos'))
                    <div class="submenu">
                        <button type="button" class="submenu-toggle {{ request()->is('productos*') ? 'active' : '' }}">
                            <span class="submenu-left">
                                <x-ui.icon name="package" size="17" />
                                <span class="menu-text">Productos</span>
                            </span>
                            <x-ui.icon name="chevron-down" size="15" class="toggle-icon" />
                        </button>

                        <div class="submenu-items {{ request()->is('productos*') ? 'show' : '' }}">
                            @if($permisosUsuario->contains('productos'))
                                <a href="{{ route('productos.index') }}"
                                   class="{{ request()->routeIs('productos.index') ? 'active' : '' }}">
                                    <x-ui.icon name="box" size="15" />
                                    <span class="menu-text">Ver Productos</span>
                                </a>
                            @endif

                            @if($permisosUsuario->contains('productos.create'))
                                <a href="{{ route('productos.create') }}"
                                   class="{{ request()->routeIs('productos.create') ? 'active' : '' }}">
                                    <x-ui.icon name="plus" size="15" />
                                    <span class="menu-text">Nuevo producto</span>
                                </a>
                            @endif

                            @if($permisosUsuario->contains('parametros.productos'))
                                <a href="{{ route('productos.parametros') }}"
                                   class="{{ request()->routeIs('productos.parametros') ? 'active' : '' }}">
                                    <x-ui.icon name="tags" size="15" />
                                    <span class="menu-text">Categorías y marcas</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @endif

                @if($permisosUsuario->contains('inventario.resumen'))
                    <a href="{{ route('inventario.resumen') }}"
                       class="{{ request()->routeIs('inventario.resumen') ? 'active' : '' }}">
                        <x-ui.icon name="pie-chart" size="17" />
                        <span class="menu-text">Resumen inventario</span>
                    </a>
                @endif

                @if($permisosUsuario->contains('inventario.lote'))
                    <a href="{{ route('inventario.lote') }}"
                       class="{{ request()->routeIs('inventario.lote') ? 'active' : '' }}">
                        <x-ui.icon name="truck" size="17" />
                        <span class="menu-text">Ingreso de lotes</span>
                    </a>
                    <a href="{{ route('inventario.lotes') }}"
                       class="{{ request()->routeIs('inventario.lotes') ? 'active' : '' }}">
                        <x-ui.icon name="layers" size="17" />
                        <span class="menu-text">Lotes registrados</span>
                    </a>
                    <a href="{{ route('inventario.compras') }}"
                       class="{{ request()->routeIs('inventario.compras*') ? 'active' : '' }}">
                        <x-ui.icon name="history" size="17" />
                        <span class="menu-text">Historial de compras</span>
                    </a>
                @endif

                @if($permisosUsuario->contains('ventas'))
                    <a href="{{ route('ventas.index') }}"
                       class="{{ request()->routeIs('ventas.index') ? 'active' : '' }}">
                        <x-ui.icon name="shopping-cart" size="17" />
                        <span class="menu-text">Ventas</span>
                    </a>
                @endif

                @if($permisosUsuario->contains('movimientos'))
                    <a href="{{ route('movimientos.index') }}"
                       class="{{ request()->routeIs('movimientos.*') ? 'active' : '' }}">
                        <x-ui.icon name="coins" size="17" />
                        <span class="menu-text">Movimientos</span>
                    </a>
                @endif

                @if($permisosUsuario->contains('gastos'))
                    <a href="{{ route('gastos.index') }}"
                       class="{{ request()->routeIs('gastos.index') ? 'active' : '' }}">
                        <x-ui.icon name="wallet" size="17" />
                        <span class="menu-text">Gastos</span>
                    </a>
                @endif

                @if($permisosUsuario->contains('reportes'))
                    <a href="{{ route('reportes.index') }}"
                       class="{{ request()->routeIs('reportes.*') ? 'active' : '' }}">
                        <x-ui.icon name="trending-up" size="17" />
                        <span class="menu-text">Reportes</span>
                    </a>
                @endif

                @if($permisosUsuario->contains('catalogo.ver') || $permisosUsuario->contains('catalogo.config'))
                    <a href="{{ route('catalogo.admin.index') }}"
                       class="{{ request()->is('catalogo-admin*') ? 'active' : '' }}">
                        <x-ui.icon name="store" size="17" />
                        <span class="menu-text">Catálogo</span>
                    </a>
                @endif

            @endif
        @endauth
    </div>
</aside>
