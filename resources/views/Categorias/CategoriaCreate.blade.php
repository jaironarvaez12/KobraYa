@extends('layouts.master')

@section('titulo', 'Nueva categoría')

@section('contenido')
<div class="dashboard-main-body">
    @include('mensajes.MsjExitoso')
    @include('mensajes.MsjError')
    @include('mensajes.MsjAlerta')
    @include('mensajes.MsjValidacion')

    <header class="rocco-page-heading">
        <div>
            <span class="rocco-page-heading__eyebrow">Inventario</span>
            <h1>Nueva categoría</h1>
            <p>Organiza tus productos para encontrarlos y gestionarlos con mayor facilidad.</p>
        </div>
        <a href="{{ route('categorias.index') }}" class="btn rocco-btn-secondary">
            <iconify-icon icon="solar:arrow-left-outline" aria-hidden="true"></iconify-icon>
            Volver a categorías
        </a>
    </header>

    <form method="POST" action="{{ route('categorias.store') }}" class="rocco-simple-form rocco-compact-form">
        @csrf
        <div class="rocco-simple-form__body">
            <div class="rocco-simple-form__heading">
                <span class="rocco-simple-form__step"><iconify-icon icon="solar:folder-with-files-outline" aria-hidden="true"></iconify-icon></span>
                <div>
                    <h2>Información de la categoría</h2>
                    <p>Usa un nombre breve y reconocible para el equipo.</p>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <label for="nombre_categoria" class="form-label">Nombre <span class="text-danger">*</span></label>
                    <input type="text" class="form-control @error('nombre_categoria') is-invalid @enderror"
                           id="nombre_categoria" name="nombre_categoria" value="{{ old('nombre_categoria') }}"
                           placeholder="Ej. Repuestos, alimentos o servicios" required autofocus>
                    <span class="rocco-field-help">Este nombre aparecerá en el catálogo, filtros y reportes.</span>
                    @error('nombre_categoria')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>
        <footer class="rocco-simple-form__footer">
            <a href="{{ route('categorias.index') }}" class="btn rocco-btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">
                <iconify-icon icon="solar:diskette-outline" aria-hidden="true"></iconify-icon>
                Guardar categoría
            </button>
        </footer>
    </form>
</div>
@endsection
