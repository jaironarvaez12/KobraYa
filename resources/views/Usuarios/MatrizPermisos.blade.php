<input type="hidden" name="matriz_presente" value="1">
<div class="rocco-permission-table-wrap" role="region" aria-label="Permisos por módulo" tabindex="0">
    <table class="rocco-permission-table">
        <thead><tr>
            <th scope="col">Módulo</th>
            @foreach (\App\Services\PermisosModulos::ACCIONES as $etiqueta)
                <th scope="col">{{ $etiqueta }}</th>
            @endforeach
        </tr></thead>
        <tbody>
            @foreach (\App\Services\PermisosModulos::MODULOS as $modulo => $configuracion)
                <tr>
                    <th scope="row">{{ $configuracion['nombre'] }}</th>
                    @foreach (\App\Services\PermisosModulos::ACCIONES as $accion => $etiqueta)
                        <td data-label="{{ $etiqueta }}">
                            @if (in_array($accion, $configuracion['acciones'], true))
                                <input type="checkbox" class="form-check-input rocco-permission-check"
                                    name="permisos_detallados[{{ $modulo }}][]" value="{{ $accion }}"
                                    aria-label="{{ $etiqueta }} en {{ $configuracion['nombre'] }}"
                                    @checked(in_array($accion, $matriz[$modulo] ?? [], true)) @disabled($bloqueado ?? false)>
                            @else
                                <span class="text-secondary-light" aria-label="No aplica">—</span>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<p class="rocco-permission-help">Crear, editar o eliminar también habilita la consulta del módulo.</p>
