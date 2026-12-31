<?php

namespace Tests\Feature;

use App\Models\DocumentoFiscal;
use App\Models\IntegracionFiscal;
use App\Models\PlanSuscripcion;
use App\Models\Suscripcion;
use App\Models\TiendasModel;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FiscalIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private User $administrador;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->crearTienda(1, 1, 'Tienda fiscal');
        $plan = PlanSuscripcion::create(['nombre' => 'Mensual', 'precio' => 20, 'moneda' => 'USD', 'duracion_dias' => 30, 'activo' => true]);
        Suscripcion::create(['id_tienda' => 1, 'plan_id' => $plan->id, 'estado' => Suscripcion::ACTIVA, 'inicia_en' => now()->subDay(), 'vence_en' => now()->addMonth()]);
        $this->administrador = User::factory()->create(['id_empresa' => 1, 'activo' => 'SI']);
        $this->administrador->assignRole('administrador');
        DB::table('usuarios_tiendas')->insert([
            'id_usuario_tienda' => 1, 'id_usuario' => $this->administrador->id, 'id_tienda' => 1,
            'activo' => 'SI', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_credentials_are_encrypted_and_connection_must_be_verified_before_emission(): void
    {
        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1'])->get(route('facturacion-digital.index'))->assertOk();
        $proveedor = DB::table('proveedores_fiscales')->first();

        $respuesta = $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1'])
            ->post(route('facturacion-digital.integraciones.store'), [
                'proveedor_fiscal_id' => $proveedor->id,
                'nombre' => 'Proveedor de pruebas', 'ambiente' => 'PRUEBAS',
                'url_base' => 'https://fiscal.example.test/api', 'tipo_autenticacion' => 'API_KEY',
                'api_key' => 'secreto-que-no-debe-verse', 'health_path' => '/health', 'issue_path' => '/facturas',
            ]);
        $integracion = IntegracionFiscal::firstOrFail();
        $respuesta->assertRedirect(route('facturacion-digital.integraciones.edit', $integracion));
        $this->assertStringNotContainsString('secreto-que-no-debe-verse', (string) DB::table('integraciones_fiscales')->value('credenciales'));
        $this->assertFalse($integracion->fresh()->emision_habilitada);

        Http::fake(['https://fiscal.example.test/api/health' => Http::response(['ok' => true])]);
        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1'])
            ->post(route('facturacion-digital.integraciones.probar', $integracion))->assertRedirect();
        $this->assertSame(IntegracionFiscal::ESTADO_ACTIVA, $integracion->fresh()->estado);
    }

    public function test_internal_invoice_is_prepared_once_and_emitted_idempotently(): void
    {
        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1'])->get(route('facturacion-digital.index'));
        $proveedor = DB::table('proveedores_fiscales')->first();
        $integracion = IntegracionFiscal::create([
            'id_tienda' => 1, 'proveedor_fiscal_id' => $proveedor->id, 'nombre' => 'Fiscal test',
            'ambiente' => 'PRUEBAS', 'url_base' => 'https://fiscal.example.test/api', 'tipo_autenticacion' => 'NINGUNA',
            'configuracion' => config('facturacion_fiscal.defaults'), 'estado' => IntegracionFiscal::ESTADO_ACTIVA,
            'predeterminada' => true, 'emision_habilitada' => true, 'creado_por' => $this->administrador->id,
        ]);
        $this->crearFactura();

        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1'])
            ->post(route('facturacion-digital.documentos.preparar', 1), ['integracion_fiscal_id' => $integracion->id])
            ->assertRedirect();
        $documento = DocumentoFiscal::firstOrFail();
        $this->assertSame(DocumentoFiscal::BORRADOR, $documento->estado);
        $this->assertSame('J-12345678-9', data_get($documento->snapshot, 'emisor.rif'));

        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1'])
            ->post(route('facturacion-digital.documentos.preparar', 1), ['integracion_fiscal_id' => $integracion->id]);
        $this->assertDatabaseCount('documentos_fiscales', 1);

        Http::fake(['https://fiscal.example.test/api/facturas' => Http::response([
            'numero_fiscal' => 'F-000001', 'numero_control' => '00-000001', 'hash' => 'abc123',
        ])]);
        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1'])
            ->post(route('facturacion-digital.documentos.emitir', $documento))->assertRedirect();
        $documento->refresh();
        $this->assertSame(DocumentoFiscal::EMITIDA, $documento->estado);
        $this->assertSame('F-000001', $documento->numero_fiscal);
        $this->assertDatabaseHas('eventos_fiscales', ['documento_fiscal_id' => $documento->id, 'tipo' => 'RESPUESTA_RECIBIDA']);
        Http::assertSent(fn ($request) => $request->hasHeader('Idempotency-Key', $documento->clave_idempotencia));
    }

    public function test_a_store_cannot_open_another_stores_fiscal_connection(): void
    {
        $this->crearTienda(2, 2, 'Otra tienda');
        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1'])->get(route('facturacion-digital.index'));
        $proveedor = DB::table('proveedores_fiscales')->first();
        $integracion = IntegracionFiscal::create([
            'id_tienda' => 2, 'proveedor_fiscal_id' => $proveedor->id, 'nombre' => 'Ajena',
            'ambiente' => 'PRUEBAS', 'url_base' => 'https://otra.example.test', 'tipo_autenticacion' => 'NINGUNA',
        ]);

        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1'])
            ->get(route('facturacion-digital.integraciones.edit', $integracion))->assertNotFound();
    }

    public function test_transport_failure_is_persisted_as_contingency_for_safe_retry(): void
    {
        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1'])->get(route('facturacion-digital.index'));
        $proveedor = DB::table('proveedores_fiscales')->first();
        $integracion = IntegracionFiscal::create([
            'id_tienda' => 1, 'proveedor_fiscal_id' => $proveedor->id, 'nombre' => 'Proveedor inestable',
            'ambiente' => 'PRUEBAS', 'url_base' => 'https://fiscal.example.test/api', 'tipo_autenticacion' => 'NINGUNA',
            'configuracion' => config('facturacion_fiscal.defaults'), 'estado' => IntegracionFiscal::ESTADO_ACTIVA,
            'predeterminada' => true, 'emision_habilitada' => true,
        ]);
        $this->crearFactura();
        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1'])
            ->post(route('facturacion-digital.documentos.preparar', 1), ['integracion_fiscal_id' => $integracion->id]);
        $documento = DocumentoFiscal::firstOrFail();
        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('timeout simulado'));

        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1'])
            ->post(route('facturacion-digital.documentos.emitir', $documento))->assertSessionHasErrors('emision');

        $this->assertSame(DocumentoFiscal::CONTINGENCIA, $documento->fresh()->estado);
        $this->assertDatabaseHas('eventos_fiscales', ['documento_fiscal_id' => $documento->id, 'tipo' => 'ERROR_TRANSPORTE']);
    }

    private function crearTienda(int $empresaId, int $tiendaId, string $nombre): void
    {
        DB::table('empresas')->insert([
            'id_empresa' => $empresaId, 'nombre' => $nombre, 'razon_social' => $nombre.', C.A.',
            'direccion' => 'Caracas', 'codigo_postal' => '1010', 'poblacion' => 'Caracas', 'provincia' => 'Distrito Capital',
            'correo' => 'empresa'.$empresaId.'@test.test', 'nif' => 'J-12345678-9', 'telefono' => '02120000000',
            'fecha_creacion' => now(), 'creado_por' => 'test', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('tiendas')->insert([
            'id_tienda' => $tiendaId, 'id_empresa' => $empresaId, 'nombre' => $nombre, 'slug' => 'tienda-'.$tiendaId,
            'direccion' => 'Caracas', 'codigo_postal' => '1010', 'poblacion' => 'Caracas', 'provincia' => 'Distrito Capital',
            'telefono' => '02120000000', 'correo' => 'tienda'.$tiendaId.'@test.test', 'estado_plataforma' => 'ACTIVA',
            'fecha_creacion' => now(), 'creado_por' => 'test', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function crearFactura(): void
    {
        DB::table('unidades')->insert(['id_unidad' => 1, 'id_tienda' => 1, 'nombre_unidad' => 'Unidad', 'abreviatura_unidad' => 'UND', 'fecha_creacion' => now(), 'creado_por' => 'test', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('categorias')->insert(['id_categoria' => 1, 'id_tienda' => 1, 'nombre_categoria' => 'General', 'fecha_creacion' => now(), 'creado_por' => 'test', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('articulos')->insert(['id_articulo' => 1, 'nombre_articulo' => 'Producto fiscal', 'descripcion_articulo' => 'Producto', 'precio' => 10, 'precio_compra' => 5, 'id_unidad' => 1, 'id_categoria' => 1, 'id_tienda' => 1, 'estatus' => 'ACTIVO', 'activo' => 'SI', 'fecha_creacion' => now(), 'creado_por' => 'test', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('clientes')->insert(['id_cliente' => 1, 'id_tienda' => 1, 'nombre_cliente' => 'Cliente fiscal', 'correo' => 'cliente@test.test', 'telefono' => '04140000000', 'direccion' => 'Caracas', 'pais' => 'Venezuela', 'ciudad' => 'Caracas', 'activo' => 'SI', 'fecha_nacimiento' => '2000-01-01', 'fecha_creacion' => now(), 'creado_por' => 'test', 'dni' => 'V-10000000', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('monedas')->insert(['id_moneda' => 1, 'id_tienda' => 1, 'nombre_moneda' => 'Bolívar', 'abreviatura_moneda' => 'VES', 'simbolo_moneda' => 'Bs.', 'tasa_cambio' => 1, 'es_principal' => true, 'decimales' => 2, 'activo' => 'SI', 'fecha_creacion' => now(), 'creado_por' => 'test', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('facturas')->insert(['id_factura' => 1, 'codigo_factura' => 'INT-0001', 'origen' => '1', 'tipo' => 'VENT', 'id_tienda' => 1, 'fecha_creacion' => now(), 'creado_por' => (string) $this->administrador->id, 'impuesto' => 1.60, 'envio' => 0, 'descuento' => 0, 'total' => 11.60, 'id_cliente' => 1, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('facturas_detalles')->insert(['id_factura_detalle' => 1, 'id_factura' => 1, 'id_pedido' => 1, 'id_articulo' => 1, 'precio' => 10, 'cantidad' => 1, 'total' => 10, 'fecha_creacion' => now(), 'creado_por' => (string) $this->administrador->id, 'created_at' => now(), 'updated_at' => now()]);
    }
}
