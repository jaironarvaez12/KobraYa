@extends('layouts.saas')
@section('titulo','Panel global')
@section('cabecera','Panel global')
@section('contenido')
<div class="d-flex justify-content-between align-items-end mb-4">
  <div><span class="text-primary fw-semibold">CONTROL CENTRAL</span><h1 class="mb-1">Estado de la plataforma</h1><p class="text-muted mb-0">Licencias, pruebas y clientes con datos reales.</p></div>
  <a href="{{ route('plataforma.tiendas.create') }}" class="btn rocco-primary-btn">Nueva tienda</a>
</div>
<div class="saas-kpi-grid mb-4">
  @foreach(['tiendas'=>'Tiendas','activas'=>'Activas','pruebas'=>'En prueba','vencidas'=>'Vencidas','por_vencer'=>'Por vencer','suspendidas'=>'Suspendidas','renovaciones'=>'Renovaciones'] as $key=>$label)
    <article class="saas-kpi"><span>{{ $label }}</span><strong>{{ $indicadores[$key] }}</strong></article>
  @endforeach
</div>
<section class="card border-0 shadow-sm"><div class="card-header bg-white d-flex justify-content-between"><h5 class="mb-0">Tiendas recientes</h5><a href="{{ route('plataforma.tiendas.index') }}">Ver todas</a></div>
  <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Tienda</th><th>RIF</th><th>Plan</th><th>Estado</th><th>Vence</th><th></th></tr></thead><tbody>
  @forelse($recientes as $tienda)<tr><td><strong>{{ $tienda->nombre }}</strong><small class="d-block text-muted">{{ $tienda->empresa?->razon_social }}</small></td><td>{{ $tienda->empresa?->nif }}</td><td>{{ $tienda->suscripcion?->plan?->nombre ?? 'Prueba' }}</td><td><span class="badge text-bg-{{ in_array($tienda->suscripcion?->estado,['ACTIVA','PRUEBA']) ? 'success' : 'danger' }}">{{ $tienda->suscripcion?->estado ?? 'SIN LICENCIA' }}</span></td><td>{{ $tienda->suscripcion?->vence_en?->timezone(config('saas.display_timezone'))->format('d/m/Y H:i') ?? 'Sin vencimiento' }}</td><td><a href="{{ route('plataforma.tiendas.show',$tienda) }}" class="btn btn-sm btn-outline-primary">Gestionar</a></td></tr>
  @empty<tr><td colspan="6" class="text-center py-5 text-muted">Todavía no hay tiendas.</td></tr>@endforelse
  </tbody></table></div>
</section>
@endsection
