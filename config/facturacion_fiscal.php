<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Proveedores disponibles
    |--------------------------------------------------------------------------
    |
    | El conector genérico permite preparar una integración mientras se recibe
    | la documentación definitiva de la imprenta digital. Cada proveedor real
    | puede incorporarse con su propio driver sin cambiar ventas ni facturas.
    |
    */
    'proveedores' => [
        'api-rest-generica' => [
            'nombre' => 'API REST de imprenta digital',
            'driver' => 'generico_json',
            'descripcion' => 'Conector configurable para proveedores que reciben y responden JSON mediante HTTPS.',
            'capacidades' => ['FACTURA', 'NOTA_CREDITO', 'NOTA_DEBITO', 'CONSULTA'],
        ],
    ],

    'defaults' => [
        'health_path' => '/health',
        'issue_path' => '/facturas',
        'timeout' => 20,
        'response_number_path' => 'numero_fiscal',
        'response_control_path' => 'numero_control',
        'response_hash_path' => 'hash',
    ],
];
