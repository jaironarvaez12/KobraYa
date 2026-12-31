<div class="row g-3 mb-4">
<div class="col-md-6">
    <label class="form-label" for="name">Nombre comercial <span class="text-danger" aria-hidden="true">*</span></label>
    <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" type="text" maxlength="250" value="{{ old('name', $registro?->nombre) }}" required>
    @error('name')<span class="invalid-feedback">{{ $message }}</span>@enderror
</div>
<div class="col-md-6">
    <label class="form-label" for="razon_social">Razón social <span class="text-danger" aria-hidden="true">*</span></label>
    <input class="form-control @error('razon_social') is-invalid @enderror" id="razon_social" name="razon_social" type="text" maxlength="250" value="{{ old('razon_social', $registro?->razon_social) }}" required>
    @error('razon_social')<span class="invalid-feedback">{{ $message }}</span>@enderror
</div>
<div class="col-md-6">
    <label class="form-label" for="nif">RIF <span class="text-danger" aria-hidden="true">*</span></label>
    <input class="form-control @error('nif') is-invalid @enderror" id="nif" name="nif" type="text" maxlength="100" value="{{ old('nif', $registro?->nif) }}" required>
    @error('nif')<span class="invalid-feedback">{{ $message }}</span>@enderror
</div>
<div class="col-md-6">
    <label class="form-label" for="pagina_web">Sitio web</label>
    <input class="form-control @error('pagina_web') is-invalid @enderror" id="pagina_web" name="pagina_web" type="url" maxlength="250" value="{{ old('pagina_web', $registro?->pagina_web) }}">
    @error('pagina_web')<span class="invalid-feedback">{{ $message }}</span>@enderror
</div>
    @unless($editando)
        <div class="col-12">
            <label class="form-label" for="nombre_tienda">Nombre de la primera sucursal</label>
            <input class="form-control" id="nombre_tienda" name="nombre_tienda" maxlength="250" value="{{ old('nombre_tienda', 'Sede principal') }}">
            <small class="text-secondary-light">Se crea con un almacén y una caja principal. Plataforma activa su licencia.</small>
        </div>
    @endunless
</div>
@include('organizacion.ubicacion', ['ubicacionRequerida' => true, 'telefonoAlternativo' => false])
@include('organizacion.imagen')
