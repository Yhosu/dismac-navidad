<?php

namespace App\Console\Commands;

use App\Interfaces\ParticipantServiceInteface;
use App\Models\Form;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class SeedTestParticipationsCommand extends Command
{
    protected $signature = 'seed:test-participations {--count=6 : Cantidad de participaciones por canal}';

    protected $description = 'Registra participaciones aleatorias de prueba para ECO y RET (POS)';

    public function handle(ParticipantServiceInteface $participantService): int
    {
        $perChannel = max(1, (int) $this->option('count'));
        $cities = ['Santa Cruz', 'Cochabamba', 'La Paz', 'El Alto', 'Tarija', 'Chuquisaca'];
        $amounts = [1800, 2500, 3400, 4800, 6200, 8900];
        $names = ['Carlos Mendoza', 'Lucía Fernández', 'Marco Rojas', 'Sofía Justiniano', 'Diego Aramayo', 'Valeria Torrico', 'Andrés Quispe', 'Camila Vaca'];

        $rows = [];

        foreach (['ECO', 'RET'] as $channel) {
            for ($i = 1; $i <= $perChannel; $i++) {
                $city = $cities[array_rand($cities)];
                $amount = $amounts[array_rand($amounts)];
                $name = $names[array_rand($names)];
                $ci = (string) random_int(5000000, 9999999);
                $controlCode = sprintf('TEST-%s-%s', $channel, strtoupper(Str::random(6)));

                $result = $participantService->registerParticipant([
                    'name' => $name,
                    'cellphone' => '7'.random_int(1000000, 9999999),
                    'ci_number' => $ci,
                    'document_type' => 'CI',
                    'business_unit' => $channel,
                    'control_code' => $controlCode,
                    'sale_type' => 'CONTADO',
                    'city' => $city,
                    'city_agency' => $city,
                    'email' => strtolower(str_replace(' ', '.', $name)).'@example.com',
                    'total_amount' => $amount,
                    'invoice_url' => 'https://www.dismac.com.bo/media/wysiwyg/factura-ejemplo.png',
                    'sale_date' => now()->toDateString(),
                    'sale_items' => [
                        [
                            'name' => 'Producto Prueba Navidad',
                            'code_brand' => 10,
                            'amount' => $amount,
                            'quantity' => 1,
                        ],
                    ],
                ]);

                $form = Form::with('prize')->where('control_code', $controlCode)->first();

                $rows[] = [
                    'Canal' => $channel,
                    'CI' => $ci,
                    'Control Code' => $controlCode,
                    'Ciudad' => $city,
                    'Monto (Bs)' => $amount,
                    'Esfera' => ($result['sphere_color'] ?? '-').' ('.($result['sphere_tier'] ?? '-').')',
                    'Premio Asignado' => $form?->prize?->name ?? 'Pendiente POS',
                ];
            }
        }

        $this->table(
            ['Canal', 'CI', 'Control Code', 'Ciudad', 'Monto (Bs)', 'Esfera', 'Premio Asignado'],
            $rows
        );

        return self::SUCCESS;
    }
}
