<?php

use App\Http\Controllers\AjusteController;
use App\Http\Controllers\BitacoraController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\CierreCajaController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\CompraController;
use App\Http\Controllers\KardexController;
use App\Http\Controllers\LaboratorioController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\LoteController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\RespaldoController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\VentaController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('panel');
});

// Inicio de sesion (sin registro publico)
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'index'])->name('login');
    Route::post('login', [LoginController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');
});

Route::post('logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// Todos los roles
Route::middleware(['auth', 'rol'])->group(function () {
    Route::get('panel', [PanelController::class, 'index'])->name('panel');

    // Buscador de medicamentos y bioequivalentes (RF-007)
    Route::get('productos/buscar', [ProductoController::class, 'buscar'])->name('productos.buscar');
});

// Solo administrador
Route::middleware(['auth', 'rol:admin'])->group(function () {
    Route::resource('usuarios', UsuarioController::class)
        ->except(['show', 'destroy']);

    Route::patch('usuarios/{usuario}/estado', [UsuarioController::class, 'estado'])
        ->name('usuarios.estado');

    Route::get('bitacora', [BitacoraController::class, 'index'])->name('bitacora.index');

    // Ajustes de inventario y mermas (RF-021)
    Route::get('ajustes/crear', [AjusteController::class, 'create'])->name('ajustes.create');
    Route::post('ajustes', [AjusteController::class, 'store'])->name('ajustes.store');

    // Respaldos de la base de datos (RF-024)
    Route::get('respaldos', [RespaldoController::class, 'index'])->name('respaldos.index');
    Route::post('respaldos', [RespaldoController::class, 'store'])->name('respaldos.store');
    Route::get('respaldos/{archivo}/descargar', [RespaldoController::class, 'descargar'])
        ->where('archivo', 'respaldo_[A-Za-z0-9_\-]+\.sql\.gz')
        ->name('respaldos.descargar');
});

// Administrador y bodeguero: familias, laboratorios, medicamentos y proveedores
Route::middleware(['auth', 'rol:admin,bodega'])->group(function () {
    Route::resource('categorias', CategoriaController::class)
        ->only(['index', 'store', 'update']);

    Route::patch('categorias/{categoria}/estado', [CategoriaController::class, 'estado'])
        ->name('categorias.estado');

    Route::resource('laboratorios', LaboratorioController::class)
        ->only(['index', 'store', 'update']);

    Route::patch('laboratorios/{laboratorio}/estado', [LaboratorioController::class, 'estado'])
        ->name('laboratorios.estado');

    Route::resource('productos', ProductoController::class)
        ->except(['show', 'destroy']);

    Route::patch('productos/{producto}/estado', [ProductoController::class, 'estado'])
        ->name('productos.estado');

    Route::resource('proveedores', ProveedorController::class)
        ->parameters(['proveedores' => 'proveedor'])
        ->except(['show', 'destroy']);

    Route::patch('proveedores/{proveedor}/estado', [ProveedorController::class, 'estado'])
        ->name('proveedores.estado');

    // Ordenes de compra y recepcion de mercaderia (RF-009)
    Route::resource('compras', CompraController::class)
        ->except(['destroy']);

    Route::patch('compras/{compra}/anular', [CompraController::class, 'anular'])
        ->name('compras.anular');

    Route::get('compras/{compra}/pdf', [CompraController::class, 'pdf'])
        ->name('compras.pdf');

    Route::get('compras/{compra}/recepcionar', [CompraController::class, 'recepcion'])
        ->name('compras.recepcion');

    Route::post('compras/{compra}/recepcionar', [CompraController::class, 'recepcionar'])
        ->name('compras.recepcionar');

    // Inventario por lotes, semaforo y cuarentena (RF-010, RF-011)
    Route::get('lotes', [LoteController::class, 'index'])->name('lotes.index');

    Route::patch('lotes/{lote}/cuarentena', [LoteController::class, 'cuarentena'])
        ->name('lotes.cuarentena');

    // Kardex de movimientos, solo lectura (RF-020)
    Route::get('kardex', [KardexController::class, 'index'])->name('kardex.index');

    // Reportes de gestion (RF-023). Los de ventas son solo del administrador (se revisa en el controlador)
    $reportes = array_keys(ReporteController::REPORTES);

    Route::get('reportes', [ReporteController::class, 'index'])->name('reportes.index');
    Route::get('reportes/{reporte}', [ReporteController::class, 'show'])->whereIn('reporte', $reportes)->name('reportes.show');
    Route::get('reportes/{reporte}/pdf', [ReporteController::class, 'pdf'])->whereIn('reporte', $reportes)->name('reportes.pdf');
    Route::get('reportes/{reporte}/excel', [ReporteController::class, 'excel'])->whereIn('reporte', $reportes)->name('reportes.excel');
});

// Administrador y vendedor: clientes
Route::middleware(['auth', 'rol:admin,vendedor'])->group(function () {
    Route::resource('clientes', ClienteController::class)
        ->except(['show', 'destroy']);

    Route::patch('clientes/{cliente}/estado', [ClienteController::class, 'estado'])
        ->name('clientes.estado');

    // Punto de venta (RF-013 a RF-017)
    Route::get('ventas/crear', [VentaController::class, 'create'])->name('ventas.create');
    Route::post('ventas', [VentaController::class, 'store'])->name('ventas.store');
    Route::get('ventas/producto', [VentaController::class, 'producto'])->name('ventas.producto');
    Route::get('ventas/productos', [VentaController::class, 'productos'])->name('ventas.productos');
    Route::get('ventas/clientes', [VentaController::class, 'clientes'])->name('ventas.clientes');

    // Consulta de ventas y comprobante (RF-018, RF-019). El vendedor ve solo las suyas
    Route::get('ventas', [VentaController::class, 'index'])->name('ventas.index');
    Route::get('ventas/{venta}', [VentaController::class, 'show'])->whereNumber('venta')->name('ventas.show');
    Route::get('ventas/{venta}/comprobante', [VentaController::class, 'comprobante'])
        ->whereNumber('venta')
        ->name('ventas.comprobante');

    // Arqueo y cierre de caja (RF-022). Cada usuario cierra sus ventas; el vendedor ve solo sus cierres
    Route::get('cierres', [CierreCajaController::class, 'index'])->name('cierres.index');
    Route::get('cierres/crear', [CierreCajaController::class, 'create'])->name('cierres.create');
    Route::post('cierres', [CierreCajaController::class, 'store'])->name('cierres.store');
    Route::get('cierres/{cierre}', [CierreCajaController::class, 'show'])->whereNumber('cierre')->name('cierres.show');
    Route::get('cierres/{cierre}/pdf', [CierreCajaController::class, 'pdf'])
        ->whereNumber('cierre')
        ->name('cierres.pdf');
});

// Solo administrador: anulacion de ventas (RF-019)
Route::middleware(['auth', 'rol:admin'])->group(function () {
    Route::patch('ventas/{venta}/anular', [VentaController::class, 'anular'])
        ->whereNumber('venta')
        ->name('ventas.anular');
});
