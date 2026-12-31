<div class="modal fade" id="modalSeleccionCaja" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content radius-16 border-0 shadow-lg rocco-open-shift">
      <div class="modal-header border-0 pb-0">
        <div>
          <span class="rocco-eyebrow">PUNTO DE VENTA</span>
          <h5 class="modal-title mb-1">Iniciar turno de venta</h5>
          <p class="text-secondary-light text-sm mb-0">Abre el turno para registrar correctamente cobros y cierres.</p>
        </div>
      </div>
      <div class="modal-body">
        @if($cajas->count() === 1)
          <div class="rounded-3 border p-3 mb-3 bg-base d-flex align-items-center gap-3">
            <span class="w-44-px h-44-px rounded-circle bg-primary-50 text-primary-600 d-grid place-items-center"><i class="ri-store-2-line text-xl"></i></span>
            <div><small class="text-secondary-light d-block">Caja asignada</small><strong>{{ $cajas->first()->nombre_caja ?? 'Caja principal' }}</strong></div>
          </div>
        @endif
        <div class="mb-3 {{ $cajas->count() === 1 ? 'visually-hidden' : '' }}">
          <label for="select_caja" class="form-label">Caja de venta</label>
          <select id="select_caja" class="form-select" @disabled($cajas->isEmpty())>
            @forelse($cajas as $caja)
              <option value="{{ $caja->id_caja }}">
                {{ $caja->nombre_caja ?? 'Caja' }}
              </option>
            @empty
              <option value="">No hay cajas configuradas</option>
            @endforelse
          </select>
        </div>
        <div id="cajaAlert" class="alert alert-danger d-none mb-0"></div>
        <details class="mt-3"><summary class="text-sm">Fondo inicial (opcional)</summary><label for="fondo-inicial" class="form-label mt-3">Efectivo inicial en la moneda principal</label><input id="fondo-inicial" class="form-control" type="number" min="0" step="0.01" placeholder="Usar el fondo del último cierre"><small class="text-secondary-light">Puedes comenzar sin efectivo. El fondo que dejaste en el cierre anterior se conserva por moneda; completa este campo solo para cambiar el fondo de la moneda principal.</small></details>
      </div>
      <div class="modal-footer border-0 pt-0">
        @if($cajas->isEmpty())
          <a href="{{ route('cajas.create') }}" class="btn btn-outline-primary">Configurar una caja</a>
        @endif
        <button id="btnAbrirCaja" type="button" class="btn btn-primary text-white fw-semibold px-24" @disabled($cajas->isEmpty())>
          <i class="ri-play-circle-line me-1"></i> Iniciar turno
        </button>
      </div>
    </div>
  </div>
</div>
