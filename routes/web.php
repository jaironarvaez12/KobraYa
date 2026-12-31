<?php

use App\Http\Controllers\ArticulosController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CajasController;
use App\Http\Controllers\CajaChicaController;
use App\Http\Controllers\CarteraController;
use App\Http\Controllers\DespachosVentaController;
use App\Http\Controllers\ClientesController;
use App\Http\Controllers\CompPedidosController;
use App\Http\Controllers\ConfiguracionOperativaController;
use App\Http\Controllers\DomoxController;
use App\Http\Controllers\FacturasController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\IdentidadTiendaController;
use App\Http\Controllers\IntegracionesFiscalesController;
use App\Http\Controllers\DocumentosFiscalesController;
use App\Http\Controllers\ConfiguracionTiendaWebController;
use App\Http\Controllers\ConfiguracionEntregaController;
use App\Http\Controllers\ZonasEntregaController;
use App\Http\Controllers\PedidosWebController;
use App\Http\Controllers\TiendaPublicaController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InventarioOperacionesController;
use App\Http\Controllers\MovimientosInventarioController;
use App\Http\Controllers\MonedasController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\OrdenesCompraController;
use App\Http\Controllers\PedidosController;
use App\Http\Controllers\PresupuestosController;
use App\Http\Controllers\ProveedoresController;
use App\Http\Controllers\PuntoVentaController;
use App\Http\Controllers\RecepcionesCompraController;
use App\Http\Controllers\RegistroEmpresaController;
use App\Http\Controllers\SolicitudesCompraController;
use App\Http\Controllers\ReportesController;
use App\Http\Controllers\ReportesCarteraController;
use App\Http\Controllers\TiendaActualController;
use App\Http\Controllers\TiendasController;
use App\Http\Controllers\UsuariosController;
use App\Http\Controllers\VentasEnEsperaController;
use App\Http\Controllers\LicenciaController;
use App\Http\Controllers\Saas\DashboardController as SaasDashboardController;
use App\Http\Controllers\Saas\PlanesController as SaasPlanesController;
use App\Http\Controllers\Saas\TiendasController as SaasTiendasController;
use App\Http\Controllers\Saas\UsuariosController as SaasUsuariosController;
use App\Http\Controllers\Saas\EquipoController as SaasEquipoController;
use App\Http\Controllers\Saas\DominiosController as SaasDominiosController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// Tienda pública: la ruta con slug funciona de inmediato y las rutas cortas
// responden cuando el host corresponde a un dominio verificado de una tienda.
Route::get('tienda/{slug}', [TiendaPublicaController::class, 'inicioPorSlug'])->name('tienda-publica.inicio');
Route::get('tienda/{slug}/catalogo', [TiendaPublicaController::class, 'catalogoPorSlug'])->name('tienda-publica.catalogo');
Route::post('tienda/{slug}/pedido', [TiendaPublicaController::class, 'guardarPorSlug'])->middleware('throttle:20,1')->name('tienda-publica.pedido.store');
Route::get('tienda/{slug}/pedido/{token}', [TiendaPublicaController::class, 'estadoPorSlug'])->name('tienda-publica.pedido.estado');
Route::get('comprobante-pedido/{token}', [TiendaPublicaController::class, 'comprobantePublico'])
    ->middleware(['signed', 'throttle:60,1'])->name('tienda-publica.comprobante');
Route::get('tienda/{slug}/marca/{tipo}', [TiendaPublicaController::class, 'marca'])->name('tienda-publica.marca');
Route::get('catalogo', [TiendaPublicaController::class, 'catalogoPorDominio'])->name('tienda-dominio.catalogo');
Route::post('pedido', [TiendaPublicaController::class, 'guardarPorDominio'])->middleware('throttle:20,1')->name('tienda-dominio.pedido.store');
Route::get('pedido/{token}', [TiendaPublicaController::class, 'estadoPorDominio'])->name('tienda-dominio.pedido.estado');

Route::middleware('auth')->group(function () {
    Route::get('configurar-empresa', [OnboardingController::class, 'create'])->name('onboarding.create');
    Route::post('configurar-empresa', [OnboardingController::class, 'store'])->name('onboarding.store');
});

Route::get('registro-empresa', [RegistroEmpresaController::class, 'create'])->name('registro-empresa.create');
Route::post('registro-empresa', [RegistroEmpresaController::class, 'store'])->name('registro-empresa.store');

