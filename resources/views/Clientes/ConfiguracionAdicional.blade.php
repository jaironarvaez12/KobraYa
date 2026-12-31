<details class="mt-4" @if($errors->hasAny(['id_agente', 'id_serie', 'regimen', 'excepcion', 'retencion'])) open @endif>
    <summary class="fw-semibold mb-2">Configuración adicional</summary>
    <div class="row g-3">
        <div class="col-md-6">
            @php($agenteActual = old('id_agente', $cliente->id_agente))
            <label for="id_agente" class="form-label">Agente</label>
            <select id="id_agente" name="id_agente" class="form-select">
                <option value="0">Sin agente</option>
                @if ($agenteActual && !$agentes->contains('id', $agenteActual))
                    <option value="{{ $agenteActual }}" disabled selected>Agente anterior</option>
                @endif
                @foreach ($agentes as $agente)
                    <option value="{{ $agente->id }}" @selected($agenteActual == $agente->id)>{{ $agente->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6">
            @php($serie = old('id_serie', $cliente->id_serie))
            <label for="id_serie" class="form-label">Serie</label>
            <select id="id_serie" name="id_serie" class="form-select">
                <option value="">Sin serie</option>
                @if ($serie && !in_array($serie, ['A', 'R', 'S'], true))
                    <option value="{{ $serie }}" selected>{{ $serie }}</option>
                @endif
                @foreach (['A' => 'General', 'R' => 'Rectificativas', 'S' => 'Simplificadas'] as $codigo => $etiqueta)
                    <option value="{{ $codigo }}" @selected($serie === $codigo)>{{ $etiqueta }}</option>
                @endforeach
            </select>
        </div>
        @foreach (['regimen' => 'Régimen fiscal', 'excepcion' => 'Excepción de IVA', 'retencion' => 'Retención'] as $campo => $etiqueta)
            <div class="col-md-4">
                <label for="{{ $campo }}" class="form-label">{{ $etiqueta }}</label>
                <input type="text" id="{{ $campo }}" name="{{ $campo }}" class="form-control"
                    maxlength="250" value="{{ old($campo, $cliente->{$campo}) }}">
            </div>
        @endforeach
    </div>
</details>
