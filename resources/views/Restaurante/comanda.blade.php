<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $comanda->codigo() }} · {{ $comanda->mesa }}</title>
<link rel="stylesheet" href="{{ asset('assets/css/comandas.css') }}?v={{ filemtime(public_path('assets/css/comandas.css')) }}">
</head><body class="comanda-preview">
@php($estados = ['PENDIENTE'=>'Pendiente','PREPARANDO'=>'En preparación','LISTA'=>'Lista para servir','ENTREGADA'=>'Entregada','ANULADA'=>'Anulada'])
<header class="comanda-preview-toolbar"><div><span>Restaurante</span><strong>Comanda de cocina</strong></div><nav aria-label="Acciones de comanda"><a href="{{ route('restaurante.cocina') }}">Volver a cocina</a><button type="button" onclick="window.print()">Imprimir comanda</button></nav></header>
<main class="comanda-paper">
    <div class="comanda-paper-brand"><strong>{{ $tienda->nombre }}</strong><span>{{ $comanda->codigo() }}</span></div>
    <div class="comanda-paper-heading"><div><small>{{ $comanda->zona }}</small><h1>{{ $comanda->mesa }}</h1></div><span class="comanda-paper-state">{{ $estados[$comanda->estado] }}</span></div>
    <div class="comanda-paper-meta"><div><span>Enviada</span><strong>{{ $comanda->created_at->timezone('America/Caracas')->format('d/m/Y · H:i') }}</strong></div><div><span>Atendido por</span><strong>{{ $comanda->creador?->name }}</strong></div></div>
    @include('Restaurante.comanda-tipo')
    @include('Restaurante.comanda-contenido')
    <footer class="comanda-paper-footer">{{ $comanda->codigo() }} · {{ $comanda->mesa }}<small>Comanda interna · No es factura</small></footer>
</main></body></html>
