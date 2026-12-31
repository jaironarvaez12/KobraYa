@extends('layouts.master')

@section('titulo', 'Mi suscripción')

@section('contenido')
    @php
        $estado = $suscripcion?->estado;
        [$estadoVisible, $tono, $iconoEstado] = match ($estado) {
            \App\Models\Suscripcion::PRUEBA => ['En prueba', 'trial', 'ri-hourglass-line'],
            \App\Models\Suscripcion::ACTIVA => ['Activa', 'active', 'ri-checkbox-circle-line'],
            \App\Models\Suscripcion::VENCIDA => ['Vencida', 'inactive', 'ri-time-line'],
            \App\Models\Suscripcion::SUSPENDIDA => ['Suspendida', 'inactive', 'ri-pause-circle-line'],
            \App\Models\Suscripcion::CANCELADA => ['Cancelada', 'inactive', 'ri-close-circle-line'],
            default => ['Sin licencia', 'inactive', 'ri-information-line'],
        };
        $plan = $suscripcion?->plan?->nombre ?? ($tono === 'trial' ? 'Prueba gratuita' : 'Sin plan asignado');
        $vencimiento = $suscripcion?->vence_en?->timezone(config('saas.display_timezone'));
        $dias = $suscripcion?->diasRestantes();
        $correoSoporte = config('saas.support_email');
    @endphp

    <div class="dashboard-main-body">
        <div class="rocco-subscription">
            <x-operacion-encabezado area="Configuración" titulo="Mi suscripción"
                descripcion="Consulta el plan y la vigencia de la sucursal activa." />

            <section class="rocco-subscription__card" aria-labelledby="subscription-plan">
                <header class="rocco-subscription__plan">
                    <div class="rocco-subscription__plan-details">
                        <span class="rocco-subscription__plan-icon" aria-hidden="true">
                            <i class="ri-bank-card-2-line"></i>
                        </span>
                        <div>
                            <p>Plan actual</p>
                            <h2 id="subscription-plan">{{ $plan }}</h2>
                        </div>
                    </div>
                    <span class="rocco-subscription__status rocco-subscription__status--{{ $tono }}">
                        <i class="{{ $iconoEstado }}" aria-hidden="true"></i>{{ $estadoVisible }}
                    </span>
                </header>

                <dl class="rocco-subscription__metrics">
                    <div class="rocco-subscription__metric">
                        <dt><i class="ri-calendar-event-line" aria-hidden="true"></i>Vencimiento</dt>
                        <dd>
                            @if ($vencimiento)
                                <time datetime="{{ $vencimiento->toIso8601String() }}">{{ $vencimiento->format('d/m/Y') }}</time>
                                <span>{{ $vencimiento->format('H:i') }} · {{ str_replace('_', ' ', \Illuminate\Support\Str::afterLast($vencimiento->timezoneName, '/')) }}</span>
                            @else
                                {{ $suscripcion ? 'Sin vencimiento' : 'Sin fecha asignada' }}
                            @endif
                        </dd>
                    </div>
                    <div class="rocco-subscription__metric">
                        <dt><i class="ri-time-line" aria-hidden="true"></i>Tiempo restante</dt>
                        <dd>
                            @if ($dias !== null)
                                {{ $dias }} {{ $dias === 1 ? 'día' : 'días' }}
                            @else
                                {{ $suscripcion ? 'Sin límite' : '—' }}
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>

            <section class="rocco-subscription__support" aria-labelledby="subscription-support">
                <div class="rocco-subscription__support-details">
                    <span class="rocco-subscription__support-icon" aria-hidden="true">
                        <i class="ri-lifebuoy-line"></i>
                    </span>
                    <div>
                        <h2 id="subscription-support">Renovaciones y cambios de plan</h2>
                        <p>Roccocode gestiona la renovación de tu licencia y los cambios de plan.</p>
                    </div>
                </div>
                @if ($correoSoporte)
                    <a href="mailto:{{ $correoSoporte }}" class="btn btn-outline-primary">
                        <i class="ri-mail-line me-1" aria-hidden="true"></i>Contactar a soporte
                    </a>
                @endif
            </section>
        </div>
    </div>
@endsection
