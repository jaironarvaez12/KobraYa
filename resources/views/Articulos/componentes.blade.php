@php
    $opcionesKit = \App\Models\ArticulosModel::where('id_tienda', session('tienda_actual'))->where('tipo_articulo', 'PRODUCTO')->where('activo', 'SI')->orderBy('nombre_articulo')->get();
    $composicion = old('componentes', isset($articulo) ? \Illuminate\Support\Facades\DB::table('componentes_productos')->where('id_tienda', session('tienda_actual'))->where('id_compuesto', $articulo->id_articulo)->get()->map(fn($c) => ['id_articulo' => $c->id_componente, 'cantidad' => $c->cantidad])->all() : []);
@endphp
<section class="rocco-simple-form__section" data-kit-section hidden>
    <div class="rocco-simple-form__heading"><div><h2>Componentes del kit</h2><p>Un kit no tiene stock propio. Al venderlo se descuentan estas cantidades de sus componentes. Su costo se calcula con los costos de las piezas.</p></div></div>
    <div id="componentes-kit" class="d-grid gap-3">
        @foreach($composicion as $i => $c)
            <div class="row g-2" data-kit-row><div class="col-md-8"><label class="form-label" for="kit-producto-{{ $i }}">Producto</label><select id="kit-producto-{{ $i }}" name="componentes[{{ $i }}][id_articulo]" class="form-select">@foreach($opcionesKit as $op)<option value="{{ $op->id_articulo }}" data-costo="{{ $op->precio_compra }}" @selected($op->id_articulo == $c['id_articulo'])>{{ $op->nombre_articulo }}</option>@endforeach</select></div><div class="col-8 col-md-3"><label class="form-label" for="kit-cantidad-{{ $i }}">Cantidad por kit</label><input id="kit-cantidad-{{ $i }}" class="form-control" type="number" min="0.0001" step="0.0001" name="componentes[{{ $i }}][cantidad]" value="{{ $c['cantidad'] }}"></div><div class="col-4 col-md-1 d-flex align-items-end"><button type="button" class="btn btn-outline-danger" onclick="this.closest('[data-kit-row]').remove()" aria-label="Quitar componente">×</button></div></div>
        @endforeach
    </div>
    <button type="button" class="btn btn-outline-primary mt-16" id="agregar-componente">Añadir componente</button>
    <template id="kit-fila"><div class="row g-2" data-kit-row><div class="col-md-8"><label class="form-label">Producto<select data-field="id_articulo" class="form-select"><option value="">Selecciona un producto</option>@foreach($opcionesKit as $op)<option value="{{ $op->id_articulo }}" data-costo="{{ $op->precio_compra }}">{{ $op->nombre_articulo }}</option>@endforeach</select></label></div><div class="col-8 col-md-3"><label class="form-label">Cantidad por kit<input data-field="cantidad" class="form-control" type="number" min="0.0001" step="0.0001" value="1"></label></div><div class="col-4 col-md-1 d-flex align-items-end"><button type="button" class="btn btn-outline-danger" onclick="this.closest('[data-kit-row]').remove()" aria-label="Quitar componente">×</button></div></div></template>
</section>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const section=document.querySelector('[data-kit-section]'), tipo=document.querySelector('[name="tipo_articulo"]');
    let index={{ count($composicion) }};
    function costoKit(){ if(tipo.value!=='COMPUESTO')return; let total=0; section.querySelectorAll('#componentes-kit [data-kit-row]').forEach(row=>{ const select=row.querySelector('select'), cantidad=row.querySelector('input[type=number]'); total+=Number(select?.selectedOptions?.[0]?.dataset.costo||0)*Number(cantidad?.value||0); }); const campo=document.querySelector('#precio_compra');if(campo){campo.value=total.toFixed(6);campo.dispatchEvent(new Event('input',{bubbles:true}));} }
    section.addEventListener('input',costoKit);section.addEventListener('change',costoKit);section.addEventListener('click',()=>setTimeout(costoKit,0));
    function sync(){section.hidden=tipo.value!=='COMPUESTO';section.querySelectorAll('input,select').forEach(el=>{el.disabled=section.hidden;el.required=!section.hidden;});const cost=document.querySelector('#precio_compra');if(cost){cost.readOnly=!section.hidden;}}
    document.querySelector('#agregar-componente').addEventListener('click',()=>{const fragment=document.querySelector('#kit-fila').content.cloneNode(true);fragment.querySelectorAll('[data-field]').forEach(el=>{el.name='componentes['+index+']['+el.dataset.field+']';});index++;document.querySelector('#componentes-kit').append(fragment);sync();});
    tipo.addEventListener('change',()=>{sync();costoKit();});sync();costoKit();
});
</script>
@endpush
