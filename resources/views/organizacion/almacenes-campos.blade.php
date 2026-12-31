<div class="alert alert-light border mb-3"><strong>{{ $tienda->empresa->nombre }}</strong> → {{ $tienda->nombre }}</div>
<input type="hidden" name="id_tienda" value="{{ $tienda->id_tienda }}">
<div class="row g-3 mb-4">
    <div class="col-md-6">
    <label class="form-label" for="name">Nombre del almacén <span class="text-danger" aria-hidden="true">*</span></label>
    <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" type="text" maxlength="250" value="{{ old('name', $registro?->nombre_almacen) }}" required>
    @error('name')<span class="invalid-feedback">{{ $message }}</span>@enderror
</div>
</div>
<p class="text-secondary-light">Si dejas en blanco la dirección, ciudad, estado, código postal o teléfono, se usará el dato de la sucursal.</p>
@include('organizacion.ubicacion', ['ubicacionRequerida' => false, 'telefonoAlternativo' => true])
@include('organizacion.imagen')
