<?php

namespace Tests\Feature;

use Tests\TestCase;

class TicketTermicoTest extends TestCase
{
    private function datos(array $cambios = []): array
    {
        return ['factura' => (object) array_merge([
            'id_venta' => 1, 'codigo_factura' => 'VENT2026A000001', 'nombre_tienda' => 'Box Flow',
            'direccion_tienda' => 'Puerto Ordaz, Alta Vista', 'telefono_tienda' => '04141234567', 'correo_tienda' => '',
            'nombre_cliente' => 'Invitado', 'telefono' => '', 'correo' => '', 'fecha_creacion' => '2026-12-07 12:00:00',
            'subtotal' => 90.02, 'descuento' => 0, 'impuesto' => 14.40, 'envio' => 0, 'igtf_monto' => 0,
            'total' => 104.42, 'cambio' => 0, 'por_pagar' => 0, 'moneda_operacion' => 'USD',
            'bcv_bs_por_usd' => 914, 'bcv_fecha_valor' => '2026-11-17',
        ], $cambios), 'facturaArticulos' => collect([
            (object) ['nombre_articulo' => 'Hamburguesa', 'precio' => 30, 'cantidad' => 3, 'total' => 90],
            (object) ['nombre_articulo' => 'Extra', 'precio' => .02, 'cantidad' => 1, 'total' => .02],
        ]), 'facturaPagos' => collect([(object) ['nombre_metodo' => 'Pago móvil', 'cantidad' => 104.42]])];
    }

    public function test_ticket_tiene_numero_legible_desglose_correcto_y_tasa_historica(): void
    {
        $this->view('PuntoVenta.PuntoVentaModalFactura', $this->datos())
            ->assertSee('N.º A-2026-000001')->assertSee('data-ticket-subtotal>90,02', false)
            ->assertSee('data-ticket-total>104,42', false)->assertSee('14,40')->assertSee('17/11/2026')
            ->assertSee('80 mm')->assertSee('58 mm')->assertSee('Imprimir ticket')
            ->assertDontSee('FACTURA N')->assertDontSee('ticket-print')->assertDontSee('<img', false);
    }

    public function test_reimpresion_de_ticket_no_inventa_numero_ni_oculta_saldo_pendiente(): void
    {
        $this->view('PuntoVenta.PuntoVentaModalFactura', $this->datos([
            'codigo_factura' => 'VENTA-HISTORICA-7', 'por_pagar' => 40,
        ]))->assertSee('N.º VENTA-HISTORICA-7')->assertSee('Saldo pendiente')->assertSee('40,00 USD');
    }
}
