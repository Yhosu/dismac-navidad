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
            ['city' => 'Nacional', 'branch' => 'Central Dismac Ecommerce', 'user_name' => 'Central Dismac Ecommerce', 'channel' => 'ECOMMERCE', 'address' => 'Central Dismac', 'email' => 'ecommerce@dismac.com.bo', 'password' => 'password'],
            ['city' => 'Santa Cruz', 'branch' => 'Parque Industrial – Mz. 14 showroom', 'user_name' => 'Lukas Azogue', 'channel' => 'RETAIL', 'address' => 'Av. Principal Parque Industrial S/N Mz. 14, Santa Cruz', 'email' => 'Lukas.matheo10@gmail.com', 'password' => 'password'],
            ['city' => 'Santa Cruz', 'branch' => 'La Ramada – Av. Isabel la Católica', 'user_name' => 'Maite Rojas Burgos', 'channel' => 'RETAIL', 'address' => 'Isabel La Católica esq. Chiriguano Zona La Ramada S/N, Santa Cruz', 'email' => 'maiterojasburgos83@gmail.com', 'password' => 'password'],
            ['city' => 'Santa Cruz', 'branch' => 'Pampa de la Isla – Av. Virgen de Cotoca', 'user_name' => 'Matias Quispe Perrogon', 'channel' => 'RETAIL', 'address' => 'Av. Virgen de Cotoca S/N Zona Pampa de la Isla, Santa Cruz', 'email' => 'matiasquispeperrogon@gamil.com', 'password' => 'password'],
            ['city' => 'Santa Cruz', 'branch' => 'Villa 1ero de Mayo – Av. Principal', 'user_name' => 'Mariana Quiroga', 'channel' => 'RETAIL', 'address' => 'Av. Principal N° 2, Zona Villa 1ro. De mayo, Santa Cruz', 'email' => 'villa.1mayo@dismac.com.bo', 'password' => 'password'],
            ['city' => 'Santa Cruz', 'branch' => '2do Anillo NORTE - Av. Cristóbal de Mendoza #1055', 'user_name' => 'Karen vaca', 'channel' => 'RETAIL', 'address' => 'Av. Cristobal de Mendoza N° 1055 2° Anillo, Santa Cruz', 'email' => '2do.anillo.norte@dismac.com.bo', 'password' => 'password'],
            ['city' => 'Santa Cruz', 'branch' => '2do Anillo SUR – Av. El Trompillo #554', 'user_name' => 'Nathaly Montenegro', 'channel' => 'RETAIL', 'address' => 'Av. Trompillo N° 554, Barrio Santa Rosa, Santa Cruz', 'email' => 'montenegropenanataly@gmail.com', 'password' => 'password'],
            ['city' => 'Santa Cruz', 'branch' => 'Plan 3000 – Av. Paurito #6005', 'user_name' => 'Sebastián Paz', 'channel' => 'RETAIL', 'address' => 'Av. Paurito N° 6005, Zona Plan 3000, Santa Cruz', 'email' => 'plan.3000@dismac.com.bo', 'password' => 'password'],
            ['city' => 'Santa Cruz', 'branch' => '5to Anillo NORTE – Av. Cristo Redentor #5180', 'user_name' => 'Nicolás Guzmán Villarroel', 'channel' => 'RETAIL', 'address' => 'Av. Cristo Redentor, Nro. S/N, B/ Villa Luz, Entre 5to y 6to anillo, Santa Cruz', 'email' => 'nicoxdddgv@gmail.com', 'password' => 'password'],
            ['city' => 'Santa Cruz', 'branch' => '5to Anillo SUR – Av. Santos Dumont (Rotonda)', 'user_name' => 'Enrique Patiño', 'channel' => 'RETAIL', 'address' => 'Av. Santos Dumont / 5to. Anillo, Santa Cruz', 'email' => 'eepnjr8@gmail.com', 'password' => 'password'],
            ['city' => 'Santa Cruz', 'branch' => 'Av. Doble vía ente 5to y 6to anillo', 'user_name' => 'Nicolas Cabrera Grageda', 'channel' => 'RETAIL', 'address' => 'Av. Doble vía ente 5to y 6to anillo, Santa Cruz', 'email' => 'nicocghotmail@gmail.com', 'password' => 'password'],
            ['city' => 'Santa Cruz', 'branch' => 'SCZ - ISABEL LA CATOLICA No.2', 'user_name' => 'Nicol Cronembol', 'channel' => 'RETAIL', 'address' => 'Calle Isabel la Católica No. 202, zona Ramada, Santa Cruz', 'email' => 'isabel.catolica2@dismac.com.bo', 'password' => 'password'],
            ['city' => 'Santa Cruz', 'branch' => 'T. 4to. Anillo Canal Isuto', 'user_name' => 'Genaro Vega', 'channel' => 'RETAIL', 'address' => '4to. Anillo Canal Isuto, Santa Cruz', 'email' => 'genarovs0807@gmail.com', 'password' => 'password'],
            ['city' => 'Santa Cruz', 'branch' => 'MONTERO HIPERMAXI', 'user_name' => 'Muriel Quispe Rojas', 'channel' => 'RETAIL', 'address' => 'Av. Circunvalacion, Montero, Santa Cruz', 'email' => 'murielqr180@gmail.com', 'password' => 'password'],
            ['city' => 'Cochabamba', 'branch' => 'AV. AYACUCHO #469', 'user_name' => 'Carlos Ignacio Viscarra Vargas', 'channel' => 'RETAIL', 'address' => 'Av. Ayacucho 469 Esq. México, Cochabamba', 'email' => 'carlosviscarra553@gmail.com', 'password' => 'password'],
            ['city' => 'Cochabamba', 'branch' => 'QUILLACOLLO', 'user_name' => 'Miguel Angel Gonzales', 'channel' => 'RETAIL', 'address' => 'Av. Blanco Galindo - Torre Ágreda (Acera Norte), entre Av. Antofagasta y C. Tocopilla, Cochabamba', 'email' => 'miguelangelgo094@gmail.com', 'password' => 'password'],
            ['city' => 'Cochabamba', 'branch' => 'AV.AMERICA #459', 'user_name' => 'Lucia De La Torre Peñaloza', 'channel' => 'RETAIL', 'address' => 'Av.America #459 Torre MONTREAL, Local 2 y 3, Cochabamba', 'email' => 'luciadelatorrepenaloza1@gmail.com', 'password' => 'password'],
            ['city' => 'Cochabamba', 'branch' => 'SACABA', 'user_name' => 'Fabio Anibarro Barrera', 'channel' => 'RETAIL', 'address' => 'Av. Barrientos esq. Av. Monseñor Alcocer #022, Cochabamba', 'email' => 'anibarrofabio3sa@gmail.com', 'password' => 'password'],
            ['city' => 'La Paz', 'branch' => 'ELOY SALMON 1053', 'user_name' => 'RUTH HARLET YUJRA PATANA', 'channel' => 'RETAIL', 'address' => 'C./ Eloy Salmon No. 1053, Zona Gran Poder, La Paz', 'email' => 'harlebu05@gmail.com', 'password' => 'password'],
            ['city' => 'La Paz', 'branch' => 'CALACOTO', 'user_name' => 'YALILE KARINA BURGOA QUISPE', 'channel' => 'RETAIL', 'address' => 'Av. Ballivian entre Calle 12 y 13, Calacoto, La Paz', 'email' => 'burgoayalile@gmail.com', 'password' => 'password'],
            ['city' => 'La Paz', 'branch' => 'SOCABAYA', 'user_name' => 'MATEO BENJAMIN RODRIGUEZ PRADO', 'channel' => 'RETAIL', 'address' => 'CALLE: SOCABAYA EDIF. TORRE CENTRO N° 78 P/BAJA, La Paz', 'email' => 'mateorodriguez1106@gmail.com', 'password' => 'password'],
            ['city' => 'El Alto', 'branch' => 'EL ALTO 4', 'user_name' => 'ADDALUZ ANDREA CONDORI NATTES', 'channel' => 'RETAIL', 'address' => 'Calle 5 Villa Dolores, Esquina Francisco Carvajal, frente al hotel Espectacular, La Paz', 'email' => 'addaluzandrea@gmail.com', 'password' => 'password'],
            ['city' => 'El Alto', 'branch' => 'EL ALTO MULTICINE', 'user_name' => 'GABRIELA TORRES QUENALLATA', 'channel' => 'RETAIL', 'address' => 'Av. Juan Pablo II, Multicine Piso 1, Local 6, La Paz', 'email' => 'gabriela.tq001@gmail.com', 'password' => 'password'],
            ['city' => 'El Alto', 'branch' => 'EL ALTO SATELITE', 'user_name' => 'RAINER AURELIO VARGAS OPORTO', 'channel' => 'RETAIL', 'address' => 'Av. Satélite Nro. 656, Zona el Alto entre Av. Diego Portugal y Av. Ballivian Otero, La Paz', 'email' => 'rainer.osbouren@gmail.com', 'password' => 'password'],
            ['city' => 'El Alto', 'branch' => 'Villa Adela', 'user_name' => 'JUAN KEVIN GONZALES TENORIO', 'channel' => 'RETAIL', 'address' => 'Av. Ladislao Cabrera No. 11 (Carretera a Viacha), Zona Villa Bolívar Municipal - Cruce a Villa Adela, La Paz', 'email' => 'juankevingonzalestenorio@gmail.com', 'password' => 'password'],
            ['city' => 'Chuquisaca', 'branch' => 'SUCRE C/ RAVELO #136', 'user_name' => 'Daniel Muruchi', 'channel' => 'RETAIL', 'address' => 'Calle Ravelo #136 zona Casco Viejo, entre Junín y Loa, Chuquisaca', 'email' => 'muruchidaniel69@gmail.com', 'password' => 'password'],
            ['city' => 'Tarija', 'branch' => 'TARIJA', 'user_name' => 'Marco Antonio Quispe Choque', 'channel' => 'RETAIL', 'address' => 'Calle Sucre, Nro S/N Zona Central, Esquina Avaroa y Alejandro del Carpio, Tarija', 'email' => 'Markinho1107@gmail.com', 'password' => 'password'],
        ];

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
