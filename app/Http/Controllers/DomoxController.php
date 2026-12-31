<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use Illuminate\Support\Facades\Http;
class DomoxController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
    public function enviarProductoEjemplo()
    {
        $url = config('services.domox.url');
        $token = config('services.domox.token');

        if (blank($url) || blank($token)) {
            return response()->json([
                'ok' => false,
                'error' => 'La integración con Domox no está configurada.',
            ], 503);
        }

        // Aquí puedes armar el array a partir de tu propio modelo Producto
        $payload = [
            'token' => $token,
            'slug'  => 'prueba-api-desde-laravel-001',

            'price'               => '10.0000',
            'special_price'       => '8.9900',
            'special_price_type'  => 'fixed',
            'selling_price'       => '8.9900',
            'sku'                 => 'LARA-PRU-001',
            'qty'                 => 5,
            'manage_stock'        => 1,
            'in_stock'            => 1,
            'is_active'           => 1,
            'status_stock'        => 'disponible',

            'brand' => [
                'name' => 'generic',
            ],

            'product' => [
                'name'              => 'Producto de prueba desde Laravel',
                'short_description' => 'Short desc Laravel',
                'description'       => 'Descripción completa enviada desde Laravel.',
                'locale'            => 'es',
            ],

            'categories' => [
                [
                    'name'   => 'Repuestos',
                    'locale' => 'es',
                ],
            ],

            'images' => [], // luego lo puedes llenar si conectas entity_files
        ];

        $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])
            ->timeout(15)
            ->post($url, $payload);

        if ($response->failed()) {
            return response()->json([
                'ok'    => false,
                'error' => 'Error HTTP: ' . $response->status() . ' - ' . $response->body(),
            ]);
        }

        $data = $response->json();

        if (!($data['ok'] ?? false)) {
            return response()->json([
                'ok'    => false,
                'error' => $data['error'] ?? 'Error desconocido desde Domox',
            ]);
        }

        return response()->json([
            'ok'         => true,
            'product_id' => $data['product_id'],
        ]);
    }
}
