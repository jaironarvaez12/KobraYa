@php
    $producto = $articulo ?? null;
    $definiciones = [
        ['id_categoria', 'Categoría', $categorias, 'nombre_categoria', 'categoria_nueva', 'General', 'Ej. Ropa deportiva'],
        ['id_unidad', 'Unidad de venta', $unidades, 'nombre_unidad', 'unidad_nueva', 'Unidad', 'Ej. Caja'],
    ];
@endphp

<div class="col-12">
    <div class="row g-3">
        @foreach($definiciones as [$campo, $etiqueta, $opciones, $nombre, $nuevo, $predeterminada, $ejemplo])
            @php
                $predeterminado = $opciones->first(fn ($opcion) => mb_strtolower(trim($opcion->{$nombre})) === mb_strtolower($predeterminada));
                $valor = (string) old($campo, $producto?->{$campo} ?? $predeterminado?->{$campo} ?? 0);
            @endphp
            <div class="col-md-4" data-clasificacion>
                <label for="{{ $campo }}" class="form-label">{{ $etiqueta }}</label>
                <select class="form-select" id="{{ $campo }}" name="{{ $campo }}" required aria-controls="{{ $nuevo }}_campos">
                    @unless($predeterminado)
                        <option value="0" @selected($valor === '0')>{{ $predeterminada }}</option>
                    @endunless
                    @foreach($opciones as $opcion)
                        <option value="{{ $opcion->{$campo} }}" @selected($valor === (string) $opcion->{$campo})>{{ $opcion->{$nombre} }}</option>
                    @endforeach
                    <option value="nueva" @selected($valor === 'nueva')>{{ $campo === 'id_unidad' ? 'Crear unidad…' : 'Crear categoría…' }}</option>
                </select>
                <div id="{{ $nuevo }}_campos" class="border rounded-3 p-3 mt-2" data-nueva-clasificacion @if($valor !== 'nueva') hidden @endif>
                    <label for="{{ $nuevo }}" class="form-label">Nombre</label>
                    <input class="form-control" id="{{ $nuevo }}" name="{{ $nuevo }}" value="{{ old($nuevo) }}" maxlength="250" placeholder="{{ $ejemplo }}" data-nombre-nuevo @if($valor === 'nueva') required @else disabled @endif>
                    @if($campo === 'id_unidad')
                        <label for="unidad_abreviatura" class="form-label mt-2">Abreviatura (opcional)</label>
                        <input class="form-control" id="unidad_abreviatura" name="unidad_abreviatura" value="{{ old('unidad_abreviatura') }}" maxlength="30" placeholder="Ej. cj" @if($valor !== 'nueva') disabled @endif>
                    @endif
                    <p class="text-secondary-light text-sm mb-0 mt-2">Se añade al guardar el producto.</p>
                </div>
            </div>
        @endforeach

        <div class="col-md-4">
            <label for="id_iva" class="form-label">Impuesto aplicable <span class="text-danger">*</span></label>
            @php
                $impuestoElegido = old('id_iva', $producto ? $producto->tipo_iva : $ivas->firstWhere('porcentaje', 16)?->id_impuesto);
            @endphp
            <select class="form-select" id="id_iva" name="id_iva" required>
                <option value="">Selecciona el impuesto</option>
                @foreach($ivas as $iva)
                    <option value="{{ $iva->id_impuesto }}" data-porcentaje="{{ $iva->porcentaje }}" @selected((string) $impuestoElegido === (string) $iva->id_impuesto)>{{ $iva->nombre_impuesto }}{{ str_contains($iva->nombre_impuesto, '%') ? '' : ' · '.($iva->porcentaje + 0).' %' }}</option>
                @endforeach
            </select>
            <a class="text-sm" href="{{ route('impuestos.index') }}">Consultar impuestos</a>
        </div>
    </div>
</div>
