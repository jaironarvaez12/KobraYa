<?php

namespace App\Http\Controllers;

use App\Models\PedidoWeb;
use App\Services\GestionPedidosWeb;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PedidosWebController extends Controller
{
    public function index(Request $request): View
    {
        $tiendaId = (int) $request->session()->get('tienda_actual');
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:120'],
            'estado' => ['nullable', 'in:PENDIENTE,CONFIRMADO,PREPARANDO,LISTO,DESPACHADO,EXPIRADO,CANCELADO'],
        ]);
        $estado = $filtros['estado'] ?? '';
        $buscar = trim($filtros['buscar'] ?? '');
        $pedidos = PedidoWeb::withCount('detalles')->where('id_tienda', $tiendaId)
            ->when($estado, fn ($q) => $q->where('estado', $estado))
            ->when($buscar !== '', function ($q) use ($buscar) {
                $patron = '%'.$buscar.'%';
                $q->where(fn ($sub) => $sub->where('codigo', 'like', $patron)->orWhere('cliente_nombre', 'like', $patron)->orWhere('cliente_telefono', 'like', $patron));
            })
            ->latest()->paginate(20)->withQueryString();
        return view('pedidos-web.index', compact('pedidos', 'estado', 'buscar'));
    }

    public function show(Request $request, PedidoWeb $pedidoWeb): View
    {
        $this->autorizar($request, $pedidoWeb);
        $pedidoWeb->load(['detalles', 'almacen', 'reservas']);
        return view('pedidos-web.show', compact('pedidoWeb'));
    }

    public function confirmar(Request $request, PedidoWeb $pedidoWeb, GestionPedidosWeb $gestion): RedirectResponse
    {
        $this->autorizar($request, $pedidoWeb);
        $gestion->confirmar($pedidoWeb, $request->user());
        return back()->withSuccess('Pedido confirmado. El inventario fue descontado y auditado.');
    }

    public function comprobante(Request $request, PedidoWeb $pedidoWeb): StreamedResponse
    {
        $this->autorizar($request, $pedidoWeb);
        $ruta = (string) $pedidoWeb->comprobante_path;
        $prefijo = 'comprobantes-pedidos/'.$pedidoWeb->id_tienda.'/';
        abort_unless($ruta !== '' && str_starts_with($ruta, $prefijo) && Storage::disk('local')->exists($ruta), 404);

        return Storage::disk('local')->response(
            $ruta,
            $pedidoWeb->comprobante_nombre_original ?: null,
            ['Content-Type' => $pedidoWeb->comprobante_mime ?: 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff']
        );
    }

    public function estado(Request $request, PedidoWeb $pedidoWeb): RedirectResponse
    {
        $this->autorizar($request, $pedidoWeb);
        $datos = $request->validate(['estado' => ['required', Rule::in(['PREPARANDO', 'LISTO', 'DESPACHADO'])]]);
        $transiciones = ['CONFIRMADO' => ['PREPARANDO'], 'PREPARANDO' => ['LISTO'], 'LISTO' => ['DESPACHADO']];
        abort_unless(in_array($datos['estado'], $transiciones[$pedidoWeb->estado] ?? [], true), 422, 'La transición de estado no es válida.');
        $pedidoWeb->update(['estado' => $datos['estado'], 'gestionado_por' => $request->user()->id]);
        return back()->withSuccess('Estado del pedido actualizado.');
    }

    public function cancelar(Request $request, PedidoWeb $pedidoWeb, GestionPedidosWeb $gestion): RedirectResponse
    {
        $this->autorizar($request, $pedidoWeb);
        $gestion->cancelar($pedidoWeb, $request->user());
        return back()->withSuccess('Pedido cancelado y reserva liberada.');
    }

    private function autorizar(Request $request, PedidoWeb $pedido): void
    {
        abort_unless($pedido->id_tienda === (int) $request->session()->get('tienda_actual'), 404);
    }
}
