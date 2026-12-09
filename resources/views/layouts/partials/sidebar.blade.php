@php
    // Menu segun rol. Cada opcion indica que roles la ven.
    $menu = [
        [
            'nombre' => 'Inicio',
            'icono' => 'bi bi-grid-fill',
            'ruta' => route('panel'),
            'activo' => request()->routeIs('panel'),
            'roles' => ['admin', 'vendedor', 'bodega'],
        ],
        [
            'titulo' => 'Ventas',
            'roles' => ['admin', 'vendedor'],
        ],
        [
            'nombre' => 'Punto de venta',
            'icono' => 'bi bi-cart-plus',
            'ruta' => route('ventas.create'),
            'activo' => request()->routeIs('ventas.create'),
            'roles' => ['admin', 'vendedor'],
        ],
        [
            'nombre' => 'Ventas realizadas',
            'icono' => 'bi bi-receipt',
            'ruta' => route('ventas.index'),
            'activo' => request()->routeIs('ventas.*') && !request()->routeIs('ventas.create'),
            'roles' => ['admin', 'vendedor'],
        ],
        [
            'nombre' => 'Cierre de caja',
            'icono' => 'bi bi-cash-stack',
            'ruta' => route('cierres.index'),
            'activo' => request()->routeIs('cierres.*'),
            'roles' => ['admin', 'vendedor'],
        ],
        [
            'titulo' => 'Catálogo',
            'roles' => ['admin', 'vendedor', 'bodega'],
        ],
        [
            'nombre' => 'Buscar medicamento',
            'icono' => 'bi bi-search',
            'ruta' => route('productos.buscar'),
            'activo' => request()->routeIs('productos.buscar'),
            'roles' => ['admin', 'vendedor', 'bodega'],
        ],
        [
            'nombre' => 'Medicamentos',
            'icono' => 'bi bi-capsule',
            'ruta' => route('productos.index'),
            'activo' => request()->routeIs('productos.*') && !request()->routeIs('productos.buscar'),
            'roles' => ['admin', 'bodega'],
        ],
        [
            'titulo' => 'Inventario',
            'roles' => ['admin', 'bodega'],
        ],
        [
            'nombre' => 'Inventario por lotes',
            'icono' => 'bi bi-box-seam',
            'ruta' => route('lotes.index'),
            'activo' => request()->routeIs('lotes.*'),
            'roles' => ['admin', 'bodega'],
        ],
        [
            'nombre' => 'Órdenes de compra',
            'icono' => 'bi bi-cart-check',
            'ruta' => route('compras.index'),
            'activo' => request()->routeIs('compras.*'),
            'roles' => ['admin', 'bodega'],
        ],
        [
            'nombre' => 'Kardex',
            'icono' => 'bi bi-list-columns-reverse',
            'ruta' => route('kardex.index'),
            'activo' => request()->routeIs('kardex.*'),
            'roles' => ['admin', 'bodega'],
        ],
        [
            'nombre' => 'Ajustes y mermas',
            'icono' => 'bi bi-sliders',
            'ruta' => route('ajustes.create'),
            'activo' => request()->routeIs('ajustes.*'),
            'roles' => ['admin'],
        ],
        [
            'nombre' => 'Reportes',
            'icono' => 'bi bi-file-earmark-bar-graph',
            'ruta' => route('reportes.index'),
            'activo' => request()->routeIs('reportes.*'),
            'roles' => ['admin', 'bodega'],
        ],
        [
            'titulo' => 'Mantenedores',
            'roles' => ['admin', 'vendedor', 'bodega'],
        ],
        [
            'nombre' => 'Familias terapéuticas',
            'icono' => 'bi bi-tags-fill',
            'ruta' => route('categorias.index'),
            'activo' => request()->routeIs('categorias.*'),
            'roles' => ['admin', 'bodega'],
        ],
        [
            'nombre' => 'Laboratorios',
            'icono' => 'bi bi-building',
            'ruta' => route('laboratorios.index'),
            'activo' => request()->routeIs('laboratorios.*'),
            'roles' => ['admin', 'bodega'],
        ],
        [
            'nombre' => 'Proveedores',
            'icono' => 'bi bi-truck',
            'ruta' => route('proveedores.index'),
            'activo' => request()->routeIs('proveedores.*'),
            'roles' => ['admin', 'bodega'],
        ],
        [
            'nombre' => 'Clientes',
            'icono' => 'bi bi-person-vcard',
            'ruta' => route('clientes.index'),
            'activo' => request()->routeIs('clientes.*'),
            'roles' => ['admin', 'vendedor'],
        ],
        [
            'titulo' => 'Administración',
            'roles' => ['admin'],
        ],
        [
            'nombre' => 'Usuarios',
            'icono' => 'bi bi-people-fill',
            'ruta' => route('usuarios.index'),
            'activo' => request()->routeIs('usuarios.*'),
            'roles' => ['admin'],
        ],
        [
            'nombre' => 'Bitácora',
            'icono' => 'bi bi-journal-text',
            'ruta' => route('bitacora.index'),
            'activo' => request()->routeIs('bitacora.*'),
            'roles' => ['admin'],
        ],
        [
            'nombre' => 'Respaldos',
            'icono' => 'bi bi-database-down',
            'ruta' => route('respaldos.index'),
            'activo' => request()->routeIs('respaldos.*'),
            'roles' => ['admin'],
        ],
    ];
@endphp

<div id="sidebar">
    <div class="sidebar-wrapper active">
        <div class="sidebar-header position-relative">
            <div class="logo">
                <a href="{{ route('panel') }}">
                    <img src="{{ asset('img/logo.png') }}" alt="{{ config('farmacia.nombre') }}">
                </a>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3">
                <div class="theme-toggle d-flex gap-2 align-items-center">
                    <i class="bi bi-sun"></i>
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input me-0" type="checkbox" id="toggle-dark" title="Modo oscuro">
                        <label class="form-check-label"></label>
                    </div>
                    <i class="bi bi-moon"></i>
                </div>
                <div class="sidebar-toggler x">
                    <a href="#" class="sidebar-hide d-xl-none d-block"><i class="bi bi-x bi-middle"></i></a>
                </div>
            </div>
        </div>

        <div class="sidebar-menu">
            <ul class="menu">
                @foreach ($menu as $opcion)
                    @if (in_array(auth()->user()->rol, $opcion['roles']))
                        @isset($opcion['titulo'])
                            <li class="sidebar-title">{{ $opcion['titulo'] }}</li>
                        @else
                            <li class="sidebar-item {{ $opcion['activo'] ? 'active' : '' }}">
                                <a href="{{ $opcion['ruta'] }}" class="sidebar-link">
                                    <i class="{{ $opcion['icono'] }}"></i>
                                    <span>{{ $opcion['nombre'] }}</span>
                                </a>
                            </li>
                        @endisset
                    @endif
                @endforeach

                <li class="sidebar-item">
                    <a href="#" class="sidebar-link"
                        onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                        <i class="bi bi-box-arrow-right"></i>
                        <span>Cerrar sesión</span>
                    </a>
                </li>
            </ul>
        </div>
    </div>
</div>
