<section class="rocco-simple-form__section border-top pt-3">
    <h2 class="h6 mb-3">Imagen opcional</h2>
    @if($registro?->imagen)
        <img src="{{ asset($registro->imagen) }}" alt="Imagen actual" width="72" class="rounded mb-2 d-block">
    @endif
    <label class="form-label" for="imagen">Seleccionar imagen</label>
    <input class="form-control @error('imagen') is-invalid @enderror" type="file" id="imagen" name="imagen" accept="image/png,image/jpeg,image/webp">
    @error('imagen')<span class="invalid-feedback">{{ $message }}</span>@enderror
    <small class="text-secondary-light">PNG, JPG o WebP. Hasta 2 MB.</small>
</section>
