<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Cache;
use App\Services\TasaBcv;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('pedidos-web:liberar-reservas', function () {
    $cantidad = DB::transaction(function () {
        $pedidos = DB::table('pedidos_web')
            ->where('estado', 'PENDIENTE')
            ->where('reserva_vence_en', '<=', now())
            ->lockForUpdate()
            ->pluck('id');

        if ($pedidos->isEmpty()) {
            return 0;
        }

        DB::table('reservas_inventario')->whereIn('pedido_web_id', $pedidos)
            ->where('estado', 'ACTIVA')
            ->update(['estado' => 'VENCIDA', 'updated_at' => now()]);
        DB::table('pedidos_web')->whereIn('id', $pedidos)
            ->update(['estado' => 'EXPIRADO', 'updated_at' => now()]);

        return $pedidos->count();
    });

    $this->info("Reservas liberadas: {$cantidad}");
})->purpose('Libera reservas de inventario de pedidos web que no fueron confirmados a tiempo.');

Schedule::command('pedidos-web:liberar-reservas')->everyFiveMinutes()->withoutOverlapping();

Artisan::command('bcv:sincronizar', function (TasaBcv $bcv): int {
    try {
        $tasa = Cache::lock('sincronizar-bcv', 30)->block(2, fn () => $bcv->sincronizar());
        $this->info('Fecha valor '.$tasa->fecha_valor.' · '.$tasa->bs_por_usd.' Bs./USD');
        return 0;
    } catch (\Exception $error) {
        report($error);
        $this->error('No se pudo verificar la publicación oficial del BCV: '.$error->getMessage());
        return 1;
    }
})->purpose('Consulta el tipo de cambio USD/VES publicado por el Banco Central de Venezuela.');

Schedule::command('bcv:sincronizar')->twiceDaily(9, 19)->withoutOverlapping(5);
