<div class="alert alert-light border mb-3"><strong>Empresa</strong> · {{ $empresa->nombre }} ({{ $empresa->nif }})</div>
@unless($editando)
    <input type="hidden" name="id_empresa" value="{{ $empresa->id_empresa }}">
    <p class="text-secondary-light">Se crea un almacén y una caja principal. La sucursal queda pendiente de activación.</p>
@endunless
@if($editando && (int) session('tienda_actual') === $tienda->id_tienda)
    <p class="text-secondary-light">El logo y los colores se editan en <a href="{{ route('tienda.identidad.edit') }}">Identidad de tienda</a>.</p>
@endif
<div class="row g-3 mb-4">
    <div class="col-md-8">
        <label class="form-label" for="name">Nombre de la sucursal <span class="text-danger" aria-hidden="true">*</span></label>
        <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" maxlength="250" value="{{ old('name', $editando ? $tienda->nombre : '') }}" placeholder="Ej. Sucursal Centro" required>
        @error('name')<span class="invalid-feedback">{{ $message }}</span>@enderror
    </div>
</div>
@include('organizacion.ubicacion', ['ubicacionRequerida' => true, 'telefonoAlternativo' => true])