Route::prefix('plataforma')->name('plataforma.')->middleware(['auth', 'superadmin'])->group(function () {
    Route::get('usuarios', [SaasUsuariosController::class, 'index'])->name('usuarios.index');
    Route::get('/', SaasDashboardController::class)->name('inicio');
    Route::get('tiendas', [SaasTiendasController::class, 'index'])->name('tiendas.index');
    Route::get('tiendas/crear', [SaasTiendasController::class, 'create'])->name('tiendas.create');
    Route::post('tiendas', [SaasTiendasController::class, 'store'])->name('tiendas.store');
    Route::get('tiendas/{tienda}', [SaasTiendasController::class, 'show'])->name('tiendas.show');
    Route::put('tiendas/{tienda}', [SaasTiendasController::class, 'update'])->name('tiendas.update');
    Route::post('tiendas/{tienda}/extender-prueba', [SaasTiendasController::class, 'extenderPrueba'])->name('tiendas.extender-prueba');
    Route::post('tiendas/{tienda}/iniciar-prueba', [SaasTiendasController::class, 'iniciarPrueba'])->name('tiendas.iniciar-prueba');
    Route::post('tiendas/{tienda}/renovar', [SaasTiendasController::class, 'renovar'])->name('tiendas.renovar');
    Route::post('tiendas/{tienda}/suspender', [SaasTiendasController::class, 'suspender'])->name('tiendas.suspender');
    Route::post('tiendas/{tienda}/cancelar', [SaasTiendasController::class, 'cancelar'])->name('tiendas.cancelar');
    Route::post('tiendas/{tienda}/reactivar', [SaasTiendasController::class, 'reactivar'])->name('tiendas.reactivar');
    Route::put('tiendas/{tienda}/estado', [SaasTiendasController::class, 'estadoPlataforma'])->name('tiendas.estado');
    Route::post('tiendas/{tienda}/usuarios', [SaasUsuariosController::class, 'store'])->name('tiendas.usuarios.store');
    Route::put('tiendas/{tienda}/usuarios/{usuario}/estado', [SaasUsuariosController::class, 'estado'])->name('tiendas.usuarios.estado');
    Route::get('planes', [SaasPlanesController::class, 'index'])->name('planes.index');
    Route::post('planes', [SaasPlanesController::class, 'store'])->name('planes.store');
    Route::put('planes/{plan}', [SaasPlanesController::class, 'update'])->name('planes.update');
    Route::get('equipo', [SaasEquipoController::class, 'index'])->name('equipo.index');
    Route::post('equipo', [SaasEquipoController::class, 'store'])->name('equipo.store');
    Route::put('equipo/{usuario}/estado', [SaasEquipoController::class, 'estado'])->name('equipo.estado');
    Route::post('dominios/{dominio}/verificar', [SaasDominiosController::class, 'verificar'])->name('dominios.verificar');
    Route::post('dominios/{dominio}/suspender', [SaasDominiosController::class, 'suspender'])->name('dominios.suspender');
});

