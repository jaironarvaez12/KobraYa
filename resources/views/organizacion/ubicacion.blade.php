<section class="rocco-simple-form__section border-top pt-3">
    <h2 class="h6 mb-3">Ubicación y contacto</h2>
    <div class="row g-3">
        <div class="col-md-6">
    <label class="form-label" for="direccion">Dirección @if($ubicacionRequerida)<span class="text-danger" aria-hidden="true">*</span>@endif</label>
    <input class="form-control @error('direccion') is-invalid @enderror" id="direccion" name="direccion" type="text" maxlength="250" value="{{ old('direccion', $registro?->direccion) }}" @if($ubicacionRequerida) required @endif>
    @error('direccion')<span class="invalid-feedback">{{ $message }}</span>@enderror
</div>
<div class="col-md-6">
    <label class="form-label" for="direccion_2">Complemento de dirección</label>
    <input class="form-control @error('direccion_2') is-invalid @enderror" id="direccion_2" name="direccion_2" type="text" maxlength="250" value="{{ old('direccion_2', $registro?->direccion_2) }}">
    @error('direccion_2')<span class="invalid-feedback">{{ $message }}</span>@enderror
</div>
<div class="col-md-6">
    <label class="form-label" for="poblacion">Ciudad @if($ubicacionRequerida)<span class="text-danger" aria-hidden="true">*</span>@endif</label>
    <input class="form-control @error('poblacion') is-invalid @enderror" id="poblacion" name="poblacion" type="text" maxlength="250" value="{{ old('poblacion', $registro?->poblacion) }}" @if($ubicacionRequerida) required @endif>
    @error('poblacion')<span class="invalid-feedback">{{ $message }}</span>@enderror
</div>
<div class="col-md-6">
    <label class="form-label" for="provincia">Estado @if($ubicacionRequerida)<span class="text-danger" aria-hidden="true">*</span>@endif</label>
    <input class="form-control @error('provincia') is-invalid @enderror" id="provincia" name="provincia" type="text" maxlength="250" value="{{ old('provincia', $registro?->provincia) }}" @if($ubicacionRequerida) required @endif>
    @error('provincia')<span class="invalid-feedback">{{ $message }}</span>@enderror
</div>
<div class="col-md-6">
    <label class="form-label" for="cp">Código postal</label>
    <input class="form-control @error('cp') is-invalid @enderror" id="cp" name="cp" type="text" maxlength="50" value="{{ old('cp', $registro?->codigo_postal) }}">
    @error('cp')<span class="invalid-feedback">{{ $message }}</span>@enderror
</div>
<div class="col-md-6">
    <label class="form-label" for="telefono">Teléfono @if($ubicacionRequerida)<span class="text-danger" aria-hidden="true">*</span>@endif</label>
    <input class="form-control @error('telefono') is-invalid @enderror" id="telefono" name="telefono" type="tel" maxlength="250" value="{{ old('telefono', $registro?->telefono) }}" @if($ubicacionRequerida) required @endif>
    @error('telefono')<span class="invalid-feedback">{{ $message }}</span>@enderror
</div>
<div class="col-md-6">
    <label class="form-label" for="email">Correo electrónico</label>
    <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" maxlength="250" value="{{ old('email', $registro?->correo) }}">
    @error('email')<span class="invalid-feedback">{{ $message }}</span>@enderror
</div>
        @if($telefonoAlternativo)
            <div class="col-md-6">
    <label class="form-label" for="telefono_2">Teléfono alternativo</label>
    <input class="form-control @error('telefono_2') is-invalid @enderror" id="telefono_2" name="telefono_2" type="tel" maxlength="250" value="{{ old('telefono_2', $registro?->telefono_2) }}">
    @error('telefono_2')<span class="invalid-feedback">{{ $message }}</span>@enderror
</div>
        @endif
    </div>
</section>
