<?php

namespace Tests\Feature;

use App\Models\ClientesModel;
use App\Models\PlanSuscripcion;
use App\Models\Suscripcion;
use App\Models\TiendasModel;
use App\Models\User;
use App\Services\GestionSuscripciones;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SaasPlatformTest extends TestCase
{
    use RefreshDatabase;

    private User $superadmin;
    private User $administrador;
    private User $empleado;
    private PlanSuscripcion $plan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->crearEmpresaYTienda(1, 1, 'Tienda activa');
        $this->crearEmpresaYTienda(2, 2, 'Tienda vencida');

        $this->plan = PlanSuscripcion::create([
            'nombre' => 'Mensual', 'precio' => 25, 'moneda' => 'USD',
            'duracion_dias' => 30, 'activo' => true,
        ]);
        Suscripcion::create([
            'id_tienda' => 1, 'plan_id' => $this->plan->id, 'estado' => Suscripcion::ACTIVA,
            'inicia_en' => now()->subDay(), 'vence_en' => now()->addDays(10),
        ]);
        Suscripcion::create([
            'id_tienda' => 2, 'plan_id' => $this->plan->id, 'estado' => Suscripcion::ACTIVA,
            'inicia_en' => now()->subMonth(), 'vence_en' => now()->subMinute(),
        ]);

        $this->superadmin = User::factory()->create(['activo' => 'SI']);
        $this->superadmin->forceFill(['es_superadministrador' => true])->save();
        $this->administrador = User::factory()->create(['id_empresa' => 1, 'activo' => 'SI']);
        $this->administrador->assignRole('administrador');
        $this->empleado = User::factory()->create(['id_empresa' => 1, 'activo' => 'SI']);
        $this->empleado->assignRole('cajero');
        $this->asignar($this->administrador, 1, 1);
        $this->asignar($this->empleado, 1, 2);
    }

    public function test_trial_is_real_and_expiration_blocks_web_json_and_existing_sessions(): void
    {
        $gestion = app(GestionSuscripciones::class);
        $gestion->crearPrueba(TiendasModel::findOrFail(1), 7, $this->superadmin);

        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1'])
            ->get(route('inicio'))->assertOk();

        Suscripcion::where('id_tienda', 1)->update(['vence_en' => now()->subSecond()]);

        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1'])
            ->get(route('inicio'))->assertRedirect(route('licencia.vencida'));
        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1'])
            ->postJson(route('cajas.abrir'), ['id_caja' => 999])->assertStatus(423)
            ->assertJsonPath('code', 'SUBSCRIPTION_REQUIRED');
        $this->assertDatabaseHas('suscripciones', ['id_tienda' => 1, 'estado' => Suscripcion::VENCIDA]);
        $this->assertDatabaseHas('eventos_suscripcion', ['id_tienda' => 1, 'tipo' => 'VENCIMIENTO_AUTOMATICO']);
    }

    public function test_manual_payment_reactivates_without_losing_days_and_is_idempotent(): void
    {
        $suscripcion = Suscripcion::where('id_tienda', 1)->firstOrFail();
        $vencimientoOriginal = $suscripcion->vence_en;
        $clave = (string) Str::uuid();
        $datos = [
            'plan_id' => $this->plan->id, 'monto' => 25, 'moneda' => 'USD',
            'periodo_dias' => 30, 'pagado_en' => now()->format('Y-m-d H:i:s'),
            'referencia' => 'PAGO-001', 'clave_idempotencia' => $clave,
        ];

        $this->actingAs($this->superadmin)->post(route('plataforma.tiendas.renovar', 1), $datos)->assertRedirect();
        $this->actingAs($this->superadmin)->post(route('plataforma.tiendas.renovar', 1), $datos)->assertRedirect();

        $this->assertDatabaseCount('pagos_suscripciones', 1);
        $renovada = Suscripcion::where('id_tienda', 1)->firstOrFail();
        $this->assertSame(Suscripcion::ACTIVA, $renovada->estado);
        $this->assertSame($vencimientoOriginal->addDays(30)->timestamp, $renovada->vence_en->timestamp);
        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1'])->get(route('inicio'))->assertOk();
    }

    public function test_platform_and_subscription_information_are_protected_by_backend_roles(): void
    {
        $this->actingAs($this->administrador)->get(route('plataforma.inicio'))->assertForbidden();
        $this->actingAs($this->empleado)->withSession(['tienda_actual' => '1'])->get(route('suscripcion.mi'))->assertForbidden();
        $this->actingAs($this->empleado)->withSession(['tienda_actual' => '1'])->get(route('licencia.vencida'))
            ->assertOk()->assertSee('Contacta al administrador')->assertDontSee('25.00')->assertDontSee('Mensual');
        $this->actingAs($this->administrador)->post(route('plataforma.tiendas.suspender', 1))->assertForbidden();
        $this->actingAs($this->superadmin)->get(route('plataforma.inicio'))->assertOk();
    }

    public function test_store_branding_is_private_scoped_and_does_not_affect_another_store(): void
    {
        Storage::fake('local');
        $respuesta = $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1', 'empresa_actual' => 1])
            ->put(route('tienda.identidad.update'), [
                'nombre' => 'Marca Uno', 'color_acento' => '#3882F6', 'telefono' => '0212-1111111',
                'correo' => 'marca@uno.test', 'direccion' => 'Dirección nueva',
                'razon_social' => 'Marca Uno, C.A.', 'rif' => 'J-11111111-1',
                'logo' => UploadedFile::fake()->image('logo.png', 300, 300),
            ]);
        $respuesta->assertRedirect();
        $tienda = TiendasModel::findOrFail(1);
        Storage::disk('local')->assertExists($tienda->imagen);
        $this->assertSame('Marca Uno', $tienda->nombre);
        $this->assertSame('Tienda vencida', TiendasModel::findOrFail(2)->nombre);
        $this->actingAs($this->empleado)->withSession(['tienda_actual' => '1'])->get(route('tienda.identidad.edit'))->assertForbidden();
    }

    public function test_user_can_switch_from_expired_store_to_an_active_authorized_store(): void
    {
        $this->asignar($this->administrador, 2, 3);
        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '2'])
            ->get(route('inicio'))->assertRedirect(route('licencia.vencida'));
        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '2'])
            ->post(route('cambiar.tienda'), ['tienda_id' => 1])->assertRedirect(route('inicio'));
        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1'])
            ->get(route('inicio'))->assertOk();
    }

    public function test_organization_creates_companies_and_branches_with_isolated_warehouses(): void
    {
        $ubicacion = [
            'direccion' => 'Avenida Centro', 'poblacion' => 'Caracas',
            'provincia' => 'Distrito Capital', 'telefono' => '0212-5555555',
        ];

        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1']);
        $this->get(route('empresas.create'))->assertOk()->assertSee('Nombre de la primera sucursal');
        $this->get(route('tiendas.create', ['empresa' => 2]))->assertNotFound();
        $this->post(route('tiendas.store'), ['id_empresa' => 2, 'name' => 'Ajena', ...$ubicacion])->assertNotFound();

        $this->post(route('empresas.store'), [
            'tipo_negocio' => 'COMERCIO',
            'modo_compras' => 'DIRECTA',
            'name' => 'Segunda empresa', 'razon_social' => 'Segunda Empresa, C.A.',
            'nif' => 'J-99999999-1', 'nombre_tienda' => 'Sede Este', ...$ubicacion,
        ])->assertRedirect(route('empresas.index'));
        $sede = TiendasModel::where('nombre', 'Sede Este')->firstOrFail();
        $this->assertSame(1, (int) $this->administrador->fresh()->id_empresa);

        $this->get(route('tiendas.create', ['empresa' => $sede->id_empresa]))
            ->assertOk()->assertSee('Segunda empresa');
        $this->post(route('tiendas.store'), [
            'id_empresa' => $sede->id_empresa, 'name' => 'Sucursal Centro', ...$ubicacion,
        ])->assertRedirect();
        $sucursal = TiendasModel::where('nombre', 'Sucursal Centro')->firstOrFail();
        $this->assertDatabaseHas('almacenes', ['id_tienda' => $sucursal->id_tienda, 'nombre_almacen' => 'Almacén principal']);
        $this->assertDatabaseHas('cajas', ['id_tienda' => $sucursal->id_tienda, 'nombre_caja' => 'Caja principal']);
        $this->assertDatabaseMissing('suscripciones', ['id_tienda' => $sucursal->id_tienda]);
        $this->get(route('empresas.index'))->assertOk()->assertSee('Segunda empresa')
            ->assertSee('Sucursal Centro')->assertDontSee('Tienda vencida');
        $this->get(route('empresas.edit', $sede->id_empresa))->assertOk()->assertSee('Segunda empresa');
        $this->get(route('tiendas.edit', $sucursal))->assertOk()->assertSee('Sucursal Centro');
        $this->put(route('tiendas.update', $sucursal), ['name' => 'Sucursal Plaza', ...$ubicacion])->assertRedirect();
        $this->assertSame('Segunda empresa', $sucursal->empresa->nombre);

        $this->post(route('cambiar.tienda'), ['tienda_id' => $sucursal->id_tienda])
            ->assertRedirect(route('inicio'))->assertSessionHas('empresa_actual', $sede->id_empresa);
        $this->get(route('inicio'))->assertRedirect(route('licencia.vencida'));
        $this->get(route('tienda.seleccionar'))->assertOk()->assertSee('Sucursal Plaza');

        $this->actingAs($this->superadmin)->post(route('plataforma.tiendas.renovar', $sucursal), [
            'plan_id' => $this->plan->id, 'monto' => 25, 'moneda' => 'USD',
            'pagado_en' => now()->toDateTimeString(), 'clave_idempotencia' => (string) Str::uuid(),
        ])->assertRedirect();
        $this->assertDatabaseHas('suscripciones', ['id_tienda' => $sucursal->id_tienda, 'estado' => Suscripcion::ACTIVA]);

        $this->actingAs($this->administrador)->withSession(['tienda_actual' => $sucursal->id_tienda]);
        $this->get(route('almacenes.create'))->assertOk()->assertSee('Sucursal Plaza');
        $this->post(route('almacenes.store'), ['id_tienda' => $sede->id_tienda, 'name' => 'Almacén ajeno'])->assertStatus(409);
        $this->post(route('almacenes.store'), ['name' => 'Depósito auxiliar'])->assertRedirect(route('almacenes.index'));
        $almacen = $sucursal->almacenes()->where('nombre_almacen', 'Depósito auxiliar')->firstOrFail();
        $this->assertSame('Avenida Centro', $almacen->direccion);
        $this->get(route('almacenes.edit', $almacen))->assertOk()->assertSee('Depósito auxiliar');
        $this->put(route('almacenes.update', $almacen), ['name' => 'Depósito mayor'])->assertRedirect();
        $this->get(route('almacenes.index'))->assertOk()->assertSee('Depósito mayor');
        $this->withSession(['tienda_actual' => '1'])->get(route('almacenes.edit', $almacen))->assertNotFound();
        $this->actingAs($this->empleado)->withSession(['tienda_actual' => '1'])->get(route('empresas.index'))->assertForbidden();
    }

    public function test_suspension_blocks_access_without_deleting_business_data(): void
    {
        DB::table('categorias')->insert([
            'id_categoria' => 1, 'id_tienda' => 1, 'nombre_categoria' => 'Datos conservados',
            'fecha_creacion' => now(), 'creado_por' => 'test', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->actingAs($this->superadmin)->post(route('plataforma.tiendas.suspender', 1))->assertRedirect();
        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1'])
            ->get(route('inicio'))->assertRedirect(route('licencia.vencida'));
        $this->assertDatabaseHas('categorias', ['id_tienda' => 1, 'nombre_categoria' => 'Datos conservados']);
    }

    public function test_direct_cross_store_resource_access_is_not_found(): void
    {
        $cliente = ClientesModel::create([
            'id_cliente' => 20, 'id_tienda' => 2, 'nombre_cliente' => 'Cliente ajeno',
            'correo' => 'ajeno@test.test', 'telefono' => '000', 'direccion' => 'Dirección',
            'pais' => 'Venezuela', 'ciudad' => 'Caracas', 'activo' => 'SI',
            'fecha_nacimiento' => '2000-01-01', 'fecha_creacion' => now(), 'creado_por' => 'test',
        ]);
        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1'])
            ->get(route('clientes.edit', $cliente->id_cliente))->assertNotFound();
        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1'])
            ->post(route('presupuestos.store'), ['id_cliente' => $cliente->id_cliente])->assertNotFound();
    }

    public function test_superadministrator_can_create_a_client_with_a_configurable_trial(): void
    {
        $respuesta = $this->actingAs($this->superadmin)->post(route('plataforma.tiendas.store'), [
            'tipo_negocio' => 'COMERCIO',
            'nombre_usuario' => 'Nuevo administrador', 'email_usuario' => 'nuevo@cliente.test',
            'password' => 'TemporalSegura2026!', 'password_confirmation' => 'TemporalSegura2026!',
            'nombre_empresa' => 'Cliente Nuevo', 'razon_social' => 'Cliente Nuevo, C.A.',
            'rif' => 'J-22222222-2', 'nombre_tienda' => 'Sucursal inicial',
            'direccion' => 'Avenida nueva', 'ciudad' => 'Caracas', 'estado' => 'Miranda',
            'codigo_postal' => '1060', 'telefono' => '0212-2222222',
            'correo' => 'contacto@cliente.test', 'dias_prueba' => 12,
        ]);
        $nueva = TiendasModel::where('nombre', 'Sucursal inicial')->firstOrFail();
        $respuesta->assertRedirect(route('plataforma.tiendas.show', $nueva));
        $this->assertDatabaseHas('suscripciones', ['id_tienda' => $nueva->id_tienda, 'estado' => Suscripcion::PRUEBA]);
        $this->assertSame('sucursal-inicial', $nueva->slug);
        $this->assertDatabaseHas('tienda_web_configuraciones', [
            'id_tienda' => $nueva->id_tienda,
            'activa' => true,
            'tema' => 'MODERNO',
        ]);
        $this->assertSame(12, $nueva->suscripcion->diasRestantes());
        $this->assertTrue(User::where('email', 'NUEVO@CLIENTE.TEST')->firstOrFail()->hasRole('administrador'));
    }

    public function test_operational_roles_are_enforced_and_employees_do_not_receive_subscription_ui(): void
    {
        $this->actingAs($this->empleado)->withSession(['tienda_actual' => '1'])
            ->get(route('solicitudes-compra.index'))->assertForbidden();
        $this->actingAs($this->empleado)->withSession(['tienda_actual' => '1'])
            ->get(route('inicio'))->assertOk()->assertDontSee('Mi suscripción')->assertDontSee('Identidad de tienda');
    }

    public function test_la_empresa_puede_limitar_a_un_usuario_a_ventas_y_restaurar_su_rol(): void
    {
        $datos = [
            'name' => 'Usuario de Ventas', 'email' => $this->empleado->email,
            'roles' => Role::findByName('gerente')->id, 'modo_permisos' => 'personalizado',
            'permisos_operativos' => ['ventas.operar'],
        ];
        $editar = route('usuarios.edit', $this->empleado);
        $actualizar = route('usuarios.update', $this->empleado);
        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1']);
        $this->get(route('usuarios.create'))->assertOk()->assertSee('Acceso a módulos')
            ->assertSee('name="sucursales[]" value="1"', false)->assertSee(route('usuarios.roles'), false);
        $this->get(route('usuarios.roles'))->assertOk()
            ->assertSeeInOrder(['Administrador', 'Gerente', 'Vendedor', 'Cajero'])
            ->assertSee('Guardar Gerente');
        $this->putJson($actualizar, [...$datos, 'permisos_operativos' => ['administrador']])
            ->assertUnprocessable()->assertJsonValidationErrors('permisos_operativos.0');
        $this->put($actualizar, $datos)->assertRedirect($editar);
        $this->get($editar)->assertOk()->assertSee('name="permisos_detallados[ventas][]"', false);
        $this->assertSame(['ventas.operar'], $this->empleado->fresh()->permisos_operativos);

        $this->actingAs($this->empleado->fresh());
        $this->get(route('usuarios.roles'))->assertForbidden();
        $this->get(route('inicio'))->assertOk()->assertSee('Nueva venta')
            ->assertDontSee('Compras registradas')->assertDontSee('Productos en catálogo')
            ->assertDontSee('Caja chica')->assertDontSee('Historial de cajas')->assertDontSee('Monedas y tasas');
        $this->get(route('punto.index'))->assertOk();
        $this->get(route('clientes.index'))->assertOk();
        $this->postJson(route('cajas.abrir'), [])->assertUnprocessable();
        foreach ([
            route('compras.nueva'), route('facturapedido', 1), route('articulos.index'),
            route('imprimirmovimientos', 1), route('caja-chica.index'), route('reporteshistorialcajas'),
            route('monedas.index'), route('usuarios.index'),
        ] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->postJson(route('proveedoresactivar', 1))->assertForbidden();
        $this->put($actualizar, [...$datos, 'modo_permisos' => 'rol'])->assertForbidden();

        $this->actingAs($this->administrador);
        $this->put($actualizar, [...$datos, 'permisos_operativos' => []])->assertRedirect($editar);
        $this->actingAs($this->empleado->fresh());
        $this->get(route('punto.index'))->assertForbidden();
        $this->get(route('inicio'))->assertOk()->assertDontSee('Nueva venta');

        $this->actingAs($this->administrador);
        $this->put($actualizar, [...$datos, 'modo_permisos' => 'rol'])->assertRedirect($editar);
        $this->assertNull($this->empleado->fresh()->permisos_operativos);
        $this->actingAs($this->empleado->fresh())->get(route('proveedores.index'))->assertOk();
    }

    public function test_los_perfiles_editables_se_aislan_por_empresa_y_bloquean_acciones_de_escritura(): void
    {
        $rol = Role::findByName('cajero');
        $this->empleado->givePermissionTo('ventas.operar');
        $ruta = route('usuarios.roles.update', $rol->id);
        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1']);
        $this->put($ruta, [
            'matriz_presente' => 1, 'id_empresa' => 2,
            'permisos_detallados' => ['ventas' => ['ver'], 'inventario' => ['ver']],
        ])->assertRedirect();
        $this->assertDatabaseHas('perfiles_empresa', ['id_empresa' => 1, 'role_id' => $rol->id, 'actualizado_por' => $this->administrador->id]);
        $this->assertDatabaseMissing('perfiles_empresa', ['id_empresa' => 2, 'role_id' => $rol->id]);
        $this->put(route('usuarios.roles.update', Role::findByName('administrador')->id), ['matriz_presente' => 1])->assertForbidden();
        $this->putJson($ruta, ['matriz_presente' => 1, 'permisos_detallados' => ['plataforma' => ['editar']]])
            ->assertUnprocessable();
        $this->putJson($ruta, ['matriz_presente' => 1, 'permisos_detallados' => ['ventas' => ['autorizar']]])
            ->assertUnprocessable();

        $this->actingAs($this->empleado->fresh());
        $this->get(route('clientes.index'))->assertOk();
        $this->get(route('articulos.index'))->assertOk();
        $this->get(route('inicio'))->assertOk()->assertDontSee('Nueva venta')->assertDontSee('Agregar producto');
        foreach ([
            route('punto.index'), route('clientes.create'), route('articulos.create'), route('crearfactura', 123),
            route('crearfacturacompra', 123), route('generarventa', 123), route('cargararticulos'),
            route('facturascrearloteventas'),
        ] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->postJson(route('clientes.store'), [])->assertForbidden();
        $this->putJson(route('clientes.update', 123), [])->assertForbidden();
        $this->deleteJson(route('clientes.destroy', 123))->assertForbidden();
        $this->postJson(route('pedidos-web.cancelar', 123), [])->assertNotFound();
        DB::table('almacenes')->insert([
            'id_almacen' => 1, 'id_tienda' => 1, 'nombre_almacen' => 'Principal', 'direccion' => 'Caracas',
            'codigo_postal' => '1010', 'poblacion' => 'Caracas', 'provincia' => 'Distrito Capital',
            'telefono' => '000', 'fecha_creacion' => now(), 'creado_por' => 'test',
        ]);
        $pedidoWeb = \App\Models\PedidoWeb::create([
            'id_empresa' => 1, 'id_tienda' => 1, 'id_almacen' => 1,
            'codigo' => 'WEB-PRUEBA', 'token_publico' => (string) Str::uuid(), 'estado' => 'PENDIENTE',
            'cliente_nombre' => 'Cliente', 'cliente_telefono' => '04140000000',
            'subtotal' => 10, 'total' => 10, 'reserva_vence_en' => now()->addHour(),
        ]);
        $this->postJson(route('pedidos-web.cancelar', $pedidoWeb), [])->assertForbidden();
        $this->assertSame('PENDIENTE', $pedidoWeb->fresh()->estado);
        $this->postJson(route('cajas.abrir'), [])->assertForbidden();
        $this->putJson($ruta, ['matriz_presente' => 1])->assertForbidden();

        app(GestionSuscripciones::class)->crearPrueba(TiendasModel::findOrFail(2), 7, $this->superadmin);
        $otro = User::factory()->create(['id_empresa' => 2, 'activo' => 'SI']);
        $otro->assignRole('cajero');
        $this->asignar($otro, 2, 3);
        $this->actingAs($otro)->withSession(['tienda_actual' => '2'])
            ->postJson(route('clientes.store'), [])->assertUnprocessable();

        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1']);
        $this->put($ruta, ['matriz_presente' => 1, 'permisos_detallados' => ['ventas' => ['crear']]])->assertRedirect();
        $this->actingAs($this->empleado->fresh())->postJson(route('clientes.store'), [])->assertUnprocessable();
        $this->get(route('articulos.index'))->assertForbidden();
    }

    public function test_un_usuario_puede_tener_acciones_personalizadas_sin_modificar_el_perfil(): void
    {
        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1']);
        $this->put(route('usuarios.update', $this->empleado), [
            'name' => 'Empleado', 'email' => $this->empleado->email, 'roles' => Role::findByName('cajero')->id,
            'modo_permisos' => 'personalizado', 'matriz_presente' => 1,
            'permisos_detallados' => ['compras' => ['ver', 'eliminar']],
        ])->assertRedirect(route('usuarios.edit', $this->empleado));
        $this->assertSame(['ver', 'eliminar'], $this->empleado->fresh()->permisos_operativos['compras']);
        $this->actingAs($this->empleado->fresh());
        $this->get(route('proveedores.index'))->assertOk();
        $this->get(route('proveedores.create'))->assertForbidden();
        $this->postJson(route('proveedores.store'), [])->assertForbidden();
        $this->putJson(route('proveedores.update', 123), [])->assertForbidden();
        // Al estar permitida la eliminación, se alcanza la comprobación de pertenencia del proveedor.
        $this->deleteJson(route('proveedores.destroy', 123))->assertNotFound();
        $this->get(route('clientes.index'))->assertForbidden();
        $this->assertDatabaseCount('perfiles_empresa', 0);
    }

    public function test_superadministrator_manages_store_administrators_and_store_specific_access(): void
    {
        $respuesta = $this->actingAs($this->superadmin)->post(route('plataforma.tiendas.usuarios.store', 1), [
            'name' => 'Administradora adicional',
            'email' => 'administradora@cliente.test',
            'password' => 'TemporalSegura2026!',
            'password_confirmation' => 'TemporalSegura2026!',
            'rol' => 'administrador',
        ]);
        $respuesta->assertRedirect();
        $usuario = User::where('email', 'ADMINISTRADORA@CLIENTE.TEST')->firstOrFail();
        $this->assertTrue($usuario->hasRole('administrador'));
        $this->assertDatabaseHas('usuarios_tiendas', [
            'id_tienda' => 1, 'id_usuario' => $usuario->id, 'activo' => 'SI',
        ]);

        $this->actingAs($this->superadmin)->put(route('plataforma.tiendas.usuarios.estado', [1, $usuario]), [
            'activo' => 'NO',
        ])->assertRedirect();
        $this->assertDatabaseHas('usuarios_tiendas', [
            'id_tienda' => 1, 'id_usuario' => $usuario->id, 'activo' => 'NO',
        ]);

        $this->actingAs($usuario)->withSession(['tienda_actual' => '1'])
            ->get(route('inicio'))->assertForbidden();
        $this->get(route('onboarding.create'))->assertForbidden();
    }

    public function test_superadministrador_ve_usuarios_de_todas_las_empresas_y_sin_asignacion(): void
    {
        $ajeno = User::factory()->create(['id_empresa' => 2, 'activo' => 'NO', 'name' => 'Cuenta suspendida externa']);
        $this->asignar($ajeno, 2, 3);
        DB::table('usuarios_tiendas')->where('id_usuario', $ajeno->id)->update(['activo' => 'NO']);
        $sinEmpresa = User::factory()->create(['id_empresa' => null, 'activo' => 'SI', 'name' => 'Cuenta sin asignaciones']);
        $this->actingAs($this->superadmin);
        // El directorio general funciona incluso sin una sucursal seleccionada o asignada.
        $this->get(route('plataforma.usuarios.index'))->assertOk()->assertSee('Todos los usuarios')
            ->assertSee($this->administrador->email)->assertSee($this->empleado->email)->assertSee($ajeno->email)
            ->assertSee($sinEmpresa->email)->assertSee($this->superadmin->email)->assertSee('Acceso suspendido')
            ->assertSee('Sin sucursales asignadas')->assertSee('Superadministrador')
            ->assertSee(route('plataforma.tiendas.show', 2).'#usuarios-asociados')
            ->assertViewHas('usuarios', fn ($usuarios) => $usuarios->total() === 5
                && $usuarios->every(fn ($usuario) => !array_key_exists('password', $usuario->getAttributes())));
        $this->get(route('plataforma.usuarios.index', ['empresa' => 2]))->assertOk()
            ->assertSee($ajeno->email)->assertDontSee($this->administrador->email)->assertDontSee($sinEmpresa->email);
        $this->get(route('plataforma.usuarios.index', ['activo' => 'NO', 'buscar' => 'suspendida externa']))->assertOk()
            ->assertSee($ajeno->email)->assertDontSee($this->administrador->email);
        $this->get(route('plataforma.usuarios.index', ['empresa' => 999999]))->assertSessionHasErrors('empresa');
        $this->asignar($this->superadmin, 1, 4);
        $this->superadmin->assignRole('administrador');
        $this->superadmin->forceFill(['id_empresa' => 1])->save();
        $this->actingAs($this->superadmin->fresh());
        $this->withSession(['tienda_actual' => 1])->get(route('usuarios.index'))->assertOk()
            ->assertViewHas('desdeErp', true)->assertSee($ajeno->email)
            ->assertSee('Todas las tiendas y locales')->assertSee(route('inicio'));
        $this->get(route('usuarios.index', ['alcance' => 'empresa']))->assertOk()->assertSee($this->empleado->email)->assertDontSee($ajeno->email);
    }

    public function test_cliente_no_puede_abrir_directorio_general_ni_ampliar_su_alcance_por_url(): void
    {
        $ajeno = User::factory()->create(['id_empresa' => 2, 'activo' => 'SI']);
        $this->actingAs($this->administrador)->withSession(['tienda_actual' => 1]);
        $this->get(route('plataforma.usuarios.index'))->assertForbidden();
        $this->get(route('usuarios.index', ['alcance' => 'todos', 'empresa' => 2]))->assertOk()
            ->assertSee($this->empleado->email)->assertDontSee($ajeno->email)->assertDontSee($this->superadmin->email);
        $this->actingAs($this->empleado)->get(route('plataforma.usuarios.index'))->assertForbidden();
        $this->delete(route('usuarios.destroy', $ajeno))->assertForbidden();
    }

    public function test_superadministrador_sin_asignaciones_puede_abrir_todos_los_negocios_desde_el_erp(): void
    {
        $ajeno = User::factory()->create(['id_empresa' => 2, 'activo' => 'SI']);
        $ajeno->assignRole('vendedor');
        $this->asignar($ajeno, 2, 3);
        $this->assertTrue($this->superadmin->roles->isEmpty());
        $this->assertTrue(\Illuminate\Support\Facades\Gate::forUser($this->superadmin)->allows('editar.iva'));
        $this->assertDatabaseMissing('usuarios_tiendas', ['id_usuario' => $this->superadmin->id]);

        $this->actingAs($this->superadmin)->get(route('tienda.seleccionar'))->assertOk()
            ->assertSee('Tienda activa')->assertSee('Tienda vencida');
        $this->post(route('cambiar.tienda'), ['tienda_id' => 2])->assertRedirect(route('inicio'))
            ->assertSessionHas('tienda_actual', '2')->assertSessionHas('empresa_actual', 2);
        $this->get(route('inicio'))->assertOk()->assertSee('Acceso a todos los negocios')
            ->assertSee('Tienda vencida')->assertSee('Todas las tiendas y locales')->assertSee('Todos los usuarios');
        $this->get(route('usuarios.index'))->assertOk()->assertViewHas('desdeErp', true)
            ->assertSee($ajeno->email)->assertSee($this->empleado->email);
        $this->get(route('usuarios.index', ['alcance' => 'empresa']))->assertOk()
            ->assertSee($ajeno->email)->assertDontSee($this->empleado->email);
        $this->get(route('usuarios.edit', $ajeno))->assertOk();
        $this->delete(route('usuarios.destroy', $ajeno))->assertRedirect();
        $this->assertSame('NO', $ajeno->fresh()->activo);
        $this->assertSame('SI', $this->empleado->fresh()->activo);
        $this->delete(route('usuarios.destroy', $this->superadmin))->assertForbidden();

        // Revisar una tienda vencida no renueva ni cambia su licencia.
        $this->assertTrue(Suscripcion::where('id_tienda', 2)->firstOrFail()->vence_en->isPast());
        $this->assertDatabaseMissing('usuarios_tiendas', ['id_usuario' => $this->superadmin->id]);
        $this->post(route('cambiar.tienda'), ['tienda_id' => 1, 'destino' => 'usuarios'])
            ->assertRedirect(route('usuarios.index', ['alcance' => 'empresa']))
            ->assertSessionHas('empresa_actual', 1);
        $this->get(route('usuarios.edit', $ajeno))->assertNotFound();
    }

    public function test_administrador_de_empresa_no_hereda_acceso_global_ni_puede_cambiar_a_otro_negocio(): void
    {
        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1']);
        $this->assertFalse(\Illuminate\Support\Facades\Gate::forUser($this->empleado)->allows('editar.iva'));
        $this->get(route('inicio'))->assertOk()->assertSee('Gestionar usuarios')
            ->assertDontSee('Acceso a todos los negocios')->assertDontSee('Todas las tiendas y locales');
        $this->get(route('tienda.seleccionar'))->assertOk()
            ->assertSee('Tienda activa')->assertDontSee('Tienda vencida');
        $this->post(route('cambiar.tienda'), ['tienda_id' => 2, 'destino' => 'usuarios'])->assertForbidden();
        $this->get(route('usuarios.index', ['alcance' => 'todos']))->assertOk()
            ->assertDontSee($this->superadmin->email)->assertDontSee('Listado general de usuarios');
    }

    public function test_superadministrator_can_update_a_plan(): void
    {
        $this->actingAs($this->superadmin)->put(route('plataforma.planes.update', $this->plan), [
            'nombre' => 'Mensual profesional', 'precio' => 30, 'moneda' => 'USD',
            'duracion_dias' => 31, 'descripcion' => 'Plan actualizado', 'activo' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('planes_suscripcion', [
            'id' => $this->plan->id, 'nombre' => 'Mensual profesional',
            'precio' => 30, 'duracion_dias' => 31, 'activo' => true,
        ]);
    }

    public function test_legacy_master_catalogs_are_isolated_by_store(): void
    {
        DB::table('impuestos')->insert([
            ['id_impuesto' => 1, 'id_tienda' => 1, 'nombre_impuesto' => 'IVA TIENDA UNO', 'porcentaje' => 16, 'fecha_creacion' => now(), 'creado_por' => 'test', 'created_at' => now(), 'updated_at' => now()],
            ['id_impuesto' => 2, 'id_tienda' => 2, 'nombre_impuesto' => 'IVA TIENDA DOS', 'porcentaje' => 8, 'fecha_creacion' => now(), 'creado_por' => 'test', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1'])
            ->get(route('impuestos.index'))
            ->assertOk()->assertSee('IVA TIENDA UNO')->assertDontSee('IVA TIENDA DOS');
        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1'])
            ->get(route('impuestos.edit', 2))->assertNotFound();
    }

    public function test_only_superadministrator_can_manage_platform_team(): void
    {
        $this->actingAs($this->administrador)->get(route('plataforma.equipo.index'))->assertForbidden();
        $this->actingAs($this->superadmin)->post(route('plataforma.equipo.store'), [
            'name' => 'Operadora SaaS', 'email' => 'operadora@roccocode.test',
            'password' => 'ClavePlataforma2026!', 'password_confirmation' => 'ClavePlataforma2026!',
        ])->assertRedirect();

        $creada = User::where('email', 'OPERADORA@ROCCOCODE.TEST')->firstOrFail();
        $this->assertTrue($creada->esSuperadministrador());
        $this->actingAs($this->superadmin)->put(route('plataforma.equipo.estado', $creada), ['activo' => 'NO'])
            ->assertRedirect();
        $this->assertSame('NO', $creada->fresh()->activo);

        $this->actingAs($this->superadmin)->put(route('plataforma.equipo.estado', $this->superadmin), ['activo' => 'NO'])
            ->assertSessionHasErrors('activo');
        $this->assertSame('SI', $this->superadmin->fresh()->activo);
    }

    public function test_superadministrator_can_assign_trial_and_cancel_without_deleting_data(): void
    {
        DB::table('categorias')->insert([
            'id_categoria' => 70, 'id_tienda' => 1, 'nombre_categoria' => 'Conservar al cancelar',
            'fecha_creacion' => now(), 'creado_por' => 'test', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->actingAs($this->superadmin)->post(route('plataforma.tiendas.iniciar-prueba', 1), ['dias' => 15])
            ->assertRedirect();
        $this->assertDatabaseHas('suscripciones', ['id_tienda' => 1, 'estado' => Suscripcion::PRUEBA]);
        $this->assertDatabaseHas('eventos_suscripcion', ['id_tienda' => 1, 'tipo' => 'PRUEBA_REASIGNADA']);

        $this->actingAs($this->superadmin)->post(route('plataforma.tiendas.cancelar', 1))->assertRedirect();
        $this->assertDatabaseHas('suscripciones', ['id_tienda' => 1, 'estado' => Suscripcion::CANCELADA]);
        $this->assertDatabaseHas('categorias', ['id_categoria' => 70, 'nombre_categoria' => 'Conservar al cancelar']);
        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1'])
            ->get(route('inicio'))->assertRedirect(route('licencia.vencida'));
    }

    public function test_el_administrador_solo_gestiona_usuarios_de_su_empresa_y_protege_su_propia_cuenta(): void
    {
        $ajeno = User::factory()->create(['id_empresa' => 2, 'activo' => 'SI', 'name' => 'Usuario de otra empresa']);
        $this->asignar($ajeno, 2, 3);
        $this->asignar($ajeno, 1, 4);
        $this->asignar($this->superadmin, 1, 5);
        $compartido = User::factory()->create(['id_empresa' => 1, 'activo' => 'SI']);
        $this->asignar($compartido, 1, 6);
        $this->asignar($compartido, 2, 7);
        $rolCajero = Role::findByName('cajero')->id;
        $datos = ['name' => 'Nombre Actualizado', 'email' => 'personal@cliente.test', 'roles' => $rolCajero];

        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1', 'empresa_actual' => 2]);
        $this->get(route('usuarios.index'))->assertOk()->assertSee('Tu cuenta')
            ->assertSee($this->empleado->email)->assertDontSee($ajeno->email)
            ->assertDontSee($this->superadmin->email)->assertDontSee($compartido->email);
        $this->get(route('usuarios.edit', $this->administrador))->assertOk()->assertDontSee('name="roles"', false);
        $this->delete(route('usuarios.destroy', $this->administrador))->assertForbidden();
        $this->post(route('usuariosactivar', $this->administrador))->assertForbidden();
        $this->delete(route('eliminartienda', 1))->assertForbidden();
        $this->put(route('usuarios.update', $this->administrador), [
            ...$datos, 'activo' => 'NO', 'id_empresa' => 2, 'datos_tiendas' => '[]',
        ])->assertRedirect(route('usuarios.edit', $this->administrador));
        $this->assertTrue($this->administrador->fresh()->hasRole('administrador'));
        $this->assertDatabaseHas('users', ['id' => $this->administrador->id, 'activo' => 'SI', 'id_empresa' => 1]);
        $this->assertDatabaseHas('usuarios_tiendas', ['id_usuario_tienda' => 1, 'activo' => 'SI']);

        foreach ([$ajeno, $compartido, $this->superadmin] as $usuario) {
            $this->get(route('usuarios.show', $usuario))->assertNotFound();
            $this->get(route('usuarios.edit', $usuario))->assertNotFound();
            $this->put(route('usuarios.update', $usuario), $datos)->assertNotFound();
            $this->delete(route('usuarios.destroy', $usuario))->assertNotFound();
            $this->post(route('usuariosactivar', $usuario))->assertNotFound();
        }
        $this->delete(route('eliminartienda', 4))->assertNotFound();
        $this->delete(route('eliminartienda', 6))->assertNotFound();
        $this->getJson(route('buscarusuario', 'Usuario de otra empresa'))->assertExactJson(['usuarios' => []]);
        $this->get(route('plataforma.inicio'))->assertForbidden();
        $this->get(route('roles.index'))->assertForbidden();

        $this->asignar($this->administrador, 2, 8);
        app(GestionSuscripciones::class)->crearPrueba(TiendasModel::findOrFail(2), 7, $this->superadmin);
        $this->get(route('empresas.edit', 2))->assertNotFound();
        $this->get(route('tiendas.edit', 2))->assertNotFound();
        $this->withSession(['tienda_actual' => '2'])->get(route('usuarios.index'))->assertForbidden();
        $this->withSession(['tienda_actual' => '2'])->get(route('suscripcion.mi'))->assertForbidden();
        $this->withSession(['tienda_actual' => '2'])->getJson(route('buscarusuario', 'Usuario'))->assertForbidden();
    }

    public function test_suspender_un_empleado_bloquea_su_sesion_y_el_administrador_puede_reactivarlo(): void
    {
        $this->actingAs($this->empleado)->withSession(['tienda_actual' => '1']);
        $this->get(route('inicio'))->assertOk();
        $this->get(route('usuarios.index'))->assertForbidden();

        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1']);
        $this->delete(route('usuarios.destroy', $this->empleado))->assertRedirect(route('usuarios.index'));
        $this->assertDatabaseHas('users', ['id' => $this->empleado->id, 'activo' => 'NO']);
        $this->assertDatabaseHas('usuarios_tiendas', ['id_usuario_tienda' => 2, 'activo' => 'SI']);
        $this->actingAs($this->empleado->fresh())->getJson(route('inicio'))->assertForbidden();
        $this->assertGuest();

        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1']);
        $this->post(route('usuariosactivar', $this->empleado))->assertRedirect(route('usuarios.index'));
        $this->assertDatabaseHas('users', ['id' => $this->empleado->id, 'activo' => 'SI']);
        $this->actingAs($this->empleado->fresh())->get(route('inicio'))->assertOk();
    }

    public function test_el_administrador_solo_asigna_sucursales_de_su_empresa_y_respeta_las_suspendidas(): void
    {
        $datos = [
            'name' => 'Nuevo Empleado', 'email' => 'equipo@cliente.test', 'contraseña' => 'ClaveSegura123',
            'id_empresa' => 1, 'roles' => Role::findByName('cajero')->id,
            'modo_permisos' => 'personalizado', 'permisos_operativos' => ['ventas.operar'],
        ];
        $this->actingAs($this->administrador)->withSession(['tienda_actual' => '1']);

        $this->postJson(route('usuarios.store'), [...$datos, 'datos_tiendas' => '[{"id_tienda":2}]'])
            ->assertUnprocessable()->assertJsonValidationErrors('datos_tiendas');
        $this->assertDatabaseMissing('users', ['email' => 'EQUIPO@CLIENTE.TEST']);
        $this->postJson(route('usuarios.store'), [...$datos, 'asignar_sucursales' => '1', 'sucursales' => [2]])
            ->assertUnprocessable()->assertJsonValidationErrors('datos_tiendas');
        $this->post(route('usuarios.store'), [...$datos, 'asignar_sucursales' => '1', 'sucursales' => [1]])
            ->assertRedirect(route('usuarios.index'));
        $usuario = User::where('email', 'EQUIPO@CLIENTE.TEST')->firstOrFail();
        $this->assertTrue($usuario->hasRole('cajero'));
        $this->assertSame(['ventas.operar'], $usuario->permisos_operativos);
        $this->assertSame(1, (int) $usuario->id_empresa);
        $this->assertDatabaseHas('usuarios_tiendas', ['id_usuario' => $usuario->id, 'id_tienda' => 1, 'activo' => 'SI']);

        $asignacion = DB::table('usuarios_tiendas')->where('id_usuario', $usuario->id)->where('id_tienda', 1);
        $idAsignacion = (clone $asignacion)->value('id_usuario_tienda');
        $this->delete(route('eliminartienda', $idAsignacion))->assertNoContent();
        $this->assertFalse($asignacion->exists());

        $this->asignar($usuario, 1, $idAsignacion);
        $asignacion->update(['activo' => 'NO']);
        $this->delete(route('eliminartienda', $idAsignacion))->assertNotFound();
        $this->put(route('usuarios.update', $usuario), [
            'name' => 'Empleado Actualizado', 'email' => $usuario->email,
            'roles' => Role::findByName('vendedor')->id, 'datos_tiendas' => '[{"id_tienda":1}]',
        ])->assertRedirect(route('usuarios.edit', $usuario));
        $this->assertTrue($usuario->fresh()->hasRole('vendedor'));
        $this->assertSame('NO', $asignacion->value('activo'));
    }

    private function crearEmpresaYTienda(int $empresaId, int $tiendaId, string $nombre): void
    {
        DB::table('empresas')->insert([
            'id_empresa' => $empresaId, 'nombre' => $nombre, 'razon_social' => $nombre.', C.A.',
            'direccion' => 'Dirección', 'codigo_postal' => '0000', 'poblacion' => 'Caracas',
            'provincia' => 'Distrito Capital', 'nif' => "J-0000000{$empresaId}-0", 'telefono' => '000',
            'fecha_creacion' => now(), 'creado_por' => 'test', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('tiendas')->insert([
            'id_tienda' => $tiendaId, 'id_empresa' => $empresaId, 'nombre' => $nombre,
            'direccion' => 'Dirección', 'codigo_postal' => '0000', 'poblacion' => 'Caracas',
            'provincia' => 'Distrito Capital', 'telefono' => '000', 'estado_plataforma' => 'ACTIVA',
            'fecha_creacion' => now(), 'creado_por' => 'test', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function asignar(User $usuario, int $tiendaId, int $id): void
    {
        DB::table('usuarios_tiendas')->insert([
            'id_usuario_tienda' => $id, 'id_tienda' => $tiendaId, 'id_usuario' => $usuario->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
