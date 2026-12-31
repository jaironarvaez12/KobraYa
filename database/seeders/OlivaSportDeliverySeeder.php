<?php

namespace Database\Seeders;

use App\Models\TiendasModel;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OlivaSportDeliverySeeder extends Seeder
{
    public function run(): void
    {
        $tienda = TiendasModel::query()->where('slug', 'oliva-sport')->firstOrFail();
        $grupos = [
            '1.50' => [
                'Terrazas del Atlántico', 'Doña Paulina', 'Tiamo Country', 'Villa Guayana', 'Villa Tocoma',
                'Villa del Tepuy', 'Villa Caroní', 'Isla Dorada', 'Isla Coral', 'Isla Bonita (Sector Tiamo)',
                'Las Palmeras I', 'Las Palmeras II', 'Terrazas del Roraima I', 'Terrazas del Roraima II',
                'Yara Yara I', 'Yara Yara II', 'Las Peonías', 'Las Orquídeas', 'Villa Atenas',
            ],
            '2.00' => [
                'Las Garzas', 'Río Sipapo', 'Lomas del Caroní', 'Barrio Guayana', 'Villa del Valle I y II',
                'Urb. Guayana (Rotary)', 'Curagua', 'El Guamo', 'El Caimito', 'Villa Yennishia',
                'Riberas del Caroní', 'Resd. Camino Real (Villa Betania)', 'Villa Betania', 'Monte Carmelo',
                'Loma Linda', 'Paratepuy',
            ],
            '2.50' => [
                'Río Aro', 'Río Yocoima', 'Sierra Parima', 'Caura', 'Los Bucares', 'Los Rosales', 'Ventuari',
                'Río Negro', 'Terrazas del Caroní', 'Terrazas del Aluminio', 'Altos del Caroní', 'Unare I',
                'Unare II', 'Unare III', 'Villa Aurora', 'Colinas de Unare', 'Cumbres de Venezuela (Entrada)',
                'Villa Roberto (Entrada)', 'Villa Icabarú',
            ],
            '3.00' => [
                'Villa Upata', 'El Llanito', 'Santa Rosa (Entrada)', 'Villa Bahía (Entrada)', 'Zona Ind. Los Pinos',
                'Los Samanes', 'Villa Verde', 'Resd. Braga Park', 'Valeria Suite', 'Villa Orinokia',
                'Resd. Habitania', 'Alta Vista Norte', 'Edificio Traki', 'Hotel Eurobuilding', 'Los Raudales',
                'Ciudad Jardín', 'Resd. Kamoirán', 'Conj. Resd. La Llovizna', 'Resd. Las Américas',
                'Resd. Gran Palms', 'Resd. Auyantepuy', 'Resd. Churún Merú', 'Resd. Angostura', 'Torre Latina',
                'Torre Movistar', 'Torre 303 Altavista', 'CVG Alta Vista', 'Arivana', 'Las Querencias',
                'Los Saltos', 'Villa Africana', 'Villa Asia', 'Los Mangos', 'Los Olivos', 'Villa Latina',
                'La Churuata', 'Resd. Karuay', 'Karimamparú', 'Kamarata', 'Entre Ríos', 'Florida Suites',
                'Florida Country', 'Florida Gardens', 'Guayana Country Club', 'Villa Universitaria',
            ],
            '4.00' => [
                'Core 8', 'Urb. Gran Sabana', 'Villa Aponwao', 'Toro Muerto', 'Mini Fincas', 'Chilemex',
                'Villa Alianza', 'Villa Brasil', 'Villa Granada', 'Villa Antillana', 'La Corniza', 'El Trébol',
                'Campo A1', 'Campo A2', 'Campo B', 'Villa Central', 'Los Peregrinos', 'Villa Bolivia',
                'Vía Club Ítalo', 'Vía Club Portugués',
            ],
            '5.00' => [
                'Zona Ind. Matanzas', 'Las Teodokildas', 'Villa Jade (Entrada)', 'Villa Celestial',
                'Las Amazonas (Entrada)', 'UD 338 (Entrada)', 'Castillito', 'Urb. Mendoza',
                'Resd. María Luisa', 'Hospital Ferrominera', 'Campo C', 'Club Caronoco', 'Hospital Militar',
            ],
        ];

        DB::transaction(function () use ($tienda, $grupos) {
            $orden = 10;
            foreach ($grupos as $precio => $zonas) {
                foreach ($zonas as $nombre) {
                    DB::table('zonas_entrega')->updateOrInsert(
                        ['id_tienda' => $tienda->id_tienda, 'nombre' => $nombre],
                        ['precio' => $precio, 'activa' => true, 'orden' => $orden++, 'updated_at' => now(), 'created_at' => now()]
                    );
                }
            }

            DB::table('metodos_pagos')->where('id_tienda', $tienda->id_tienda)->update([
                'visible_web' => true,
                'requiere_comprobante' => true,
                'updated_at' => now(),
            ]);
            DB::table('metodos_pagos')->where('id_tienda', $tienda->id_tienda)
                ->where('nombre_metodo', 'PAGO MÓVIL')->update([
                    'datos_pago' => "Solicita a Oliva Sport los datos vigentes de pago móvil antes de transferir.\nIncluye el número del pedido en la referencia.",
                ]);
            DB::table('metodos_pagos')->where('id_tienda', $tienda->id_tienda)
                ->where('nombre_metodo', 'TRANSFERENCIA BANCARIA')->update([
                    'datos_pago' => "Solicita a Oliva Sport los datos bancarios vigentes antes de transferir.\nIncluye el número del pedido en la referencia.",
                ]);
        }, 3);

        $this->command?->info('Zonas y flujo de pago de Oliva Sport configurados.');
    }
}
