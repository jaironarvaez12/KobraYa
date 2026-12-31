<?php
namespace App\Console\Commands;
use App\Services\MonedaDelNegocio;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
class UnificarMonedaCatalogo extends Command
{
    protected $signature = 'monedas:unificar-catalogo {--aplicar : Convierte con respaldo por artículo} {--tienda= : Limita a una sucursal}';
    protected $description = 'Alinea la moneda del catálogo con la principal ya configurada; por defecto solo muestra el diagnóstico.';
    public function handle(MonedaDelNegocio $servicio): int
    {
        $filas=DB::table('tiendas as t')->join('monedas as m','m.id_tienda','=','t.id_tienda')->where('m.es_principal',true)->where('m.activo','SI')
            ->where(fn($q)=>$q->whereNull('t.moneda_catalogo')->orWhereColumn('t.moneda_catalogo','!=','m.abreviatura_moneda'))
            ->when($this->option('tienda'),fn($q)=>$q->where('t.id_tienda',(int)$this->option('tienda')))->orderBy('t.id_tienda')->get(['t.id_tienda','t.moneda_catalogo','m.abreviatura_moneda']);
        $errores=0;
        foreach($filas as $f) {
            $this->line('Sucursal '.$f->id_tienda.': '.($f->moneda_catalogo ?? 'sin base').' → '.$f->abreviatura_moneda);
            if($this->option('aplicar')) try {
                $id=$servicio->establecer((int)$f->id_tienda,$f->abreviatura_moneda);
                $this->info('Conversión realizada; respaldo #'.($id ?? 'no necesario (sin productos)').'.');
            } catch(\Throwable $e) { $errores++; $this->error($e instanceof \Illuminate\Validation\ValidationException ? implode(' ',collect($e->errors())->flatten()->all()) : $e->getMessage()); }
        }
        if(!$this->option('aplicar')) $this->info('Diagnóstico. No se modificaron importes.');
        if($filas->isEmpty()) $this->info('Las monedas ya están alineadas.');
        return $errores ? 1 : 0;
    }
}
