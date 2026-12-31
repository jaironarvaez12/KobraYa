@extends('layouts.master')
@section('titulo', 'Cashea')
@section('body-class', 'rocco-insights-page')
@section('contenido')
<div class="dashboard-main-body rocco-commercial rocco-cashea">
    @include('mensajes.MsjExitoso')
    @include('mensajes.MsjValidacion')
    <x-operacion-encabezado area="Configuración" titulo="Cashea" descripcion="Prepara los datos de esta sucursal para ofrecer compras financiadas cuando se habilite la integración.">
        <a class="btn btn-outline-primary" href="https://www.cashea.app/comercios" target="_blank" rel="noopener">Afiliar mi comercio ↗</a>
    </x-operacion-encabezado>

    <div class="rocco-cashea-notice"><span class="rocco-cashea-status">Pendiente de conexión</span><div><strong>Los cobros reales todavía no están disponibles.</strong><p>Guardar credenciales no activa Cashea en el punto de venta ni en la tienda web. Falta incorporar y validar la documentación técnica que entregue Cashea a tu comercio.</p></div></div>
    <nav class="rocco-operation-tabs mb-24" aria-label="Ambiente de Cashea">
        @foreach(['PRUEBAS' => 'Preparación y pruebas', 'PRODUCCION' => 'Datos de producción'] as $valor => $etiqueta)
            <a href="{{ route('cashea.index', ['ambiente' => $valor]) }}" aria-current="{{ $ambiente === $valor ? 'true' : 'false' }}">{{ $etiqueta }}</a>
        @endforeach
    </nav>

    <div class="rocco-cashea-layout">
        <section class="card">
            <div class="card-header"><h2 class="mb-0">{{ $ambiente === 'PRUEBAS' ? 'Datos para pruebas' : 'Datos de producción' }}</h2><p class="text-secondary-light text-sm mb-0 mt-1">Solo de la sucursal activa. Cada ambiente conserva sus propias credenciales.</p></div>
            <form method="POST" action="{{ route('cashea.update') }}">
                @csrf @method('PUT')
                <input type="hidden" name="ambiente" value="{{ $ambiente }}">
                <div class="card-body">
                    <div class="form-check mb-20"><input type="hidden" name="afiliacion_confirmada" value="0"><input type="checkbox" class="form-check-input" id="cashea-afiliacion" name="afiliacion_confirmada" value="1" @checked(old('afiliacion_confirmada', $integracion->afiliacion_confirmada))><label class="form-check-label" for="cashea-afiliacion">Cashea ya aprobó la afiliación de mi comercio</label></div>
                    <div class="row g-3">
                        @foreach(['comercio_id' => 'Identificador del comercio', 'sucursal_id' => 'Identificador de la sucursal', 'punto_venta_id' => 'Identificador de la caja en Cashea'] as $campo => $etiqueta)
                            <div class="col-md-6"><label class="form-label" for="cashea-{{ $campo }}">{{ $etiqueta }}</label><input class="form-control" id="cashea-{{ $campo }}" name="{{ $campo }}" value="{{ old($campo, $integracion->$campo) }}" maxlength="150" placeholder="Asignado por Cashea"></div>
                        @endforeach
                        <div class="col-md-6"><label class="form-label" for="cashea-cuenta">Cuenta que recibirá las liquidaciones</label><select class="form-select" id="cashea-cuenta" name="cuenta_liquidacion_id"><option value="">Configurar más adelante</option>@foreach($cuentas as $cuenta)<option value="{{ $cuenta->id }}" @selected((string)old('cuenta_liquidacion_id', $integracion->cuenta_liquidacion_id) === (string)$cuenta->id)>{{ $cuenta->nombre }} · {{ $cuenta->moneda }}</option>@endforeach</select><small class="text-secondary-light">Asignarla no modifica su saldo.</small></div>
                        <div class="col-12"><label class="form-label" for="cashea-key">API Key {{ $ambiente === 'PRUEBAS' ? 'de pruebas' : 'de producción' }}</label><input class="form-control" id="cashea-key" type="password" name="api_key" autocomplete="new-password" maxlength="4096" placeholder="{{ filled($integracion->api_key) ? 'Credencial guardada' : 'Pégala cuando Cashea te la entregue' }}"><small class="text-secondary-light">{{ filled($integracion->api_key) ? 'Deja vacío para conservar la credencial guardada. ' : '' }}Se guarda cifrada y no se vuelve a mostrar. Usa únicamente las credenciales destinadas a este ambiente.</small></div>
                        @if(filled($integracion->api_key))<div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="cashea-eliminar" name="eliminar_credencial" value="1"><label class="form-check-label" for="cashea-eliminar">Eliminar la credencial guardada de este ambiente</label></div></div>@endif
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-end"><button class="btn btn-primary">Guardar preparación</button></div>
            </form>
        </section>
        <aside class="card rocco-cashea-checklist"><div class="card-body">
            <h2>Preparación de la sucursal</h2><p>{{ count(array_filter($preparacion)) }} de {{ count($preparacion) }} datos preparados</p>
            <ul>@foreach($preparacion as $texto => $listo)<li><span class="{{ $listo ? 'is-ready' : '' }}" aria-label="{{ $listo ? 'Preparado' : 'Pendiente' }}">{{ $listo ? '✓' : '○' }}</span>{{ $texto }}</li>@endforeach</ul>
            <div class="rocco-cashea-next"><strong>Para habilitarlo después</strong><p>Solicita a tu ejecutivo de Cashea las credenciales de prueba, la documentación de integración y la identificación de sucursal y cajas.</p><small>Este listado revisa datos guardados; no verifica la afiliación ni la conexión con Cashea.</small></div>
        </div></aside>
    </div>

    @if($ambiente === 'PRUEBAS')
    <section class="card mt-24">
        <div class="card-header"><h2 class="mb-0">Simulador interno</h2><p class="text-secondary-light text-sm mb-0 mt-1">Ejemplos locales en USD. No contacta a Cashea ni crea ventas, deudas, cobros o movimientos de inventario.</p></div>
        <form class="rocco-cashea-simulator" method="POST" action="{{ route('cashea.simular') }}">
            @csrf<input type="hidden" name="clave_idempotencia" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
            <div><label for="cashea-total" class="form-label">Total de ejemplo (USD)</label><input class="form-control" id="cashea-total" name="monto_total" type="number" min="0.01" max="1000000" step="0.01" value="{{ old('monto_total', 100) }}" required></div>
            <div><label for="cashea-inicial" class="form-label">Inicial de ejemplo (USD)</label><input class="form-control" id="cashea-inicial" name="monto_inicial" type="number" min="0" step="0.01" value="{{ old('monto_inicial', 40) }}" required></div>
            <div class="rocco-cashea-financed"><span>Monto financiado de ejemplo</span><strong>USD <output id="cashea-financiado">60,00</output></strong></div>
            <button class="btn btn-outline-primary">Crear simulación</button>
        </form>
        <p class="rocco-cashea-disclaimer">Los valores de ejemplo no representan una oferta de Cashea. La inicial, cuotas, elegibilidad y comisiones reales deberán venir del plan aprobado y del contrato del comercio.</p>
    </section>
    <section class="card mt-24 rocco-operation-list">
        <div class="card-header"><h2 class="mb-0">Historial de simulaciones</h2></div>
        <div class="table-responsive"><table class="table mb-0 align-middle"><thead><tr><th>Referencia / fecha</th><th class="text-end">Total USD</th><th class="text-end">Inicial USD</th><th class="text-end">Financiado USD</th><th>Estado simulado</th><th>Probar resultado</th></tr></thead><tbody>
        @forelse($operaciones as $operacion)
            <tr><td><strong>SIM-{{ str_pad($operacion->id, 6, '0', STR_PAD_LEFT) }}</strong><small class="d-block text-secondary-light">{{ $operacion->created_at->timezone('America/Caracas')->format('d/m/Y H:i') }}</small>@if($operacion->tasa_bcv)<small class="d-block text-secondary-light">BCV: {{ number_format($operacion->tasa_bcv,4,',','.') }} · {{ $operacion->fecha_tasa_bcv->format('d/m/Y') }}</small>@endif</td>
            <td class="text-end">{{ number_format($operacion->monto_total,2,',','.') }}</td><td class="text-end">{{ number_format($operacion->monto_inicial,2,',','.') }}</td><td class="text-end">{{ number_format($operacion->monto_financiado,2,',','.') }}</td><td><span class="rocco-operation-tag">{{ \App\Models\OperacionCashea::ESTADOS[$operacion->estado] }}</span></td><td>
                @if($operacion->estado === 'PENDIENTE')<form method="POST" action="{{ route('cashea.resolver', $operacion->id) }}" class="rocco-cashea-result">@csrf @method('PATCH')<input type="hidden" name="version" value="{{ $operacion->version }}"><select class="form-select form-select-sm" name="estado" aria-label="Resultado simulado"><option value="APROBADA">Aprobar</option><option value="RECHAZADA">Rechazar</option><option value="CANCELADA">Cancelar</option></select><button class="btn btn-outline-secondary btn-sm">Simular</button></form>@else<span class="text-secondary-light text-sm">Prueba finalizada</span>@endif
            </td></tr>
        @empty<tr><td colspan="6" class="text-center py-24 text-secondary-light">Todavía no hay simulaciones. Crea un ejemplo para revisar el flujo.</td></tr>@endforelse
        </tbody></table></div>
        @if($operaciones->hasPages())<div class="card-footer">{{ $operaciones->links() }}</div>@endif
    </section>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const total = document.getElementById('cashea-total'), inicial = document.getElementById('cashea-inicial');
        const actualizar = () => { const importe = Math.max(0, Number(total.value) || 0), entrada = Math.max(0, Number(inicial.value) || 0); inicial.max = importe; document.getElementById('cashea-financiado').textContent = new Intl.NumberFormat('es-VE', {minimumFractionDigits:2, maximumFractionDigits:2}).format(Math.max(0, importe - entrada)); };
        total.addEventListener('input', actualizar); inicial.addEventListener('input', actualizar); actualizar();
    });
    </script>
    @endif
</div>
@endsection
