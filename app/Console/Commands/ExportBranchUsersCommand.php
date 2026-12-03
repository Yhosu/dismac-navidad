<?php

namespace App\Console\Commands;

use Database\Seeders\PrizeAndBranchSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use OpenSpout\Common\Entity\Style\Style;
use Rap2hpoutre\FastExcel\FastExcel;
use Rap2hpoutre\FastExcel\SheetCollection;

class ExportBranchUsersCommand extends Command
{
    protected $signature = 'export:branch-users {--path= : Ruta de salida del archivo Excel}';

    protected $description = 'Genera un Excel con los usuarios y contraseñas de las sucursales agrupados por ciudad';

    public function handle(): int
    {
        $branches = collect([[
            'city' => 'Nacional',
            'branch' => 'Central Dismac Ecommerce',
            'user_name' => 'Central Dismac Ecommerce',
            'channel' => 'ECOMMERCE',
            'address' => 'Central Dismac',
            'email' => 'ecommerce@dismac.com.bo',
            'password' => 'Dmc#9E4kW2',
        ]])->concat(
            collect(PrizeAndBranchSeeder::getRetailBranchesData())->map(fn (array $row) => [
                'city' => $row['city'],
                'branch' => $row['name'],
                'user_name' => $row['user_name'],
                'channel' => 'RETAIL',
                'address' => $row['address'],
                'email' => trim($row['email']),
                'password' => $row['password'],
            ])
        );

        $formatRow = fn (array $row) => [
            'Ciudad' => $row['city'],
            'Sucursal' => $row['branch'],
            'Encargado / Nombre' => $row['user_name'],
            'Canal' => $row['channel'],
            'Dirección' => $row['address'],
            'Correo / Usuario' => $row['email'],
            'Contraseña' => $row['password'],
            'Rol' => 'subadmin',
        ];

        $collection = collect($branches);
        $sheets = ['Todas las Ciudades' => $collection->map($formatRow)];

        foreach ($collection->groupBy('city') as $city => $items) {
            $sheets[$city] = $items->map($formatRow)->values();
        }

        $outputPath = $this->option('path') ?: storage_path('app/reports/usuarios_sucursales_dismac.xlsx');
        File::ensureDirectoryExists(dirname($outputPath));

        $headerStyle = (new Style)->setFontBold()->setBackgroundColor('E2E8F0');
        (new FastExcel(new SheetCollection($sheets)))
            ->headerStyle($headerStyle)
            ->export($outputPath);

        $this->info("Excel generado en: {$outputPath}");

        return self::SUCCESS;
    }
}