Route::group(['middleware' => ['auth', 'ensure.tienda', 'suscripcion.vigente', 'permiso.operativo', 'recursos.tienda']], function () {

    Route::get('licencia-vencida', [LicenciaController::class, 'vencida'])->name('licencia.vencida');
    Route::get('mi-suscripcion', [LicenciaController::class, 'miSuscripcion'])->middleware('admin.tienda')->name('suscripcion.mi');
    Route::get('identidad-tienda', [IdentidadTiendaController::class, 'edit'])->middleware('admin.tienda')->name('tienda.identidad.edit');
    Route::put('identidad-tienda', [IdentidadTiendaController::class, 'update'])->middleware('admin.tienda')->name('tienda.identidad.update');
    Route::delete('identidad-tienda/{tipo}', [IdentidadTiendaController::class, 'restaurar'])->middleware('admin.tienda')->name('tienda.identidad.restaurar');
    Route::get('identidad-tienda/archivo/{tipo}', [IdentidadTiendaController::class, 'archivo'])->name('tienda.marca.archivo');
    Route::middleware('admin.tienda')->group(function () {
        Route::get('cashea', [\App\Http\Controllers\CasheaController::class, 'index'])->name('cashea.index');
        Route::put('cashea/configuracion', [\App\Http\Controllers\CasheaController::class, 'update'])->name('cashea.update');
        Route::post('cashea/simulaciones', [\App\Http\Controllers\CasheaController::class, 'simular'])->middleware('throttle:20,1')->name('cashea.simular');
        Route::patch('cashea/simulaciones/{operacionCashea}', [\App\Http\Controllers\CasheaController::class, 'resolver'])->whereNumber('operacionCashea')->name('cashea.resolver');
        Route::get('tienda-web', [ConfiguracionTiendaWebController::class, 'edit'])->name('tienda-web.edit');
        Route::put('tienda-web', [ConfiguracionTiendaWebController::class, 'update'])->name('tienda-web.update');
        Route::post('tienda-web/dominios', [ConfiguracionTiendaWebController::class, 'dominio'])->name('tienda-web.dominios.store');
        Route::delete('tienda-web/dominios/{dominio}', [ConfiguracionTiendaWebController::class, 'eliminarDominio'])->name('tienda-web.dominios.destroy');
        Route::get('delivery-envios', [ConfiguracionEntregaController::class, 'edit'])->name('delivery.edit');
        Route::put('delivery-envios', [ConfiguracionEntregaController::class, 'update'])->name('delivery.update');
        Route::post('delivery-envios/zonas', [ZonasEntregaController::class, 'store'])->name('tienda-web.zonas.store');
        Route::put('delivery-envios/zonas/{zonaEntrega}', [ZonasEntregaController::class, 'update'])->name('tienda-web.zonas.update');
        Route::delete('delivery-envios/zonas/{zonaEntrega}', [ZonasEntregaController::class, 'destroy'])->name('tienda-web.zonas.destroy');
        Route::get('facturacion-digital', [IntegracionesFiscalesController::class, 'index'])->name('facturacion-digital.index');
        Route::post('facturacion-digital/conexiones', [IntegracionesFiscalesController::class, 'store'])->name('facturacion-digital.integraciones.store');
        Route::get('facturacion-digital/conexiones/{integracionFiscal}/editar', [IntegracionesFiscalesController::class, 'edit'])->name('facturacion-digital.integraciones.edit');
        Route::put('facturacion-digital/conexiones/{integracionFiscal}', [IntegracionesFiscalesController::class, 'update'])->name('facturacion-digital.integraciones.update');
        Route::post('facturacion-digital/conexiones/{integracionFiscal}/probar', [IntegracionesFiscalesController::class, 'probar'])->name('facturacion-digital.integraciones.probar');
        Route::post('facturacion-digital/conexiones/{integracionFiscal}/activar', [IntegracionesFiscalesController::class, 'activar'])->name('facturacion-digital.integraciones.activar');
        Route::post('facturacion-digital/conexiones/{integracionFiscal}/series', [IntegracionesFiscalesController::class, 'guardarSerie'])->name('facturacion-digital.integraciones.series.store');
        Route::post('facturacion-digital/facturas/{factura}/preparar', [DocumentosFiscalesController::class, 'preparar'])->name('facturacion-digital.documentos.preparar');
        Route::get('facturacion-digital/documentos/{documentoFiscal}', [DocumentosFiscalesController::class, 'show'])->name('facturacion-digital.documentos.show');
        Route::post('facturacion-digital/documentos/{documentoFiscal}/emitir', [DocumentosFiscalesController::class, 'emitir'])->name('facturacion-digital.documentos.emitir');
    });

    Route::get('gastos', [\App\Http\Controllers\GastosController::class, 'index'])->name('gastos.index');
    Route::post('gastos', [\App\Http\Controllers\GastosController::class, 'store'])->name('gastos.store');
    Route::post('gastos/fijos', [\App\Http\Controllers\GastosController::class, 'fijo'])->name('gastos.fijos.store');
    Route::put('gastos/fijos/{gastoFijo}', [\App\Http\Controllers\GastosController::class, 'update'])->name('gastos.fijos.update');
    Route::post('gastos/generar', [\App\Http\Controllers\GastosController::class, 'generar'])->name('gastos.generar');
    Route::post('gastos/{gasto}/pagar', [\App\Http\Controllers\GastosController::class, 'pagar'])->name('gastos.pagar');
    Route::post('gastos/{gasto}/cancelar', [\App\Http\Controllers\GastosController::class, 'cancelar'])->name('gastos.cancelar');
    Route::get('marketing', [\App\Http\Controllers\MarketingController::class, 'index'])->name('marketing.index');
    Route::get('marketing/clientes/{cliente}', [\App\Http\Controllers\MarketingController::class, 'show'])->name('marketing.clientes.show');
    Route::put('marketing/clientes/{cliente}', [\App\Http\Controllers\MarketingController::class, 'update'])->name('marketing.clientes.update');
    Route::post('marketing/clientes/{cliente}/seguimientos', [\App\Http\Controllers\MarketingController::class, 'seguimiento'])->name('marketing.seguimientos.store');
    Route::post('marketing/campanas', [\App\Http\Controllers\MarketingController::class, 'store'])->name('marketing.campanas.store');
    Route::get('marketing/campanas/{campana}', [\App\Http\Controllers\MarketingController::class, 'campana'])->name('marketing.campanas.show');
    Route::post('marketing/campanas/{campana}/preparar', [\App\Http\Controllers\MarketingController::class, 'preparar'])->name('marketing.campanas.preparar');
    Route::post('marketing/campanas/{campana}/contacto', [\App\Http\Controllers\MarketingController::class, 'contacto'])->name('marketing.campanas.contacto');
    Route::get('marketing/campanas/{campana}/exportar', [\App\Http\Controllers\MarketingController::class, 'exportar'])->name('marketing.campanas.exportar');
    Route::get('panel', [InicioController::class, 'inicio'])->name('inicio');
    // Usuarios
    Route::get('usuarios/roles', [UsuariosController::class, 'roles'])->middleware('admin.tienda')->name('usuarios.roles');
    Route::put('usuarios/roles/{rol}', [UsuariosController::class, 'guardarRol'])->middleware('admin.tienda')->name('usuarios.roles.update');
    Route::resource('usuarios', 'App\Http\Controllers\UsuariosController')->middleware('admin.tienda');
    Route::post('usuariosactivar/{id_usuario}', [UsuariosController::class, 'Activar'])->middleware('admin.tienda')->name('usuariosactivar'); // validar salida
    Route::get('obtenertienda/{id}', [TiendasController::class, 'ObtenerTienda'])->middleware('admin.tienda')->name('obtenertienda');
    Route::delete('eliminartienda/{id}', [UsuariosController::class, 'EliminarTienda'])->middleware('admin.tienda')->name('eliminartienda');
    // Empresas
    Route::resource('empresas', 'App\Http\Controllers\EmpresasController')->except('destroy')->middleware('admin.tienda');
    // FISCAL
    Route::resource('fiscal', 'App\Http\Controllers\FiscalController')->middleware('admin.tienda');
    // IMPUESTOS
    Route::get('impuestos', [\App\Http\Controllers\ImpuestosController::class, 'index'])->name('impuestos.index');
    Route::resource('impuestos', 'App\Http\Controllers\ImpuestosController')->except('index')->middleware('admin.tienda');
    // TIENDAS
    Route::resource('tiendas', 'App\Http\Controllers\TiendasController')->only(['index', 'create', 'store', 'edit', 'update'])->middleware('admin.tienda');
    // TIENDAS
    Route::resource('tarifas', 'App\Http\Controllers\TarifasController')->middleware('admin.tienda');
    Route::get('monedas', [MonedasController::class, 'index'])->name('monedas.index');
    Route::middleware('admin.tienda')->group(function () {
        Route::post('monedas/bcv/sincronizar', [MonedasController::class, 'sincronizarBcv'])->middleware('throttle:2,1')->name('monedas.bcv.sincronizar');
        Route::post('monedas', [MonedasController::class, 'store'])->name('monedas.store');
        Route::put('monedas/{moneda}', [MonedasController::class, 'update'])->name('monedas.update');
        Route::post('monedas/{moneda}/principal', [MonedasController::class, 'principal'])->name('monedas.principal');
        Route::post('monedas/{moneda}/estado', [MonedasController::class, 'estado'])->name('monedas.estado');
    });
    Route::get('configuracion-operativa', [ConfiguracionOperativaController::class, 'edit'])
        ->middleware('admin.tienda')->name('configuracion-operativa.edit');
    Route::put('configuracion-operativa', [ConfiguracionOperativaController::class, 'update'])
        ->middleware('admin.tienda')->name('configuracion-operativa.update');
    // Grupos
    Route::resource('grupos', 'App\Http\Controllers\GruposController')->middleware('admin.tienda');
    // CAJAS
    Route::resource('cajas', 'App\Http\Controllers\CajasController')->middleware('admin.tienda');
    Route::post('/cajas/abrir', [CajasController::class, 'abrir'])->name('cajas.abrir');
    Route::post('/cajas/cerrar', [CajasController::class, 'cerrar'])->name('cajas.cerrar');

    Route::get('/cajas/{historial}/totales', [CajasController::class, 'totales'])
        ->name('cajas.totales');
    // CAJA CHICA: fondo operativo independiente de las cajas de venta.
    Route::get('bancos', [\App\Http\Controllers\BancosController::class, 'index'])->name('bancos.index');
    Route::post('bancos', [\App\Http\Controllers\BancosController::class, 'store'])->name('bancos.store');
    Route::get('bancos/{cuentaBancaria}', [\App\Http\Controllers\BancosController::class, 'show'])->name('bancos.show');
    Route::put('bancos/{cuentaBancaria}', [\App\Http\Controllers\BancosController::class, 'update'])->name('bancos.update');
    Route::post('bancos/{cuentaBancaria}/movimientos', [\App\Http\Controllers\BancosController::class, 'movimiento'])->name('bancos.movimientos.store');
    Route::post('bancos/{cuentaBancaria}/transferencias', [\App\Http\Controllers\BancosController::class, 'transferir'])->name('bancos.transferencias.store');
    Route::post('bancos/movimientos/{movimientoBancario}/reversar', [\App\Http\Controllers\BancosController::class, 'reversar'])->name('bancos.movimientos.reversar');
    Route::get('cierres-caja', [\App\Http\Controllers\CierresCajaController::class, 'index'])->name('cierres-caja.index');
    Route::get('cierres-caja/{historialCaja}', [\App\Http\Controllers\CierresCajaController::class, 'show'])->name('cierres-caja.show');
    Route::post('cierres-caja/{historialCaja}/revisar', [\App\Http\Controllers\CierresCajaController::class, 'revisar'])->name('cierres-caja.revisar');
    Route::get('caja-chica', [CajaChicaController::class, 'index'])->name('caja-chica.index');
    Route::post('caja-chica', [CajaChicaController::class, 'store'])->name('caja-chica.store');
    Route::get('caja-chica/{cajaChica}', [CajaChicaController::class, 'show'])->name('caja-chica.show');
    Route::post('caja-chica/{cajaChica}/movimientos', [CajaChicaController::class, 'registrarMovimiento'])
        ->name('caja-chica.movimientos.store');
    // CARTERA: cuentas por cobrar, cuentas por pagar y trazabilidad de abonos.
    Route::get('cuentas-por-cobrar', [CarteraController::class, 'cobrar'])->name('cartera.cobrar.index');
    Route::post('cuentas-por-cobrar', [CarteraController::class, 'guardarCobrar'])->name('cartera.cobrar.store');
    Route::get('cuentas-por-cobrar/{cuenta}', [CarteraController::class, 'verCobrar'])->name('cartera.cobrar.show');
    Route::post('cuentas-por-cobrar/{cuenta}/abonos', [CarteraController::class, 'abonarCobrar'])->name('cartera.cobrar.abonos.store');
    Route::get('cuentas-por-pagar', [CarteraController::class, 'pagar'])->name('cartera.pagar.index');
    Route::post('cuentas-por-pagar', [CarteraController::class, 'guardarPagar'])->name('cartera.pagar.store');
    Route::get('cuentas-por-pagar/{cuenta}', [CarteraController::class, 'verPagar'])->name('cartera.pagar.show');
    Route::post('cuentas-por-pagar/{cuenta}/abonos', [CarteraController::class, 'abonarPagar'])->name('cartera.pagar.abonos.store');
    Route::post('cartera/sincronizar', [CarteraController::class, 'sincronizar'])->name('cartera.sincronizar');
    Route::post('cartera/movimientos/{movimiento}/reversar', [CarteraController::class, 'reversar'])->name('cartera.movimientos.reversar');
    // REPORTES
    Route::get('reportes/rentabilidad', [\App\Http\Controllers\ReportesRentabilidadController::class, 'index'])->name('reportes.rentabilidad.index');
    Route::get('reportes/rentabilidad/exportar', [\App\Http\Controllers\ReportesRentabilidadController::class, 'exportar'])->name('reportes.rentabilidad.exportar');
    Route::prefix('reportes/cartera')->name('reportes.cartera.')->group(function () {
        Route::get('{tipo}/exportar', [ReportesCarteraController::class, 'exportar'])->where('tipo', 'cobrar|pagar')->name('exportar');
        Route::get('{tipo}/tercero/{tercero}', [ReportesCarteraController::class, 'estado'])->where('tipo', 'cobrar|pagar')->whereNumber('tercero')->name('estado');
        Route::get('{tipo}', [ReportesCarteraController::class, 'index'])->where('tipo', 'cobrar|pagar')->name('index');
    });
    Route::get('reporteshistorialcajas', [ReportesController::class, 'HistorialCajas'])->name('reporteshistorialcajas');
    Route::get('reporteshistorialcajadetalle/{id_historial}', [ReportesController::class, 'HistorialCajasDetalles'])->name('reporteshistorialcajadetalle');
    // ALMACEN
    Route::resource('almacenes', 'App\Http\Controllers\AlmacenesController')->except('destroy')->middleware('admin.tienda');
    // ---------ARTICULOS------//
    // ARTICULOS
    Route::resource('articulos', 'App\Http\Controllers\ArticulosController');

    // IMPO ARTICULOS
    Route::get('cargararticulos', [ArticulosController::class, 'CargarArticulosExcell'])->name('cargararticulos');
    Route::post('guardararticulosexcell', [ArticulosController::class, 'GuardarArticulosExcell'])->name('guardararticulosexcell');
    // HISTORIAL ARTICULOS
    Route::get('historialarticulos/{id_articulo}', [ArticulosController::class, 'HistorialArticulos'])->name('historialarticulos'); // historial
    Route::get('imprimirmovimientos/{id_articulo}', [ArticulosController::class, 'Imprimir'])->name('imprimirmovimientos'); // imprimir
    Route::get('movimientos-inventario', [MovimientosInventarioController::class, 'index'])
        ->name('movimientos-inventario.index');
    Route::get('operaciones-inventario', [InventarioOperacionesController::class, 'index'])->name('inventario-operaciones.index');
    Route::post('operaciones-inventario/ajustes', [InventarioOperacionesController::class, 'ajustar'])->name('inventario-operaciones.ajustar');
    Route::post('operaciones-inventario/traslados', [InventarioOperacionesController::class, 'trasladar'])->name('inventario-operaciones.trasladar');

    // HISTORIAL CLIENTES
    Route::get('historialclientes/{id_cliente}', [ClientesController::class, 'HistorialClientes'])->name('historialclientes'); // historial

    // UNIDADES
    Route::resource('unidades', 'App\Http\Controllers\UnidadesController');
    // CATEGORIAS
    Route::resource('categorias', 'App\Http\Controllers\CategoriasController');

    // -------COMPRAS-----//
    // Proveedores
    Route::resource('proveedores', 'App\Http\Controllers\ProveedoresController');
    Route::resource('solicitudes-compra', SolicitudesCompraController::class)
        ->parameters(['solicitudes-compra' => 'solicitudesCompra'])
        ->only(['index', 'create', 'store', 'show']);
    Route::post('solicitudes-compra/{solicitudesCompra}/ofertas', [SolicitudesCompraController::class, 'guardarOferta'])
        ->name('solicitudes-compra.ofertas.store');
    Route::post('solicitudes-compra/{solicitudesCompra}/generar-orden', [SolicitudesCompraController::class, 'generarOrden'])
        ->name('solicitudes-compra.generar-orden');
    Route::resource('comppedidos', 'App\Http\Controllers\CompPedidosController');
    Route::get('compras/nueva', [OrdenesCompraController::class, 'nueva'])->name('compras.nueva');
    Route::resource('ordenes-compra', OrdenesCompraController::class)
        ->parameters(['ordenes-compra' => 'ordenCompra'])
        ->only(['index', 'create', 'store', 'show']);
    Route::get(
        'ordenes-compra/{ordenCompra}/recepciones/create',
        [RecepcionesCompraController::class, 'create']
    )->name('recepciones-compra.create');
    Route::post(
        'ordenes-compra/{ordenCompra}/recepciones',
        [RecepcionesCompraController::class, 'store']
    )->name('recepciones-compra.store');
    Route::resource('recepciones-compra', RecepcionesCompraController::class)
        ->parameters(['recepciones-compra' => 'recepcionCompra'])
        ->only(['index', 'show']);
    Route::post(
        'recepciones-compra/{recepcionCompra}/confirmar',
        [RecepcionesCompraController::class, 'confirmar']
    )->name('recepciones-compra.confirmar');
    Route::get('facturapedido/{id_pedido}', [CompPedidosController::class, 'Imprimir'])->name('facturapedido'); // imprimir
    Route::post('proveedoresactivar/{id_proveedor}', [ProveedoresController::class, 'Activar'])->name('proveedoresactivar'); // validar salida

    Route::get('crearfacturacompra/{id_pedido}', [CompPedidosController::class, 'CrearFactura'])->name('crearfacturacompra'); // imprimir
    Route::get('verfacturacompra/{factura}', [CompPedidosController::class, 'VerFactura'])->name('verfacturacompra'); // imprimir
    Route::get('verfacturacompralistado/{id_pedido}', [CompPedidosController::class, 'VerFacturaListado'])->name('verfacturacompralistado'); // IMPIRMIR FACRURA DESDE EL LISTADO
    Route::get('buscararticulos/{articulo}/{almacen}', [CompPedidosController::class, 'BuscarArticulos'])->name('buscararticulosalidas');
    Route::get('buscararticuloscompra/{articulo}', [CompPedidosController::class, 'BuscarArticulosCompras'])->name('buscararticuloscompras');

    // -------VENTAS-----//
    // clientes
    Route::resource('clientes', 'App\Http\Controllers\ClientesController');
    Route::post('clientesactivar/{id_cliente}', [ClientesController::class, 'Activar'])->name('clientesactivar'); // validar salida
    Route::get('buscarusuario/{usuario}', [UsuariosController::class, 'BuscarUsuarios'])->name('buscarusuario');
    Route::get('tarifaclientes/{id_cliente}', [ClientesController::class, 'Tarifas'])->name('tarifaclientes');
    Route::get('imprimirmovimientoscliente/{id_cliente}', [ClientesController::class, 'ImprimirMovimientos'])->name('imprimirmovimientoscliente');

    // presupuesto
    Route::resource('presupuestos', 'App\Http\Controllers\PresupuestosController');
    Route::get('generarventa/{id_presupuesto}', [PuntoVentaController::class, 'GenerarVenta'])->name('generarventa');
    Route::get('facturapresupuesto/{id_presupuesto}', [PresupuestosController::class, 'Imprimir'])->name('facturapresupuesto'); // imprimir
    // PEDIDOS
    Route::resource('pedidos', 'App\Http\Controllers\PedidosController');
    Route::get('facturapedidoventa/{id_venta}', [PedidosController::class, 'Imprimir'])->name('facturapedidoventa'); // imprimir
    Route::get('crearfactura/{id_venta}', [PedidosController::class, 'CrearFactura'])->name('crearfactura'); // CREAR FACTURA
    Route::get('verfacturaventa/{factura}', [PedidosController::class, 'VerFactura'])->name('verfacturaventa'); // VER FACTURA
    Route::get('verfacturaventalistado/{id_venta}', [PedidosController::class, 'VerFacturaListado'])->name('verfacturaventalistado'); // VER FACTURA DESDE LISTADO
    // FACTURAS
    Route::resource('facturas', 'App\Http\Controllers\FacturasController');
    Route::get('facturasventas', [FacturasController::class, 'FacturasVentas'])->name('facturasventas'); // imprimir
    Route::get('facturascompras', [FacturasController::class, 'FacturasCompras'])->name('facturascompras'); // imprimir
    Route::get('facturascrearlote', [FacturasController::class, 'createLote'])->name('facturascrearlote');
    Route::post('facturascomprascrearlote', [FacturasController::class, 'CrearFacturaCompraLote'])->name('facturascomprascrearlote');
    Route::get('facturascomprascrear', [FacturasController::class, 'CrearFacturaCompra'])->name('facturascomprascrear');
    Route::post('facturascomprasguardar', [FacturasController::class, 'GuardarFacturaCompra'])->name('facturascomprasguardar');

    Route::get('facturascrearloteventas', [FacturasController::class, 'createLoteVentas'])->name('facturascrearloteventas');
    Route::post('facturasventascrearlote', [FacturasController::class, 'CrearFacturaVentasLote'])->name('facturasventascrearlote');
    // PUNTO DE VENTA
    Route::get('punto-metodos-cobro', [\App\Http\Controllers\PuntoVentaController::class, 'metodosCobro'])->name('punto.metodos-cobro');
    Route::resource('punto', 'App\Http\Controllers\PuntoVentaController');
    Route::put('restaurante/activar', [\App\Http\Controllers\RestauranteController::class, 'activar'])->middleware('admin.tienda')->name('restaurante.activar');
    Route::middleware(\App\Http\Middleware\EnsureRestaurante::class)->group(function () {
    Route::get('restaurante', [\App\Http\Controllers\RestauranteController::class, 'index'])->name('restaurante.index');
    Route::get('restaurante/cocina', [\App\Http\Controllers\ComandasRestauranteController::class, 'index'])->name('restaurante.cocina');
    Route::post('restaurante/cuentas/{ventaEnEspera}/comandas', [\App\Http\Controllers\ComandasRestauranteController::class, 'store'])->name('restaurante.comandas.store');
    Route::get('restaurante/comandas/{comanda}', [\App\Http\Controllers\ComandasRestauranteController::class, 'show'])->name('restaurante.comandas.show');
    Route::patch('restaurante/comandas/{comanda}', [\App\Http\Controllers\ComandasRestauranteController::class, 'update'])->name('restaurante.comandas.update');
    Route::post('restaurante/mesas', [\App\Http\Controllers\RestauranteController::class, 'store'])->middleware('admin.tienda')->name('restaurante.mesas.store');
    Route::put('restaurante/mesas/{mesa}', [\App\Http\Controllers\RestauranteController::class, 'update'])->middleware('admin.tienda')->name('restaurante.mesas.update');
    Route::post('restaurante/mesas/{mesa}/abrir', [\App\Http\Controllers\RestauranteController::class, 'abrir'])->name('restaurante.abrir');
    Route::put('restaurante/cuentas/{ventaEnEspera}', [\App\Http\Controllers\RestauranteController::class, 'guardar'])->name('restaurante.update');
    Route::post('restaurante/cuentas/{ventaEnEspera}/cancelar', [\App\Http\Controllers\RestauranteController::class, 'cancelar'])->name('restaurante.cancelar');
    });
    Route::post('ventas-espera', [VentasEnEsperaController::class, 'store'])->name('ventas-espera.store');
    Route::get('ventas-espera/{ventaEnEspera}', [VentasEnEsperaController::class, 'show'])->name('ventas-espera.show');
    Route::delete('ventas-espera/{ventaEnEspera}', [VentasEnEsperaController::class, 'destroy'])->name('ventas-espera.destroy');
    Route::get('despachos-venta', [DespachosVentaController::class, 'index'])->name('despachos-venta.index');
    Route::get('pedidos-web', [PedidosWebController::class, 'index'])->name('pedidos-web.index');
    Route::get('pedidos-web/{pedidoWeb}', [PedidosWebController::class, 'show'])->name('pedidos-web.show');
    Route::get('pedidos-web/{pedidoWeb}/comprobante', [PedidosWebController::class, 'comprobante'])->name('pedidos-web.comprobante');
    Route::post('pedidos-web/{pedidoWeb}/confirmar', [PedidosWebController::class, 'confirmar'])->name('pedidos-web.confirmar');
    Route::put('pedidos-web/{pedidoWeb}/estado', [PedidosWebController::class, 'estado'])->name('pedidos-web.estado');
    Route::post('pedidos-web/{pedidoWeb}/cancelar', [PedidosWebController::class, 'cancelar'])->name('pedidos-web.cancelar');
    Route::get('obtener-articulos/{id_almacen}', [ArticulosController::class, 'obtenerPorAlmacen'])->name('articulos.porAlmacen');
    Route::get('stockarticulos/{id_articulo}/{id_almacen}', [ArticulosController::class, 'ObtenerStock'])->name('stockarticulos');

    // Metodos
    Route::resource('metodos_pagos', 'App\Http\Controllers\MetodosPagosController')->middleware('admin.tienda');

    Route::get('/elegir-tienda', [TiendaActualController::class, 'seleccionar'])->middleware('auth')->name('tienda.seleccionar');
    Route::post('/cambiar-tienda', [TiendaActualController::class, 'store'])->middleware('auth')->name('cambiar.tienda');
    // PERMISOS
    Route::resource('permisos', 'App\Http\Controllers\PermisosController')->middleware('superadmin');
    Route::resource('roles', 'App\Http\Controllers\RolesController')->middleware('superadmin');

    if (app()->environment('local')) {
        Route::get('/test-domox', function () {
            try {
                $resultado = DB::connection('domox')->select('SELECT 1 as test');

                return response()->json(['ok' => true, 'resultado' => $resultado]);
            } catch (Exception) {
                return response()->json(['ok' => false, 'error' => 'No se pudo conectar con Domox.'], 503);
            }
        });

        Route::post('/domox/test-producto', [DomoxController::class, 'enviarProductoEjemplo']);
    }

    Route::post('importararticulo/{id_articulo}', [ArticulosController::class, 'ImportarArticulo'])->name('importararticulo');
});

// rutas sin logueo
Route::resource('auth', 'App\Http\Controllers\AuthController');
Route::get('login', [AuthController::class, 'index'])->name('login');
Route::post('logout', [AuthController::class, 'logout'])->name('logout');
