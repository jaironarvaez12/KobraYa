<?php

namespace Tests\Feature;

use App\Models\CuentaCobrar;
use App\Models\CuentaPagar;
use App\Models\User;
use App\Services\CrearEmpresaInicial;
use App\Services\GestionCartera;
use App\Services\ReporteCartera;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ReportesCarteraTest extends TestCase
{
    use RefreshDatabase;

    public function test_aging_buckets_respect_boundaries_currency_and_today_without_writing_accounts(): void
    {
        $usuario = $this->contexto();
        foreach ([-10, 0, 1, 30, 31, 60, 61, 90, 91] as $dias) {
            $this->cuenta($usuario, dias: $dias);
        }
        $this->cuenta($usuario, moneda: 'USD', monto: 70);
        $pagada = $this->cuenta($usuario, dias: 120, monto: 500);
        $pagada->update(['saldo' => 0, 'estado' => 'PAGADA']);
        $antes = DB::table('cuentas_cobrar')->get()->toJson();

        $respuesta = $this->actingAs($usuario)->withSession($this->sesion())
            ->get(route('reportes.cartera.index', 'cobrar'))->assertOk();
        $resumen = $respuesta->viewData('resumen')->keyBy('moneda');
        $this->assertEquals(900, $resumen['VES']->saldo);
        $this->assertEquals(700, $resumen['VES']->vencido);
        foreach (['vigente', 'dias_1_30', 'dias_31_60', 'dias_61_90'] as $tramo) {
            $this->assertEquals(200, $resumen['VES']->$tramo);
        }
        $this->assertEquals(100, $resumen['VES']->dias_91_mas);
        $this->assertEquals(70, $resumen['USD']->saldo);
        $this->assertSame($antes, DB::table('cuentas_cobrar')->get()->toJson());
    }

    public function test_filters_and_exports_use_all_matching_rows_not_only_current_page(): void
    {
        $usuario = $this->contexto();
        for ($id = 2; $id <= 25; $id++) {
            $this->tercero($id, 1, "Cliente {$id}");
        }
        for ($id = 1; $id <= 25; $id++) {
            $this->cuenta($usuario, tercero: $id, dias: 31);
        }
        $this->cuenta($usuario, moneda: 'USD', dias: 31, monto: 25);
        $this->cuenta($usuario, dias: 5, monto: 8);
        $filtros = ['tipo' => 'cobrar', 'moneda' => 'VES', 'tramo' => 'dias_31_60'];
        $respuesta = $this->actingAs($usuario)->withSession($this->sesion())
            ->get(route('reportes.cartera.index', $filtros))->assertOk();
        $this->assertSame(25, $respuesta->viewData('filas')->total());
        $this->assertCount(20, $respuesta->viewData('filas'));
        $this->assertEquals(2500, $respuesta->viewData('resumen')->first()->saldo);

        $csv = $this->get(route('reportes.cartera.exportar', $filtros))->assertOk()->streamedContent();
        $this->assertStringContainsString('"Cliente 25";VES;1;', $csv);
        $this->assertStringNotContainsString(';USD;', $csv);
        $this->assertCount(26, array_filter(explode("\n", trim($csv))));

        $busqueda = $this->get(route('reportes.cartera.index', ['tipo' => 'cobrar', 'buscar' => 'Cliente 25']))->assertOk();
        $this->assertSame(1, $busqueda->viewData('filas')->total());
        $this->assertEquals(100, $busqueda->viewData('resumen')->first()->saldo);
    }

    public function test_accounts_statements_support_suppliers_payments_reversals_and_real_pdf(): void
    {
        $usuario = $this->contexto();
        $cuenta = $this->cuenta($usuario, tipo: 'pagar', dias: 4);
        $cartera = app(GestionCartera::class);
        $abono = $cartera->registrarAbono($cuenta, ['monto' => 35, 'fecha' => now(), 'clave_idempotencia' => (string) Str::uuid(), 'creado_por' => $usuario->id]);
        $respuesta = $this->actingAs($usuario)->withSession($this->sesion())
            ->get(route('reportes.cartera.estado', ['tipo' => 'pagar', 'tercero' => 1]))->assertOk()->assertSee('Proveedor uno');
        $this->assertEquals(65, $respuesta->viewData('resumen')->first()->saldo);
        $this->assertEquals(100, $respuesta->viewData('cuentas')->first()->monto_original);
        $cartera->reversar($abono, $usuario->id);
        $respuesta = $this->get(route('reportes.cartera.index', 'pagar'))->assertOk();
        $this->assertEquals(100, $respuesta->viewData('resumen')->first()->saldo);

        $pdf = $this->get(route('reportes.cartera.estado', ['tipo' => 'pagar', 'tercero' => 1, 'pdf' => 1]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
    }

    public function test_reports_and_downloads_are_isolated_by_store_and_protected_by_permissions_and_license(): void
    {
        $usuario = $this->contexto();
        $this->cuenta($usuario);
        $otro = $this->contexto('Negocio ajeno');
        $this->tercero(2, 2, 'Cliente confidencial');
        $this->cuenta($otro, tercero: 2, tienda: 2, monto: 999);
        $this->actingAs($usuario)->withSession($this->sesion())
            ->get(route('reportes.cartera.index', 'cobrar'))->assertOk()->assertDontSee('Cliente confidencial');
        $csv = $this->get(route('reportes.cartera.exportar', 'cobrar'))->streamedContent();
        $this->assertStringNotContainsString('Cliente confidencial', $csv);
        foreach ([[], ['pdf' => 1]] as $parametros) {
            $this->get(route('reportes.cartera.estado', ['tipo' => 'cobrar', 'tercero' => 2, ...$parametros]))->assertNotFound();
        }

        $usuario->syncRoles([]);
        $permisoCaja = Permission::firstOrCreate(['name' => 'cajas.operar', 'guard_name' => 'web']);
        $usuario->givePermissionTo($permisoCaja);
        $rutas = [
            route('reportes.cartera.index', 'cobrar'),
            route('reportes.cartera.exportar', 'cobrar'),
            route('reportes.cartera.estado', ['tipo' => 'cobrar', 'tercero' => 1]),
            route('reportes.cartera.estado', ['tipo' => 'cobrar', 'tercero' => 1, 'pdf' => 1]),
        ];
        foreach ($rutas as $ruta) {
            $this->get($ruta)->assertForbidden();
        }
        $permisoReporte = Permission::firstOrCreate(['name' => 'reportes.ver', 'guard_name' => 'web']);
        $usuario->givePermissionTo($permisoReporte);
        $this->get($rutas[0])->assertOk();
        DB::table('suscripciones')->where('id_tienda', 1)->update(['vence_en' => now()->subSecond()]);
        foreach ($rutas as $ruta) {
            $this->get($ruta)->assertRedirect(route('licencia.vencida'));
        }
    }

    public function test_exports_escape_formulas_and_reject_invalid_filters(): void
    {
        $usuario = $this->contexto();
        DB::table('clientes')->where('id_cliente', 1)->update(['nombre_cliente' => '=HYPERLINK("https://example.test")']);
        $this->cuenta($usuario);
        $csv = $this->actingAs($usuario)->withSession($this->sesion())
            ->get(route('reportes.cartera.exportar', 'cobrar'))->assertOk()->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->getJson(route('reportes.cartera.index', ['tipo' => 'cobrar', 'tramo' => 'incorrecto']))->assertUnprocessable();
        $this->getJson(route('reportes.cartera.exportar', ['tipo' => 'cobrar', 'moneda' => 'USD;DROP']))->assertUnprocessable();
        $this->get('/reportes/cartera/incorrecto')->assertNotFound();
    }

    public function test_venezuelan_midnight_defines_expiry_consistently_in_listing_and_reports(): void
    {
        $usuario = $this->contexto();
        // Todavía es 2 de noviembre en Venezuela, aunque UTC ya cambió de día.
        $this->travelTo(CarbonImmutable::parse('2026-11-03 02:30:00', 'UTC'));
        $cuenta = $this->cuenta($usuario, dias: 0);
        $this->assertSame('PENDIENTE', $cuenta->estado);
        $this->assertFalse($cuenta->esta_vencida);
        $this->actingAs($usuario)->withSession($this->sesion())
            ->get(route('cartera.cobrar.index', ['estado' => 'VENCIDA']))->assertOk()->assertViewHas('cuentas', fn ($cuentas) => $cuentas->total() === 0);
        $this->travelTo(CarbonImmutable::parse('2026-11-03 04:00:01', 'UTC'));
        $this->assertTrue($cuenta->fresh()->esta_vencida);
        $antes = $cuenta->fresh()->getAttributes();
        $this->get(route('cartera.cobrar.index', ['estado' => 'VENCIDA']))->assertOk()->assertViewHas('cuentas', fn ($cuentas) => $cuentas->total() === 1);
        $this->get(route('reportes.cartera.index', 'cobrar'))->assertOk()
            ->assertViewHas('resumen', fn ($resumen) => (float) $resumen->first()->dias_1_30 === 100.0);
        $this->assertSame($antes, $cuenta->fresh()->getAttributes());
    }

    public function test_statement_preserves_currency_options_and_excludes_other_store_links_even_with_inconsistent_legacy_data(): void
    {
        $usuario = $this->contexto();
        $this->cuenta($usuario);
        $this->cuenta($usuario, moneda: 'USD');
        $otro = $this->contexto('Otra empresa');
        $this->tercero(2, 2, 'Ajeno');
        // Una relación antigua incorrecta no debe revelar el nombre de otra tienda.
        $this->cuenta($usuario, tercero: 2);
        $respuesta = $this->actingAs($usuario)->withSession($this->sesion())
            ->get(route('reportes.cartera.estado', ['tipo' => 'cobrar', 'tercero' => 1, 'moneda' => 'USD']))->assertOk();
        $this->assertEquals(['USD', 'VES'], $respuesta->viewData('monedas')->all());
        $this->assertCount(1, $respuesta->viewData('cuentas'));
        $respuesta = $this->get(route('reportes.cartera.index', 'cobrar'))->assertOk()->assertDontSee('Ajeno');
        $this->assertEquals(200, $respuesta->viewData('resumen')->sum('saldo'));
    }

    public function test_panel_incluye_vencidas_proximas_y_limites_sin_mezclar_tiendas_ni_monedas(): void
    {
        $usuario = $this->contexto();
        foreach ([1, 0, -7, -8, -30, -31] as $dias) {
            $this->cuenta($usuario, dias: $dias);
        }
        $this->cuenta($usuario, tipo: 'pagar', dias: -2, monto: 25);
        $this->cuenta($usuario, moneda: 'USD', dias: -2, monto: 5);
        $anulada = $this->cuenta($usuario, dias: -1, monto: 99);
        $anulada->update(['estado' => 'ANULADA']);
        $ajeno = $this->contexto('Negocio ajeno');
        $this->tercero(2, 2, 'Cliente ajeno');
        $this->cuenta($ajeno, tercero: 2, tienda: 2, dias: -2, monto: 999);
        $panel = app(ReporteCartera::class)->panel(1, 1);
        $ves = $panel['cobrar']['tramos']->firstWhere('moneda', 'VES');
        $this->assertEquals(100, $ves->vencidas);
        $this->assertEquals(200, $ves->semana);
        $this->assertEquals(200, $ves->mes);
        $this->assertEquals(100, $ves->despues);
        $this->assertEquals(5, $panel['cobrar']['tramos']->firstWhere('moneda', 'USD')->semana);
        $this->assertEquals(25, $panel['pagar']['tramos']->first()->semana);
        $this->assertCount(5, $panel['cobrar']['proximas']);
        $this->assertEquals($this->fechaHoy(), CarbonImmutable::parse($panel['cobrar']['proximas']->first()->fecha_vencimiento)->toDateString());
        $this->actingAs($usuario)->withSession($this->sesion())->get(route('inicio'))->assertOk()
            ->assertSee('Cobros y pagos por vencer')->assertSee('data-grafica-vencimientos', false)->assertDontSee('Cliente ajeno');
    }

    private function fechaHoy(): string
    {
        return app(ReporteCartera::class)->fecha()->toDateString();
    }

    private function contexto(string $nombre = 'Negocio principal'): User
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-02 16:00:00', 'UTC'));
        $usuario = User::factory()->create(['id_empresa' => null, 'activo' => 'SI']);
        $tienda = app(CrearEmpresaInicial::class)->ejecutar($usuario, [
            'nombre_empresa' => $nombre, 'razon_social' => $nombre.', C.A.', 'rif' => 'J-12345678-9',
            'nombre_tienda' => $nombre, 'direccion' => 'Avenida principal', 'ciudad' => 'Caracas',
            'estado' => 'Distrito Capital', 'telefono' => '04140000000',
        ]);
        if ((int) $tienda->id_tienda === 1) {
            $this->tercero(1, 1, 'Cliente uno');
            DB::table('proveedores')->insert([
                'id_proveedor' => 1, 'id_tienda' => 1, 'nombre_proveedor' => 'Proveedor uno',
                'correo' => 'proveedor@example.test', 'telefono' => '1', 'direccion' => 'Caracas', 'pais' => 'VE',
                'ciudad' => 'Caracas', 'activo' => 'SI', 'fecha_creacion' => now(), 'creado_por' => 'test',
            ]);
        }

        return $usuario;
    }

    private function tercero(int $id, int $tienda, string $nombre): void
    {
        DB::table('clientes')->insert([
            'id_cliente' => $id, 'id_tienda' => $tienda, 'nombre_cliente' => $nombre,
            'correo' => "cliente{$id}@example.test", 'telefono' => '1', 'direccion' => 'Caracas', 'pais' => 'VE',
            'ciudad' => 'Caracas', 'activo' => 'SI', 'fecha_nacimiento' => '2000-01-01', 'fecha_creacion' => now(), 'creado_por' => 'test',
        ]);
    }

    private function cuenta(User $usuario, string $tipo = 'cobrar', int $tercero = 1, int $tienda = 1, string $moneda = 'VES', int $dias = 1, float $monto = 100): CuentaCobrar|CuentaPagar
    {
        $vencimiento = app(ReporteCartera::class)->fecha()->subDays($dias);
        $datos = [
            'id_empresa' => $usuario->id_empresa, 'id_tienda' => $tienda,
            $tipo === 'cobrar' ? 'id_cliente' : 'id_proveedor' => $tercero,
            'numero_documento' => 'DOC-'.Str::uuid(), 'fecha_emision' => $vencimiento->subDays(15)->toDateString(),
            'fecha_vencimiento' => $vencimiento->toDateString(), 'moneda' => $moneda,
            'monto_original' => $monto, 'creado_por' => $usuario->id,
        ];

        return $tipo === 'cobrar' ? app(GestionCartera::class)->crearCuentaCobrar($datos) : app(GestionCartera::class)->crearCuentaPagar($datos);
    }

    private function sesion(): array
    {
        return ['tienda_actual' => 1, 'empresa_actual' => 1];
    }
}
