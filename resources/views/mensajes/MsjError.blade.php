@if(Session::has('error'))
<div class="alert alert-danger alert-dismissible fade show rocco-feedback" role="alert">
    <iconify-icon icon="solar:danger-triangle-outline" aria-hidden="true"></iconify-icon>
    <div><strong>No fue posible completar la operación</strong><span>{{ Session::get('error') }}</span></div>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar mensaje"></button>
</div>
@endif
