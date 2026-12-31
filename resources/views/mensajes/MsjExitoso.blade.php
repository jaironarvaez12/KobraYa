@if(Session::has('success'))
<div class="alert alert-success alert-dismissible fade show rocco-feedback" role="alert">
    <iconify-icon icon="solar:check-circle-outline" aria-hidden="true"></iconify-icon>
    <div><strong>Operación realizada</strong><span>{{ Session::get('success') }}</span></div>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar mensaje"></button>
</div>
@endif
