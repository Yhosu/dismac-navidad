<?php

namespace App\Console\Commands;

use App\Repositories\ParticipantService;
use Illuminate\Console\Command;

class BackfillMissingFormsCommand extends Command
{
    protected $signature = 'forms:backfill-missing {--dry-run : Simula el proceso sin insertar formularios}';

    protected $description = 'Genera los formularios faltantes únicamente para ventas elegibles bloqueadas por la regla anterior de 1 participación diaria por CI';

    public function handle(ParticipantService $participantService): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $this->info($dryRun
            ? 'Modo simulación (--dry-run): buscando ventas elegibles sin formulario...'
            : 'Generando formularios faltantes para ventas elegibles...');

        $result = $participantService->backfillMissingDailyLimitForms($dryRun);

        foreach ($result['items'] as $item) {
            $this->line(sprintf(
                '  • [%s] CI: %s | %s | Cód. Control: %s | %s (Bs. %s)',
                $item['business_unit'] ?: '-',
                $item['ci_number'],
                $item['name'],
                $item['control_code'] ?: '-',
                $item['sphere'],
                number_format((float) $item['total_amount'], 2)
            ));
        }

        $actionLabel = $dryRun ? 'Por generar' : 'Generados';
        $this->info("{$actionLabel}: {$result['created']} | Omitidos: {$result['skipped']}");

        return self::SUCCESS;
    }
}
