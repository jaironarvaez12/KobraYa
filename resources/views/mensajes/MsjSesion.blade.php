@if(Session::has('sesion'))
<div class="alert alert-warning alert-dismissible fade show rocco-feedback" role="alert">
    <iconify-icon icon="solar:history-outline" aria-hidden="true"></iconify-icon>
    <div><strong>Sesión finalizada</strong><span>{{ Session::get('sesion') }}</span></div>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar mensaje"></button>
</div>
@endif
