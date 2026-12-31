<?php

namespace App\Http\Controllers;

use App\Models\AlmacenesModel;
use App\Models\ArticulosModel;
use Illuminate\Http\Request;
use App\Models\CategoriasModel;
use App\Models\UnidadesModel;
use App\Models\Stock_AlmacenesModel;
use App\Models\Inve_MovimientosModel;
use Illuminate\Support\Facades\Auth;
use Exception;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Intervention\Image\Laravel\Facades\Image; 
use App\Http\Requests\ArticulosCreateRequest;
use App\Http\Requests\ArticulosUpdateRequest;
use App\Models\ImpuestosModel;
use App\Services\CatalogoProducto;
use App\Services\PreciosCatalogo;
use ZipArchive;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ArticulosController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, PreciosCatalogo $precios)
    {
        $tiendaId = (int) $request->session()->get('tienda_actual');
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:120'],
            'categoria' => ['nullable', 'integer', 'min:1'],
            'disponibilidad' => ['nullable', 'in:disponible,sin-disponible'],
        ]);
        $catalogo = DB::query()->fromSub(ArticulosModel::consultaCatalogo($tiendaId), 'catalogo');
        $buscar = trim($filtros['buscar'] ?? '');
        if ($buscar !== '') {
            $patron = '%'.$buscar.'%';
            $catalogo->where(function ($consulta) use ($patron) {
                $consulta->where('nombre_articulo', 'like', $patron)
                    ->orWhere('referencia', 'like', $patron)
                    ->orWhere('codigo_barra', 'like', $patron);
            });
        }
        if (! empty($filtros['categoria'])) {
            $catalogo->where('id_categoria', $filtros['categoria']);
        }
        $disponibilidad = $filtros['disponibilidad'] ?? null;
        if ($disponibilidad !== null) {
            $catalogo->where('stock_disponible', $disponibilidad === 'disponible' ? '>' : '<=', 0);
        }
        $articulos = $catalogo->orderBy('nombre_articulo')->orderBy('id_articulo')->paginate(20)->withQueryString();
        $categorias = CategoriasModel::where('id_tienda', $tiendaId)->orderBy('nombre_categoria')->get();

        $monedaCatalogo = $precios->base($tiendaId);
        $codigoPrincipal = $precios->principal($tiendaId);
        $monedaAlterna = $codigoPrincipal === 'USD' ? 'VES' : 'USD';
        $factorPrincipal = $precios->factor($monedaCatalogo, $codigoPrincipal);
        $factorAlterno = $precios->factor($monedaCatalogo, $monedaAlterna);

        return view('Articulos.Articulo', compact('articulos', 'categorias', 'filtros', 'monedaCatalogo', 'codigoPrincipal', 'monedaAlterna', 'factorPrincipal', 'factorAlterno'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(PreciosCatalogo $precios)
    {   $tiendaId = session('tienda_actual');
        $unidades=UnidadesModel::where('id_tienda', $tiendaId)->get();
        $categorias=CategoriasModel::where('id_tienda', $tiendaId)->get();
        $almacenes=AlmacenesModel::where('id_tienda', $tiendaId)->get();
        $ivas=ImpuestosModel::where('id_tienda', $tiendaId)->get();
        $monedaCatalogo = $precios->base((int) $tiendaId);
        return view('Articulos.ArticuloCreate',compact('unidades','categorias','almacenes','ivas','monedaCatalogo'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ArticulosCreateRequest $request, CatalogoProducto $catalogo, PreciosCatalogo $precios)
    {
      
       
        $articulos = $this->existencias($request);
        $FechaActual = Carbon::now()->format('Y-m-d H:i:s'); // Obtiene La fecha Actual
        $IdIva=$request->id_iva;

         $tiendaId = session('tienda_actual');

        $IdArticulo= ArticulosModel::max('id_articulo')+1;




          if ($request->hasFile('imagen'))
        {   
            $PosseDocumentos = 'SI';
        }
        else
        {
            $PosseDocumentos = 'NO';
            $NombreImagen= null;
            }
          
        try 
         {
         $destino = "images/articulos/articulo/";
             $NombreCarpeta = $IdArticulo;
             
             $Ruta = public_path($destino . $NombreCarpeta);

             if ($PosseDocumentos === 'SI' && !File::exists($Ruta)) 
             {
                 File::makeDirectory($Ruta, 0777, true);
             } 

             //prueba
             if ($PosseDocumentos === 'SI') {
                $archivo      = $request->file('imagen');      // name="imagen"
                $NombreImagen =  $IdArticulo . '.jpg';

                // Mover al destino final
                $archivo->move($Ruta, $NombreImagen);

                // Redimensionar y sobrescribir (400x400, JPG calidad 85)
                $RutaImagen = $Ruta . DIRECTORY_SEPARATOR . $NombreImagen;
                $img   = Image::read($RutaImagen)->cover(400, 400);
                $bytes = $img->encodeByExtension('jpg', quality: 85);
                File::put($RutaImagen, $bytes);
            }
 
         } 
         catch (Exception $ex) 
         {
             return back()->withError('Ocurrio Un Error al Cargar La Fotografia: ' . $ex->getMessage())->withInput();
         }
        try
        { 
             DB::transaction(function () use ($request, $FechaActual, $IdArticulo,$articulos,$tiendaId,$destino,$NombreCarpeta,$NombreImagen,$PosseDocumentos,$IdIva,$catalogo,$precios)
            {
                 $tienda = DB::table('tiendas')->where('id_tienda', $tiendaId)->lockForUpdate()->first();
                 $base = $tienda->moneda_catalogo ?: $precios->principal((int) $tiendaId);
                 if ($request->filled('moneda_precio') && $request->input('moneda_precio') !== $base) {
                     throw \Illuminate\Validation\ValidationException::withMessages(['moneda_precio' => 'La moneda base cambió. Revisa los importes y vuelve a guardar.']);
                 }
                 if (! $tienda->moneda_catalogo) {
                     DB::table('tiendas')->where('id_tienda', $tiendaId)->update(['moneda_catalogo' => $base]);
                 }
                 $clasificacion = $catalogo->resolver($request->validated(), (int) $tiendaId, (int) Auth::id());
                 $preciosEntrada = app(\App\Services\EntradaPreciosProducto::class)->normalizar($request->validated(), (int) $tiendaId);

                 $productoCreado = ArticulosModel::create([
                    'id_articulo' =>    $IdArticulo,
                    'id_tienda' =>    $tiendaId,
                    'nombre_articulo' =>strtoupper($request['nombre_articulo']),
                    'descripcion_articulo' =>strtoupper($request['descripcion_articulo']),
                    ...$clasificacion,
                    'precio' => $preciosEntrada['precio'],
                    'precio_compra' => $request['precio_compra'],
                    'estatus' => $request->boolean('activo') ? 'ACTIVO' : 'INACTIVO',
                    'activo' => $request->boolean('activo') ? 'SI' : 'NO',
                    'creado_por' => Auth::user()->id,
                    'fecha_creacion' => $FechaActual,
                    'imagen_articulo' => ($PosseDocumentos === 'SI' ) ? ($destino . $NombreCarpeta . '/' . $NombreImagen): null,
                    'codigo_barra'=> $request['codigo_barra'],
                    'referencia' => $request['referencia'],
                    'tipo_iva' => $IdIva,
                    'material' => 'SI',
                    'tipo_articulo' => $request->input('tipo_articulo', 'PRODUCTO'),
                    'web'      => $request->boolean('activo') ? 'SI' : 'NO',
                    'color' => $request['color'],
                    'tamaño' => $request['tamaño'], 
                    'tarifa_publico' => $preciosEntrada['precio_publico'],
                    'tarifa_distribuidor' => $preciosEntrada['precio_mayor'] ?: null,
                    'tarifa_cliente' => null,
               
                
                  
                ]);
                
                app(\App\Services\ProductosCompuestos::class)->guardar($productoCreado, $request->input('componentes', []));
                foreach($articulos as $articulo)
                {
                    Stock_AlmacenesModel::create([
                        'id_almacen' => $articulo->id_almacen,
                        'id_articulo' =>  $IdArticulo,
                        'stock_actual' =>  $articulo->stock,
                        'creado_por' => Auth::user()->id,
                        'fecha_creacion' => $FechaActual,
                    ]);
                }
            });
            
        }
        catch(\Illuminate\Validation\ValidationException $ex)
            {
                throw $ex;
            }
        catch(Exception $ex)
            {
                return redirect()->back()->withError('Ha Ocurrido Un Error Al Crear el Articulo '. $ex->getMessage())->withInput();
            }
        return redirect("articulos")->withSuccess('El Articulo Se Ha Creado Exitosamente');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id, PreciosCatalogo $precios)
    {
        $articulo = ArticulosModel::Articulo($id);
        $stock_almacen = Stock_AlmacenesModel::Articulo($id);
        
        $tiendaId = session('tienda_actual');
        $unidades=UnidadesModel::where('id_tienda', $tiendaId)->get();
        $categorias=CategoriasModel::where('id_tienda', $tiendaId)->get();
        $almacenes=AlmacenesModel::where('id_tienda', $tiendaId)->get();
        $ivas=ImpuestosModel::where('id_tienda', $tiendaId)->get();
        $monedaCatalogo = $precios->base((int) $tiendaId);
        return view('Articulos.ArticuloEditSimple', compact('articulo','unidades','categorias','almacenes','stock_almacen','ivas','monedaCatalogo'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ArticulosUpdateRequest $request, $id_articulo, CatalogoProducto $catalogo)
    {
         $actual = ArticulosModel::where('id_tienda', session('tienda_actual'))->findOrFail($id_articulo);
         $articulos = $this->existencias($request, $actual->tipo_articulo);
         $NombreImagen = null;
         $IdIva=$request->id_iva;
          if ($request->hasFile('imagen'))
        {   
            $PosseDocumentos = 'SI';
        }
        else
        {
            $PosseDocumentos = 'NO';
            }
        try 
         {
         $destino = "images/articulos/articulo/";
             $NombreCarpeta = $id_articulo;
             
             $Ruta = public_path($destino . $NombreCarpeta);

             if ($PosseDocumentos === 'SI' && !File::exists($Ruta)) 
             {
                 File::makeDirectory($Ruta, 0777, true);
             } 

             //prueba
             if ($PosseDocumentos === 'SI') {
                $archivo      = $request->file('imagen');      // name="imagen"
                $NombreImagen = $id_articulo . '.jpg';

                // Mover al destino final
                $archivo->move($Ruta, $NombreImagen);

                // Redimensionar y sobrescribir (400x400, JPG calidad 85)
                $RutaImagen = $Ruta . DIRECTORY_SEPARATOR . $NombreImagen;
                $img   = Image::read($RutaImagen)->cover(400, 400);
                $bytes = $img->encodeByExtension('jpg', quality: 85);
                File::put($RutaImagen, $bytes);
            }
 
         } 
         catch (Exception $ex) 
         {
             return back()->withError('Ocurrio Un Error al Cargar La Fotografia: ' . $ex->getMessage())->withInput();
         }
        $FechaActual = Carbon::now()->format('Y-m-d H:i:s'); // Obtiene La fecha Actual
       try
         {
         DB::transaction(function () use ($request, $id_articulo, $catalogo, $IdIva, $PosseDocumentos, $NombreImagen, $destino, $NombreCarpeta, $articulos, $FechaActual) {
         DB::table('tiendas')->where('id_tienda',session('tienda_actual'))->lockForUpdate()->first();
         $monedaActual = app(PreciosCatalogo::class)->base((int)session('tienda_actual'));
         if ($request->filled('moneda_precio') && $request->input('moneda_precio') !== $monedaActual) {
             throw \Illuminate\Validation\ValidationException::withMessages(['moneda_precio'=>'La moneda del negocio cambió. Recarga el formulario antes de guardar los precios.']);
         }
         $articulo = ArticulosModel::where('id_tienda', session('tienda_actual'))->findOrFail($id_articulo);
         if ($request->input('tipo_articulo', $articulo->tipo_articulo) !== 'PRODUCTO' && $articulo->tipo_articulo === 'PRODUCTO'
             && Stock_AlmacenesModel::where('id_articulo', $id_articulo)->where('stock_actual', '!=', 0)->exists()) {
             throw \Illuminate\Validation\ValidationException::withMessages(['tipo_articulo' => 'Ajusta las existencias a cero antes de convertir este producto en servicio o kit.']);
         }

         $preciosEntrada = app(\App\Services\EntradaPreciosProducto::class)->normalizar($request->validated(), (int) session('tienda_actual'));
         $datos = [
            'nombre_articulo'     => strtoupper($request->input('nombre_articulo')),
            'descripcion_articulo'=> strtoupper($request->input('descripcion_articulo')),
            ...$catalogo->resolver($request->validated(), (int) session('tienda_actual'), (int) Auth::id()),
            'precio'              => $preciosEntrada['precio'],
            'precio_compra'       => $request->input('precio_compra'),
            'codigo_barra'        => $request->input('codigo_barra'),
            'referencia'          => $request->input('referencia'),
            'tipo_iva'            => $IdIva,
            'estatus'             => $request->boolean('activo') ? 'ACTIVO' : 'INACTIVO',
            'activo'              => $request->boolean('activo') ? 'SI' : 'NO',
            'material'            => 'SI',
            'tipo_articulo'       => $request->input('tipo_articulo', $articulo->tipo_articulo),
            'web'                 => $request->boolean('activo') ? 'SI' : 'NO',
            'color'               => $request->input('color'),
            'tamaño'              => $request->input('tamaño'),
            'tarifa_publico'      => $preciosEntrada['precio_publico'],
            'tarifa_distribuidor' => $preciosEntrada['precio_mayor'] ?: null,
            'tarifa_cliente'      => null,
        ];

        // solo si SÍ posee documentos (y tienes el nombre de la imagen) seteas la imagen
        if ($PosseDocumentos === 'SI' && !empty($NombreImagen)) {
            $datos['imagen_articulo'] = $destino . $NombreCarpeta . '/' . $NombreImagen;
        }

        $articulo->fill($datos);
        $articulo->save();
        app(\App\Services\ProductosCompuestos::class)->guardar($articulo, $request->input('componentes', []));


            if ($articulos) {
                DB::transaction(function () use ($articulos, $FechaActual, $id_articulo) {
                    foreach ($articulos as $articulo) {

                        // Bloqueo pesimista por (artículo, almacén)
                        $existing = Stock_AlmacenesModel::where('id_articulo', $id_articulo)
                            ->where('id_almacen', $articulo->id_almacen)
                            ->lockForUpdate()
                            ->first();
                     
                        if (!$existing) {
                            // No había stock: crear movimiento (entrada total) y luego crear el stock
                          $IdMovimiento = Inve_MovimientosModel::max('id_movimiento') + 1;

                            Inve_MovimientosModel::create([
                                'id_movimiento' => $IdMovimiento, // quítalo si tu PK es autoincremental
                                'id_articulo'   => $id_articulo,
                                'cantidad'      => $articulo->stock,
                                'id_almacen'    => $articulo->id_almacen,
                                'origen'        => $id_articulo,
                                'tipo'          => 'ART',
                                'entrada'       => $articulo->stock,
                                'salida'        => 0,
                                'fecha'         => $FechaActual,
                                'estatus'       => 'PROCESADO',
                            ]);

                            Stock_AlmacenesModel::create([
                                'id_almacen'     => $articulo->id_almacen,
                                'id_articulo'    => $id_articulo,
                                'stock_actual'   => $articulo->stock,
                                'creado_por'     => Auth::id(),
                                'fecha_creacion' => $FechaActual,
                            ]);
                        } else {
                            // Ya había stock: si el nuevo stock es distinto al actual -> crear movimiento y actualizar
                            $stockActual = round((float) $existing->stock_actual, 4);
                            $stockNuevo = round((float) $articulo->stock, 4);
                          
                            if ($stockNuevo !== $stockActual) {
                             $StockFinal=$stockNuevo- $stockActual;
                                $IdMovimiento = Inve_MovimientosModel::max('id_movimiento') + 1;

                                Inve_MovimientosModel::create([
                                    'id_movimiento' => $IdMovimiento, // quítalo si tu PK es autoincremental
                                    'id_articulo'   => $id_articulo,
                                    'cantidad'      =>  $StockFinal,     // cantidad movida
                                    'id_almacen'    => $articulo->id_almacen,
                                    'origen'        => $id_articulo,
                                    'tipo'          => 'ART',
                                    'entrada'       =>  $StockFinal,
                                    'salida'        => 0,
                                    'fecha'         => $FechaActual,
                                    'estatus'       => 'PROCESADO',
                                ]);

                                // Actualiza usando query builder para evitar el WHERE id = null
                                Stock_AlmacenesModel::where('id_articulo', $id_articulo)
                                    ->where('id_almacen', $articulo->id_almacen)
                                    ->update([
                                        'stock_actual' =>  $stockNuevo,
                                        'updated_at'   => now(), // solo si la tabla lo tiene
                                    ]);
                            }
                            // Si son iguales, no hace nada (ni movimiento ni actualización)
                        }
                    }
                });
            }
         });
        }
        catch(\Illuminate\Validation\ValidationException $ex) { throw $ex; }
        catch(Exception $ex)
            {
                return redirect()->back()->withError('Ha Ocurrido Un Error Al Actualizar El Articulo '.$ex->getMessage())->withInput();
            }

        return redirect()->route('articulos.edit',$id_articulo)->withSuccess('El Articulo Se Ha Actualizado Exitosamente');
    }

    private function existencias(ArticulosCreateRequest $request, string $tipoPredeterminado = 'PRODUCTO'): array
    {
        if ($request->input('tipo_articulo', $tipoPredeterminado) !== 'PRODUCTO') {
            return [];
        }
        $filas = json_decode($request->input('datos_articulos') ?? '[]', true);
        $datos = validator(['existencias' => $filas], [
            'existencias' => ['present', 'array', 'list'],
            'existencias.*.id_almacen' => ['required', 'integer', 'min:1', 'distinct'],
            'existencias.*.stock' => ['required', 'numeric', 'min:0'],
        ])->validate();

        return array_map(fn (array $fila) => (object) $fila, $datos['existencias']);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
     public function obtenerPorAlmacen($id_almacen, PreciosCatalogo $precios)
    {
        // Ajusta los campos a tu esquema real
        $articulos = ArticulosModel::ArticulosAlmacen($id_almacen);
        $precios->aplicar($articulos, $precios->paraOperacion((int) session('tienda_actual')));

        return response()->json($articulos);
    }
    public function ObtenerStock($id_articulo,$id_almacen)
    {
        $kit = ArticulosModel::where('id_tienda', session('tienda_actual'))->where('tipo_articulo', 'COMPUESTO')->find($id_articulo);
        if ($kit) {
            $virtual = ArticulosModel::ArticulosAlmacen($id_almacen)->firstWhere('id_articulo', (int) $id_articulo);
            return response()->json(['id' => $kit->getKey(), 'nombre' => $kit->nombre_articulo, 'precio' => $kit->precio, 'tipo_articulo' => 'COMPUESTO', 'stock_actual' => $virtual?->stock_disponible ?? 0]);
        }
        $servicio = ArticulosModel::where('id_tienda', session('tienda_actual'))
            ->where('tipo_articulo', 'SERVICIO')->find($id_articulo);
        if ($servicio) {
            $precios = app(\App\Services\PreciosCatalogo::class);
            $precios->aplicar([$servicio], $precios->paraOperacion((int) session('tienda_actual')));
            return response()->json(['id' => $servicio->id_articulo, 'nombre' => $servicio->nombre_articulo,
                'precio' => $servicio->precio, 'tipo_articulo' => 'SERVICIO', 'stock_actual' => null]);
        }
        $articulo = Stock_AlmacenesModel::ArticuloPorId($id_articulo,$id_almacen);

        if (!$articulo) {
            return response()->json(['message' => 'Sin stock'], 404);
        }

        return response()->json($articulo);
    }



     public function HistorialArticulos($id_articulo)
    {
        $tiendaId = session('tienda_actual');
        $articuloProducto = ArticulosModel::query()->where('id_tienda', $tiendaId)->findOrFail($id_articulo);
        $articulos = Inve_MovimientosModel::HistorialArticulo($id_articulo);
        return view('Articulos.ArticuloHistorialSimple', compact('articulos', 'articuloProducto'));
    }

    public function Imprimir($id_articulo)
    {
        

      $articuloProducto = ArticulosModel::query()->where('id_tienda', session('tienda_actual'))->findOrFail($id_articulo);
      $articulos = Inve_MovimientosModel::HistorialArticulo($id_articulo);
      return view('Articulos.ArticuloMovimientosPDF', compact('articulos', 'articuloProducto'));
    
      
    }

    
    public function CargarArticulosExcell(PreciosCatalogo $precios)
    {   
       
       
        return view('Articulos.ArticuloCargarExcell', [
            'monedaCatalogo' => $precios->base((int) session('tienda_actual')),
        ]);
    }
    
    public function e(Request $request)
    {
        $request->validate([
            'zipfile' => 'required|file|mimes:zip',
        ]);

        $zipFile = $request->file('zipfile');
        $tmpPath = storage_path('app/tmp_import_zip');

        // Vaciar carpeta temporal
        File::deleteDirectory($tmpPath);
        File::makeDirectory($tmpPath, 0777, true);

        // === 1. Extraemos ZIP ===
        $zip = new ZipArchive;
        if ($zip->open($zipFile->getRealPath()) === TRUE) {
            $zip->extractTo($tmpPath);
            $zip->close();
        } else {
            return back()->withErrors(['zipfile' => 'No se pudo abrir el archivo ZIP.']);
        }

        // === 2. Buscar el archivo CSV automáticamente ===
        $csvFile = null;

        foreach (File::allFiles($tmpPath) as $f) {
            if (strtolower($f->getExtension()) === "csv") {
                $csvFile = $f->getRealPath();
                break;
            }
        }

        if (!$csvFile) {
            return back()->withErrors(['zipfile' => 'No se encontró un archivo CSV dentro del ZIP.']);
        }

        // === 3. Verificar carpeta de imágenes ===
        $imagenesPath = $tmpPath . '/imagenes';

        if (!File::exists($imagenesPath)) {
            return back()->withErrors(['zipfile' => 'El ZIP debe contener una carpeta llamada "imagenes".']);
        }

        // === 4. Leer CSV ===
        $rows = array_map(function ($line) {
            return str_getcsv($line, ';');
        }, file($csvFile));

        if (count($rows) < 2) {
            return back()->withErrors(['zipfile' => 'El CSV no contiene datos.']);
        }

        $headers = array_map('trim', $rows[0]);
        unset($rows[0]); // quitar encabezados

        $FechaActual = Carbon::now()->format('Y-m-d H:i:s');
        $tiendaId    = session('tienda_actual');
        $IdArticulo  = ArticulosModel::max('id_articulo') + 1;

        // === 5. Procesar filas ===
        try {
            DB::transaction(function () use (
                $rows, $headers, $tiendaId, $FechaActual, $imagenesPath, &$IdArticulo
            ) {

                foreach ($rows as $cols) {
                    if (count(array_filter($cols)) === 0) continue;

                    $row = array_combine($headers, $cols);

                    // Mapear columnas del Excel
                    $idUnidad    = (int)($row['ID_UNIDAD'] ?? 1);
                    $idCategoria = (int)($row['ID_CATEGORIA'] ?? 1);
                    $idIva       = (int)($row['ID_IVA'] ?? 1);

                    $nombre      = strtoupper($row['NOMBRE'] ?? '');
                    $descripcion = strtoupper($row['DESCRIPCION'] ?? '');

                    $precio       = (float) ($row['PRECIO'] ?? 0);
                    $precioCompra = (float) ($row['PRECIO_COMPRA'] ?? 0);

                    $activo       = strtoupper($row['ACTIVO'] ?? 'SI') === 'NO' ? 'NO' : 'SI';
                    $estatus      = $activo === 'SI' ? 'ACTIVO' : 'INACTIVO';

                    $stock        = (float)($row['STOCK'] ?? 0);
                    $imgNombre    = trim($row['IMG'] ?? "");

                    // === MANEJO DE LA IMAGEN ===
                    $NombreImagen = null;
                    $destinoRel   = 'images/articulos/articulo/' . $IdArticulo;
                    $destinoAbs   = public_path($destinoRel);

                    File::makeDirectory($destinoAbs, 0777, true);

                    if ($imgNombre !== "") {
                        $origen = $imagenesPath . '/' . $imgNombre;

                        if (File::exists($origen)) {
                            $NombreImagen = $IdArticulo . ".jpg";
                            $destinoImgAbs = $destinoAbs . "/" . $NombreImagen;

                            File::copy($origen, $destinoImgAbs);

                            // Redimensionar
                            $imgObj = Image::read($destinoImgAbs)->cover(400, 400);
                            File::put($destinoImgAbs, $imgObj->encodeByExtension('jpg', 85));
                        }
                    }

                    // === 6. Insertar Artículo ===
                    ArticulosModel::create([
                        'id_articulo'     => $IdArticulo,
                        'id_tienda'       => $tiendaId,
                        'nombre_articulo' => $nombre,
                        'descripcion_articulo' => $descripcion,
                        'id_categoria'    => $idCategoria,
                        'id_unidad'       => $idUnidad,
                        'precio'          => $precio,
                        'precio_compra'   => $precioCompra,
                        'estatus'         => $estatus,
                        'activo'          => $activo,
                        'creado_por'      => Auth::user()->id,
                        'fecha_creacion'  => $FechaActual,
                        'imagen_articulo' => $NombreImagen ? $destinoRel . '/' . $NombreImagen : null,
                        'codigo_barra'    => $row['CODIGO_BARRA'] ?? null,
                        'referencia'      => $row['REFERENCIA'] ?? null,
                        'tipo_iva'        => $idIva,
                        'material'        => strtoupper($row['MATERIAL'] ?? 'NO'),
                        'web'             => strtoupper($row['WEB'] ?? 'NO'),
                        'color'           => $row['COLOR'] ?? null,
                        'tamaño'          => $row['TAMANO'] ?? null,
                        'tarifa_publico'  => $row['TARIFA_PUBLICO'] ?? $precio,
                        'tarifa_distribuidor' => $row['TARIFA_DISTRIBUIDOR'] ?? 0,
                        'tarifa_cliente'  => $row['TARIFA_CLIENTE'] ?? $precio,
                    ]);

                    // === Stock por almacén ===
                    if (!empty($row['ID_ALMACEN']) && $stock > 0) {
                        Stock_AlmacenesModel::create([
                            'id_almacen' => (int)$row['ID_ALMACEN'],
                            'id_articulo' => $IdArticulo,
                            'stock_actual' => $stock,
                            'creado_por' => Auth::user()->id,
                            'fecha_creacion' => $FechaActual,
                        ]);
                    }

                    $IdArticulo++;
                }
            });

        } catch (\Exception $e) {
            return back()->withErrors(['zipfile' => 'Error importando artículos: '.$e->getMessage()]);
        }

        return redirect('articulos')->withSuccess('Artículos importados correctamente.');
    }




    public function GuardarArticulosExcell(Request $request)
{
    $request->validate([
        'zipfile' => 'required|file|mimes:zip',
    ]);

    $zipFile = $request->file('zipfile');
    $tmpPath = storage_path('app/tmp_import_zip');

    File::deleteDirectory($tmpPath);
    File::makeDirectory($tmpPath, 0777, true);

    // --- 1. Descomprimir ZIP ---
    $zip = new ZipArchive;
    if ($zip->open($zipFile->getRealPath()) === TRUE) {
        $zip->extractTo($tmpPath);
        $zip->close();
    } else {
        return back()->withErrors(['zipfile' => 'No se pudo abrir el archivo ZIP.']);
    }

    // --- 2. Buscar archivo Excel (csv/xlsx) ---
    $excelFile = null;

    foreach (File::allFiles($tmpPath) as $f) {
        $ext = strtolower($f->getExtension());
        if (in_array($ext, ['csv', 'xlsx'])) {
            $excelFile = $f->getRealPath();
            $excelExt = $ext;
            break;
        }
    }

    if (!$excelFile) {
        return back()->withErrors(['zipfile' => 'El ZIP debe contener un archivo CSV o XLSX.']);
    }

    // --- 3. Leer archivo según tipo ---
    if ($excelExt === 'csv') {

        $rows = array_map(fn($line) => str_getcsv($line, ';'), file($excelFile));
        $headers = array_map('trim', $rows[0]);
        unset($rows[0]);

    } else if ($excelExt === 'xlsx') {

        $spreadsheet = IOFactory::load($excelFile);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray();

        $headers = array_map('trim', $rows[0]);
        unset($rows[0]);
    }

    // --- 4. Carpeta de imágenes ---
    $imagenesPath = $tmpPath . '/imagenes';
    if (!File::exists($imagenesPath)) {
        return back()->withErrors(['zipfile' => 'El ZIP debe contener una carpeta llamada "imagenes".']);
    }

    // --- 5. INSERTAR ARTÍCULOS (igual a lo que ya implementamos) ---
    $FechaActual = now()->format("Y-m-d H:i:s");
    $tiendaId = session("tienda_actual");
    $IdArticulo = ArticulosModel::max('id_articulo') + 1;

    DB::transaction(function () use (
        $rows, $headers, $imagenesPath, $FechaActual, $tiendaId, &$IdArticulo
    ) {
        foreach ($rows as $cols) 
        {

                    if (count(array_filter($cols)) === 0) continue;

                    $row = array_combine($headers, $cols);

                    $nombre      = strtoupper($row["NOMBRE"] ?? "");
                    $descripcion      = strtoupper($row["DESCRIPCION"] ?? "");
                    $precio      = (float) $row["PRECIO"];
                    $categoria   = (int) $row["ID_CATEGORIA"];
                    $unidad      = (int) $row["ID_UNIDAD"];
                    $almacen     = (int) ($row["ID_ALMACEN"] ?? 0);

                    $imgNombre   = trim($row["IMG"] ?? "");

                    // === BUSCAR IMAGEN ===
                    $destinoRel = "images/articulos/articulo/" . $IdArticulo;
                    $destinoAbs = public_path($destinoRel);
                    if (!File::exists($destinoAbs)) {
                        File::makeDirectory($destinoAbs, 0777, true, true);
                    }

                    if ($imgNombre !== "") {
                        $origen = $imagenesPath . "/" . $imgNombre;

                        if (File::exists($origen)) {
                            $NombreImagen = $IdArticulo . ".jpg";
                            $rutaDestino  = $destinoAbs . "/" . $NombreImagen;

                            File::copy($origen, $rutaDestino);

                            // Redimensionar
                            $img = Image::read($rutaDestino)->cover(400, 400);
                            File::put($rutaDestino, $img->encodeByExtension("jpg", 85));

                            $imgDB = $destinoRel . "/" . $NombreImagen;
                        }
                    }

                    ArticulosModel::create([
                        'id_articulo'         => $IdArticulo,
                        'id_tienda'           => $tiendaId,

                        // Desde Excel
                        'nombre_articulo'     => strtoupper($row['NOMBRE'] ?? ''),
                        'descripcion_articulo'=> strtoupper($row['DESCRIPCION'] ?? ''),

                        'id_categoria'        => (int)($row['ID_CATEGORIA'] ?? 1),
                        'id_unidad'           => 1,

                        'precio'              => (float)($row['PRECIO'] ?? 0),
                        'precio_compra'       => (float)($row['PRECIO_COMPRA'] ?? 0),

                        // Estatus / activo
                        'estatus'             => strtoupper($row['ACTIVO'] ?? 'SI') === 'NO' ? 'INACTIVO' : 'ACTIVO',
                        'activo'              => strtoupper($row['ACTIVO'] ?? 'SI') === 'NO' ? 'NO' : 'SI',

                        // Auditoría
                        'creado_por'          => Auth::user()->id,
                        'fecha_creacion'      => $FechaActual,

                        // Imagen después de copiarla
                        'imagen_articulo'     => $imgDB ?? null,

                        // Otros campos
                        'codigo_barra'        => $row['CODIGO_BARRA'] ?? null,
                        'referencia'          => $row['REFERENCIA'] ?? null,
                        'tipo_iva'            => (int)($row['ID_IVA'] ?? 1),

                        'material'            => strtoupper($row['MATERIAL'] ?? 'NO') === 'SI' ? 'SI' : 'NO',
                        'web'                 => strtoupper($row['WEB'] ?? 'NO') === 'SI' ? 'SI' : 'NO',

                        'color'               => $row['COLOR'] ?? null,
                        'tamaño'              => $row['TAMANO'] ?? null,

                        // Tarifas
                        'tarifa_publico'      => (float)($row['TARIFA_PUBLICO'] ?? ($row['PRECIO'] ?? 0)),
                        'tarifa_distribuidor' => (float)($row['TARIFA_DISTRIBUIDOR'] ?? 0),
                        'tarifa_cliente'      => (float)($row['TARIFA_CLIENTE'] ?? ($row['PRECIO'] ?? 0)),
                    ]);

                    // === STOCK (si viene en el Excel) ===
                    if (!empty($row["STOCK"]) && $almacen > 0) {
                        Stock_AlmacenesModel::create([
                            "id_almacen" => $almacen,
                            "id_articulo" => $IdArticulo,
                            "stock_actual" => (float)$row["STOCK"],
                            "creado_por" => Auth::user()->id,
                            "fecha_creacion" => $FechaActual,
                        ]);
                    }

                    $IdArticulo++;
                }
    });

    return redirect("articulos")->withSuccess("Importación completada exitosamente.");
}


  public function ImportarArticulo(Request $request, $IdArticulo)
    {
        $tiendaId = session('tienda_actual');

        // Modelo "crudo" para revisar domox_product_id
        $articuloModel = ArticulosModel::where('id_tienda', session('tienda_actual'))->findOrFail($IdArticulo);

        if (!$articuloModel) {
            return redirect()->back()->with('error', 'No se encontró el artículo.');
        }

        // Si ya tiene ID de Domox → no lo importamos de nuevo
        if (!empty($articuloModel->domox_id_producto)) {
            return redirect()->back()->with(
                'error',
                'Este artículo ya fue importado a Domox (ID: ' . $articuloModel->domox_id_producto . ').'
            );
        }

        // Aquí sí usamos tu consulta con joins para traer todo lo que necesitas
        $articulos = ArticulosModel::ArticulosImportar($IdArticulo);
        $articulo  = $articulos->first();

        if (!$articulo) {
            return redirect()->back()->with('error', 'El artículo no cumple las condiciones para importar (estatus/web/tienda).');
        }

        $url = config('services.domox.url');
        $token = config('services.domox.token');

        if (blank($url) || blank($token)) {
            return redirect()->back()->with(
                'error',
                'La integración con Domox no está configurada.'
            );
        }

        $slug = Str::slug($articulo->nombre_articulo . '-' . $articulo->id_articulo);

        $sku = $articulo->codigo_barra
            ?? $articulo->referencia
            ?? ('ART-' . $articulo->id_articulo);

        $stock = (int) $articulo->stock; // viene de COALESCE
        $images = [];


        if (!empty($articulo->imagen_articulo)) {
            // 🔧 AJUSTA ESTO A TU RUTA REAL
            // Si en la BD tienes algo como "imagenes/articulos/1.jpg"
            $localPath = public_path($articulo->imagen_articulo);

            if (file_exists($localPath)) {
                $binary    = file_get_contents($localPath);
                $content   = base64_encode($binary);
                $filename  = basename($localPath);
                $extension = pathinfo($localPath, PATHINFO_EXTENSION) ?: 'jpg';
                $mime      = mime_content_type($localPath) ?: 'image/' . $extension;

                // URL pública para que Domox la use directamente si quiere
                $publicUrl = url($articulo->imagen_articulo);

                $images[] = [
                    'filename'  => $filename,
                    'extension' => $extension,
                    'mime'      => $mime,
                    'content'   => $content,
                    'zone'      => 'base_image',
                    'alt'       => $articulo->nombre_articulo,
                    'url'       => $publicUrl, // importante para el fallback
                ];
            } else {
                // Útil para depurar si la ruta no existe
                // logger("Imagen no encontrada en ruta: ".$localPath);
            }
        }

        $payload = [
            'token' => $token,
            'slug'  => $slug,

            'price'               => (string) $articulo->tarifa_publico,
            'special_price'       => $articulo->tarifa_cliente ?? null,
            'special_price_type'  => $articulo->tarifa_cliente ? 'fixed' : null,
            'selling_price'       => (string) $articulo->tarifa_publico,
            'sku'                 => $sku,
            'qty'                 => $stock,
            'manage_stock'        => 1,
            'in_stock'            => $stock > 0 ? 1 : 0,
            'is_active'           => ($articulo->activo === 'SI' || $articulo->activo == 1) ? 1 : 0,
            'status_stock'        => $stock > 0 ? 'disponible' : 'agotado',

            'brand' => [
                'name' => 'generic',
            ],

            'product' => [
                'name'              => $articulo->nombre_articulo,
                'short_description' => $articulo->descripcion_articulo,
                'description'       => $articulo->descripcion_articulo,
                'locale'            => 'es',
            ],

            'categories' => [
                [
                    'name'   => $articulo->categoria ?? 'General',
                    'locale' => 'es',
                ],
            ],

            'images' => $images,
        ];
//dd($images);
        try {
            $response = Http::withHeaders([
                    'Content-Type' => 'application/json',
                ])->timeout(30)->post($url, $payload);
        } catch (\Throwable $e) {
            return redirect()->back()->with(
                'error',
                'No se pudo conectar con Domox: ' . $e->getMessage()
            );
        }

        if ($response->failed()) {
            return redirect()->back()->with(
                'error',
                'Error HTTP: ' . $response->status() . ' - ' . $response->body()
            );
        }

        $data = $response->json();

        if (!($data['ok'] ?? false)) {
            return redirect()->back()->with(
                'error',
                $data['error'] ?? 'Error desconocido desde Domox'
            );
        }

        // ✅ Guardamos el ID de Domox para no duplicar en futuras importaciones
        $articuloModel->domox_id_producto = $data['product_id'];
        $articuloModel->save();

        return redirect()->back()->with(
            'success',
            'El artículo ha sido importado correctamente. ID Domox: ' . $data['product_id']
        );
    }
    
}
