<?php

namespace Tests\Feature;

use App\Services\TasaBcv;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TasaBcvTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_respects_fecha_valor_and_retains_last_rate_when_bcv_is_unavailable(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-10 23:58:00', TasaBcv::ZONA));
        $html = fn ($fecha, $precio) => '<html><body><span content="2026-11-01">Otra fecha</span>'
            .'<div id="dolar"><strong class="strong-tb">'.$precio.'</strong></div>'
            .'<div>Fecha Valor: <span content="'.$fecha.'T00:00:00-04:00">Publicación</span></div></body></html>';
        Http::fake([TasaBcv::FUENTE => Http::sequence()
            ->push($html('2026-11-10', '899,27050000'))
            ->push($html('2026-11-11', '1.001,25000000'))
            ->pushStatus(503)]);
        $bcv = app(TasaBcv::class);

        $this->artisan('bcv:sincronizar')->assertSuccessful();
        $this->artisan('bcv:sincronizar')->assertSuccessful();
        $this->assertDatabaseCount('tasas_bcv', 2);
        $this->assertSame('2026-11-10', $bcv->vigente()->fecha_valor);
        $this->assertEquals(899.2705, $bcv->vigente()->bs_por_usd);

        $this->travel(3)->minutes();
        $this->artisan('bcv:sincronizar')->assertFailed();
        $this->assertEquals(1001.25, $bcv->vigente()->bs_por_usd);
        $this->assertEquals(899.2705, $bcv->vigente('2026-11-10')->bs_por_usd);
        $this->assertNull($bcv->vigente('2026-11-09'));
        $this->assertDatabaseCount('tasas_bcv', 2);
    }
}
