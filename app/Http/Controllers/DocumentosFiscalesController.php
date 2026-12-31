<?php

namespace App\Http\Controllers;

use App\Models\DocumentoFiscal;
use App\Models\FacturasModel;
use App\Models\IntegracionFiscal;
use App\Services\Fiscal\GestorDocumentosFiscales;
use Illuminate\Http\Request;
use Throwable;

class DocumentosFiscalesController extends Controller
{
    public function preparar(Request $request, FacturasModel $factura, GestorDocumentosFiscales $gestor)
    {
        $datos = $request->validate(['integracion_fiscal_id' => ['required', 'integer']]);
        $integracion = IntegracionFiscal::where('id_tienda', session('tienda_actual'))
            ->findOrFail($datos['integracion_fiscal_id']);
        $documento = $gestor->preparar($factura, $integracion);

        return redirect()->route('facturacion-digital.documentos.show', $documento)
            ->withSuccess('Documento preparado. Revisa el resumen antes de emitirlo.');
    }

    public function show(DocumentoFiscal $documentoFiscal)
    {
        $this->autorizarTienda($documentoFiscal);
        $documentoFiscal->load('integracion.proveedor', 'eventos');

        return view('facturacion-digital.show', ['documento' => $documentoFiscal]);
    }

    public function emitir(DocumentoFiscal $documentoFiscal, GestorDocumentosFiscales $gestor)
    {
        $this->autorizarTienda($documentoFiscal);
        try {
            $resultado = $gestor->emitir($documentoFiscal);

            if ($resultado->estado === DocumentoFiscal::EMITIDA) {
                return back()->withSuccess('El proveedor confirmó la emisión fiscal.');
            }
            if ($resultado->estado === DocumentoFiscal::PENDIENTE_CONFIRMACION) {
                return back()->withSuccess('El proveedor aceptó la solicitud y todavía debe confirmar el número fiscal.');
            }

            return back()->withErrors(['emision' => 'El documento quedó en '.strtolower(str_replace('_', ' ', $resultado->estado)).'. Puede revisarse y reintentarse sin duplicarlo.']);
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['emision' => 'No fue posible completar la emisión. El documento quedó en contingencia y puede reintentarse sin duplicarlo.']);
        }
    }

    private function autorizarTienda(DocumentoFiscal $documento): void
    {
        abort_unless((int) $documento->id_tienda === (int) session('tienda_actual'), 404);
    }
}
