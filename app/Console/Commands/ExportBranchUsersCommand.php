<?php

namespace App\Console\Commands;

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
        $branches = [
            ['city' => 'Nacional', 'branch' => 'Central Dismac Ecommerce', 'channel' => 'ECOMMERCE', 'address' => 'Central Dismac', 'email' => 'ecommerce@dismac.com.bo', 'password' => 'password'],
            ['city' => 'Santa Cruz', 'branch' => 'Parque Industrial – Mz. 14 showroom', 'channel' => 'RETAIL', 'address' => 'Av. Principal Parque Industrial S/N Mz. 14, Santa Cruz', 'email' => 'parque.industrial@dismac.com.bo', 'password' => 'password'],
            ['city' => 'Santa Cruz', 'branch' => 'La Ramada – Av. Isabel la Católica', 'channel' => 'RETAIL', 'address' => 'Isabel La Católica esq. Chiriguano Zona La Ramada S/N, Santa Cruz', 'email' => 'la.ramada@dismac.com.bo', 'password' => 'password'],
            ['city' => 'Santa Cruz', 'branch' => 'Pampa de la Isla – Av. Virgen de Cotoca', 'channel' => 'RETAIL', 'address' => 'Av. Virgen de Cotoca S/N Zona Pampa de la Isla, Santa Cruz', 'email' => 'pampa.isla@dismac.com.bo', 'password' => 'password'],
            ['city' => 'Santa Cruz', 'branch' => 'Villa 1ero de Mayo – Av. Principal', 'channel' => 'RETAIL', 'address' => 'Av. Principal N° 2, Zona Villa 1ro. De mayo, Santa Cruz', 'email' => 'villa.1mayo@dismac.com.bo', 'password' => 'password'],
            ['city' => 'Santa Cruz', 'branch' => '2do Anillo NORTE - Av. Cristóbal de Mendoza #1055', 'channel' => 'RETAIL', 'address' => 'Av. Cristobal de Mendoza N° 1055 2° Anillo, Santa Cruz', 'email' => '2do.anillo.norte@dismac.com.bo', 'password' => 'password'],
            ['city' => 'Santa Cruz', 'branch' => '2do Anillo SUR – Av. El Trompillo #554', 'channel' => 'RETAIL', 'address' => 'Av. Trompillo N° 554, Barrio Santa Rosa, Santa Cruz', 'email' => '2do.anillo.sur@dismac.com.bo', 'password' => 'password'],
            ['city' => 'Santa Cruz', 'branch' => 'Plan 3000 – Av. Paurito #6005', 'channel' => 'RETAIL', 'address' => 'Av. Paurito N° 6005, Zona Plan 3000, Santa Cruz', 'email' => 'plan.3000@dismac.com.bo', 'password' => 'password'],
            ['city' => 'Santa Cruz', 'branch' => '5to Anillo NORTE – Av. Cristo Redentor #5180', 'channel' => 'RETAIL', 'address' => 'Av. Cristo Redentor, Nro. S/N, B/ Villa Luz, Entre 5to y 6to anillo, Santa Cruz', 'email' => '5to.anillo.norte@dismac.com.bo', 'password' => 'password'],
            ['city' => 'Santa Cruz', 'branch' => '5to Anillo SUR – Av. Santos Dumont (Rotonda)', 'channel' => 'RETAIL', 'address' => 'Av. Santos Dumont / 5to. Anillo, Santa Cruz', 'email' => '5to.anillo.sur@dismac.com.bo', 'password' => 'password'],
            ['city' => 'Santa Cruz', 'branch' => 'Av. Doble vía ente 5to y 6to anillo', 'channel' => 'RETAIL', 'address' => 'Av. Doble vía ente 5to y 6to anillo, Santa Cruz', 'email' => 'doble.via@dismac.com.bo', 'password' => 'password'],
            ['city' => 'Santa Cruz', 'branch' => 'SCZ - ISABEL LA CATOLICA No.2', 'channel' => 'RETAIL', 'address' => 'Calle Isabel la Católica No. 202, zona Ramada, Santa Cruz', 'email' => 'isabel.catolica2@dismac.com.bo', 'password' => 'password'],
            ['city' => 'Santa Cruz', 'branch' => 'Av. República Nro 3135 (El Torno)', 'channel' => 'RETAIL', 'address' => 'Av. República Nro 3135, El Torno, Santa Cruz', 'email' => 'el.torno@dismac.com.bo', 'password' => 'password'],
            ['city' => 'Montero', 'branch' => 'MONTERO HIPERMAXI', 'channel' => 'RETAIL', 'address' => 'Av. Circunvalacion, Montero, Santa Cruz', 'email' => 'montero.hipermaxi@dismac.com.bo', 'password' => 'password'],
            ['city' => 'Cochabamba', 'branch' => 'AV. AYACUCHO #469', 'channel' => 'RETAIL', 'address' => 'Av. Ayacucho 469 Esq. México, Cochabamba', 'email' => 'ayacucho.cba@dismac.com.bo', 'password' => 'password'],
            ['city' => 'Cochabamba', 'branch' => 'QUILLACOLLO', 'channel' => 'RETAIL', 'address' => 'Av. Blanco Galindo - Torre Ágreda (Acera Norte), entre Av. Antofagasta y C. Tocopilla, Cochabamba', 'email' => 'quillacollo@dismac.com.bo', 'password' => 'password'],
            ['city' => 'Cochabamba', 'branch' => 'AV.AMERICA #459', 'channel' => 'RETAIL', 'address' => 'Av.America #459 Torre MONTREAL, Local 2 y 3, Cochabamba', 'email' => 'america.cba@dismac.com.bo', 'password' => 'password'],
            ['city' => 'Cochabamba', 'branch' => 'SACABA', 'channel' => 'RETAIL', 'address' => 'Av. Barrientos esq. Av. Monseñor Alcocer #022, Cochabamba', 'email' => 'sacaba@dismac.com.bo', 'password' => 'password'],
            ['city' => 'La Paz', 'branch' => 'ELOY SALMON 1053', 'channel' => 'RETAIL', 'address' => 'C./ Eloy Salmon No. 1053, Zona Gran Poder, La Paz', 'email' => 'eloy.salmon@dismac.com.bo', 'password' => 'password'],
            ['city' => 'La Paz', 'branch' => 'CALACOTO', 'channel' => 'RETAIL', 'address' => 'Av. Ballivian entre Calle 12 y 13, Calacoto, La Paz', 'email' => 'calacoto@dismac.com.bo', 'password' => 'password'],
            ['city' => 'La Paz', 'branch' => 'SOCABAYA', 'channel' => 'RETAIL', 'address' => 'CALLE: SOCABAYA EDIF. TORRE CENTRO N° 78 P/BAJA, La Paz', 'email' => 'socabaya@dismac.com.bo', 'password' => 'password'],
            ['city' => 'El Alto', 'branch' => 'EL ALTO 4', 'channel' => 'RETAIL', 'address' => 'Calle 5 Villa Dolores, Esquina Francisco Carvajal, frente al hotel Espectacular, La Paz', 'email' => 'el.alto4@dismac.com.bo', 'password' => 'password'],
            ['city' => 'El Alto', 'branch' => 'EL ALTO MULTICINE', 'channel' => 'RETAIL', 'address' => 'Av. Juan Pablo II, Multicine Piso 1, Local 6, La Paz', 'email' => 'el.alto.multicine@dismac.com.bo', 'password' => 'password'],
            ['city' => 'El Alto', 'branch' => 'EL ALTO SATELITE', 'channel' => 'RETAIL', 'address' => 'Av. Satélite Nro. 656, Zona el Alto entre Av. Diego Portugal y Av. Ballivian Otero, La Paz', 'email' => 'el.alto.satelite@dismac.com.bo', 'password' => 'password'],
            ['city' => 'El Alto', 'branch' => 'Villa Adela', 'channel' => 'RETAIL', 'address' => 'Av. Ladislao Cabrera No. 11 (Carretera a Viacha), Zona Villa Bolívar Municipal - Cruce a Villa Adela, La Paz', 'email' => 'villa.adela@dismac.com.bo', 'password' => 'password'],
            ['city' => 'Chuquisaca', 'branch' => 'SUCRE C/ RAVELO #136', 'channel' => 'RETAIL', 'address' => 'Calle Ravelo #136 zona Casco Viejo, entre Junín y Loa, Chuquisaca', 'email' => 'sucre.ravelo@dismac.com.bo', 'password' => 'password'],
            ['city' => 'Tarija', 'branch' => 'TARIJA', 'channel' => 'RETAIL', 'address' => 'Calle Sucre, Nro S/N Zona Central, Esquina Avaroa y Alejandro del Carpio, Tarija', 'email' => 'tarija@dismac.com.bo', 'password' => 'password'],
        ];

        $formatRow = fn (array $row) => [
            'Ciudad' => $row['city'],
            'Sucursal' => $row['branch'],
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
