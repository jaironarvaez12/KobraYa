@if (count($errors) > 0)
    <div class="alert alert-danger alert-dismissible fade show rocco-feedback rocco-feedback--validation" role="alert">
        <iconify-icon icon="solar:danger-triangle-outline" aria-hidden="true"></iconify-icon>
        <div>
            <strong>Revisa la información ingresada</strong>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar mensaje"></button>
    </div>
@endif
