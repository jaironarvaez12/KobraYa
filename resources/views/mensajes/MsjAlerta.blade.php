@if(Session::has('alert'))
<div class="alert alert-warning alert-dismissible fade show rocco-feedback" role="alert">
    <iconify-icon icon="solar:info-circle-outline" aria-hidden="true"></iconify-icon>
    <div><strong>Atención</strong><span>{{ Session::get('alert') }}</span></div>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar mensaje"></button>
</div>
@endif
