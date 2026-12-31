<?php

namespace Tests\Feature;

use App\Models\Moneda;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OnboardingCurrencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_without_a_store_is_redirected_to_company_setup(): void
    {
        $usuario = User::factory()->create(['id_empresa' => null, 'activo' => 'SI']);

        $this->actingAs($usuario)
            ->get(route('solicitudes-compra.index'))
            ->assertRedirect(route('onboarding.create'));

        $this->get(route('onboarding.create'))->assertOk()->assertSee('Modalidad de compras');
        $this->actingAs($usuario)->post(route('onboarding.store'), [
            'tipo_negocio' => 'COMERCIO',
            'modo_compras' => 'COMPLETA',
            'nombre_empresa' => 'Comercial Demo',
            'razon_social' => 'Comercial Demo, C.A.',
            'rif' => 'J-12345678-9',
            'nombre_tienda' => 'Sede principal',
            'direccion' => 'Avenida principal',
            'ciudad' => 'Caracas',
            'estado' => 'Distrito Capital',
            'codigo_postal' => '1010',
            'telefono' => '0212-0000000',
            'correo' => 'admin@demo.test',
        ])->assertRedirect(route('inicio'));

        $this->assertDatabaseHas('empresas', ['nombre' => 'Comercial Demo', 'nif' => 'J-12345678-9']);
        $this->assertDatabaseHas('tiendas', ['nombre' => 'Sede principal', 'slug' => 'sede-principal']);
        $this->assertDatabaseHas('tienda_web_configuraciones', ['id_tienda' => 1, 'activa' => true, 'tema' => 'MODERNO']);
        $this->assertDatabaseHas('almacenes', ['nombre_almacen' => 'Almacén principal']);
        $this->assertDatabaseHas('cajas', ['nombre_caja' => 'Caja principal']);
        $this->assertDatabaseHas('monedas', ['abreviatura_moneda' => 'VES', 'es_principal' => true]);
        $this->assertDatabaseHas('monedas', ['abreviatura_moneda' => 'USD', 'activo' => 'SI']);
        $this->assertDatabaseHas('usuarios_tiendas', ['id_usuario' => $usuario->id, 'id_tienda' => 1]);
        $this->assertDatabaseHas('users', ['id' => $usuario->id, 'id_empresa' => 1]);
        $this->assertDatabaseHas('configuraciones_operativas', ['id_empresa' => 1, 'modo_compras' => 'COMPLETA']);
        $this->get(route('compras.nueva'))->assertRedirect(route('solicitudes-compra.create'));
    }

    public function test_company_can_manage_rates_and_change_its_main_currency(): void
    {
        $usuario = User::factory()->create(['id_empresa' => null, 'activo' => 'SI']);
        $this->actingAs($usuario)->post(route('onboarding.store'), [
            'tipo_negocio' => 'COMERCIO',
            'modo_compras' => 'DIRECTA',
            'nombre_empresa' => 'Comercial Demo', 'razon_social' => 'Comercial Demo, C.A.',
            'rif' => 'J-12345678-9', 'nombre_tienda' => 'Sede principal',
            'direccion' => 'Avenida principal', 'ciudad' => 'Caracas',
            'estado' => 'Distrito Capital', 'codigo_postal' => '1010',
            'telefono' => '0212-0000000', 'correo' => 'admin@demo.test',
        ]);

        $this->actingAs($usuario)->withSession(['tienda_actual' => '1', 'empresa_actual' => 1])
            ->post(route('monedas.store'), [
                'nombre_moneda' => 'Euro',
                'abreviatura_moneda' => 'EUR',
                'simbolo_moneda' => '€',
                'tasa_cambio' => 40.5,
                'decimales' => 2,
            ])->assertRedirect();

        $this->actingAs($usuario)->withSession(['tienda_actual' => '1', 'empresa_actual' => 1])
            ->get(route('monedas.index'))->assertOk()->assertSee('Monedas y tasas')->assertSee('USD');

        $dolar = Moneda::where('abreviatura_moneda', 'USD')->firstOrFail();
        $this->actingAs($usuario)->withSession(['tienda_actual' => '1', 'empresa_actual' => 1])
            ->post(route('monedas.principal', $dolar))->assertRedirect();

        $this->assertDatabaseHas('monedas', ['abreviatura_moneda' => 'USD', 'es_principal' => true, 'tasa_cambio' => 1]);
        $this->assertDatabaseHas('monedas', ['abreviatura_moneda' => 'VES', 'es_principal' => false]);
        $bolivar = Moneda::where('abreviatura_moneda', 'VES')->firstOrFail();
        $this->post(route('monedas.estado', $bolivar))->assertSessionHasErrors('moneda');
        $this->assertSame('SI', $bolivar->fresh()->activo);
    }

    public function test_a_new_company_gets_a_confirmation_and_signs_in_manually(): void
    {
        $this->get(route('registro-empresa.create'))->assertOk()
            ->assertSee('Compra directa')->assertSee('Solicitud y orden')->assertDontSee('value="ORDEN"', false);
        $respuesta = $this->post(route('registro-empresa.store'), [
            'tipo_negocio' => 'COMERCIO',
            'modo_compras' => 'COMPLETA',
            'nombre_usuario' => 'Dueña del negocio',
            'email_usuario' => 'duena@negocio.test',
            'password' => 'ClaveSegura2026!',
            'password_confirmation' => 'ClaveSegura2026!',
            'nombre_empresa' => 'Negocio Independiente',
            'razon_social' => 'Negocio Independiente, C.A.',
            'rif' => 'J-98765432-1',
            'nombre_tienda' => 'Tienda principal',
            'direccion' => 'Calle comercial',
            'ciudad' => 'Valencia',
            'estado' => 'Carabobo',
            'codigo_postal' => '2001',
            'telefono' => '0241-0000000',
            'correo' => 'administracion@negocio.test',
        ]);

        $respuesta->assertRedirect(route('login'))->assertSessionHas('success')
            ->assertSessionMissing('tienda_actual')->assertSessionMissing('empresa_actual');
        $this->assertGuest();
        $this->get(route('login'))->assertOk()
            ->assertSee('Tu cuenta está lista.')->assertSee('value="duena@negocio.test"', false);

        $correo = Mail::mailer()->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame('duena@negocio.test', $correo->getTo()[0]->getAddress());
        $this->assertSame('Tu cuenta de Roccocode está lista', $correo->getSubject());
        $this->assertStringContainsString(route('login'), $correo->getHtmlBody());
        $this->assertStringNotContainsString('ClaveSegura2026!', $correo->getTextBody());

        $this->get(route('inicio'))->assertRedirect(route('login'));
        $this->post(route('auth.store'), [
            'email' => 'duena@negocio.test',
            'password' => 'ClaveSegura2026!',
        ])->assertRedirect(route('inicio'));
        $this->assertAuthenticated();
        $this->get(route('inicio'))->assertOk();
        $this->assertDatabaseHas('users', ['email' => 'DUENA@NEGOCIO.TEST', 'id_empresa' => 1]);
        $this->assertDatabaseHas('empresas', ['nombre' => 'Negocio Independiente', 'nif' => 'J-98765432-1']);
        $this->assertDatabaseHas('tiendas', ['nombre' => 'Tienda principal', 'id_empresa' => 1]);
        $this->assertDatabaseHas('configuraciones_operativas', ['id_empresa' => 1, 'modo_compras' => 'COMPLETA']);
        $this->assertDatabaseHas('monedas', ['abreviatura_moneda' => 'VES', 'es_principal' => true]);
    }
}
