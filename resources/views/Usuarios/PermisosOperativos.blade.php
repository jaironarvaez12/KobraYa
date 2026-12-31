@php
    $permisosGuardados = $usuario->permisos_operativos ?? null;
    $modo = old('modo_permisos', $permisosGuardados === null ? 'rol' : 'personalizado');
    $seleccion = (array) old('permisos_operativos', session()->hasOldInput('modo_permisos') ? [] : $permisosGuardados);
    $matriz = old('permisos_detallados', $permisosGuardados !== null && !array_is_list($permisosGuardados)
        ? $permisosGuardados : \App\Services\PermisosModulos::ampliarModulos($seleccion));
@endphp

<fieldset id="accesos-usuario" class="rocco-user-permissions m-0">
    <legend class="visually-hidden">Acceso a módulos</legend>
    <label for="modo_permisos" class="form-label">Acceso a módulos</label>
    <select name="modo_permisos" id="modo_permisos" class="form-select" aria-controls="modulos-usuario">
        <option value="rol" @selected($modo === 'rol')>Usar los permisos del rol</option>
        <option value="personalizado" @selected($modo === 'personalizado')>Elegir módulos</option>
    </select>
    <div id="modulos-usuario" class="mt-3">
        <p class="text-sm text-secondary-light mb-2">Selecciona qué puede hacer este usuario en cada módulo.</p>
        @include('Usuarios.MatrizPermisos')
    </div>
</fieldset>
<p id="acceso-administrador" class="rocco-user-permissions text-sm text-secondary-light mb-0" hidden>
    El administrador tiene acceso a todos los módulos de su empresa.
</p>

<script>
    (() => {
        const rol = document.getElementById('roles');
        const accesos = document.getElementById('accesos-usuario');
        const modo = document.getElementById('modo_permisos');
        const modulos = document.getElementById('modulos-usuario');
        const aviso = document.getElementById('acceso-administrador');

        function mostrarAccesos() {
            const esAdministrador = rol.selectedOptions[0]?.dataset.administrador === '1';
            accesos.hidden = esAdministrador;
            accesos.disabled = esAdministrador;
            aviso.hidden = !esAdministrador;
            modulos.hidden = modo.value !== 'personalizado';
        }

        rol.addEventListener('change', mostrarAccesos);
        modo.addEventListener('change', mostrarAccesos);
        mostrarAccesos();
    })();
</script>
