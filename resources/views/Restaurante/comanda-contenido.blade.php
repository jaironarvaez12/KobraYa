@php
    $altas = collect($comanda->lineas)->filter(fn($l) => $l['cantidad'] > 0);
    $retiros = collect($comanda->lineas)->filter(fn($l) => $l['cantidad'] < 0);
@endphp
@foreach([['Retirar o corregir', $retiros, true], [$comanda->tipo === 'CAMBIO' ? 'Preparar estas unidades' : 'Preparar', $altas, false]] as [$titulo, $lineas, $retiro])
    @if($lineas->isNotEmpty())
        <section class="comanda-group {{ $retiro ? 'is-removal' : '' }}">
            <h3>{{ $titulo }}</h3>
            <ul class="comanda-items">
                @foreach($lineas as $linea)
                    <li><span class="comanda-quantity">{{ number_format(abs($linea['cantidad']), abs($linea['cantidad']) == floor(abs($linea['cantidad'])) ? 0 : 2, ',', '.') }}<small>{{ abs($linea['cantidad']) == 1 ? 'ud.' : 'uds.' }}</small></span>
                        <div class="comanda-product"><strong>{{ $linea['nombre'] }}</strong>
                            @if($linea['nota'])<p class="comanda-instruction">{{ $linea['nota'] }}</p>@else<p class="comanda-regular">Preparación normal</p>@endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
@endforeach
@if($comanda->nota_mesa)<section class="comanda-table-note"><h3>Indicación de la mesa</h3><p>{{ $comanda->nota_mesa }}</p></section>@endif
