<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Form;
use App\Models\Prize;
use App\Models\PrizeBranch;
use App\Models\PrizeStockHistory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PrizeAndBranchSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Sucursal Ecommerce Central
        $centralDismac = Branch::where('channel', 'ECOMMERCE')->first();
        if (! $centralDismac) {
            $centralDismac = Branch::create([
                'id' => (string) Str::uuid(),
                'name' => 'Central Dismac Ecommerce',
                'channel' => 'ECOMMERCE',
                'city' => 'Nacional',
                'address' => 'Central Dismac',
            ]);
        } else {
            $centralDismac->update(['city' => 'Nacional']);
        }

        // Eliminar sucursal legado CashBack Mayoristas si no tiene formularios asociados
        $legacyMayorista = Branch::where('name', 'CashBack Mayoristas')->first();
        if ($legacyMayorista && Form::where('branch_id', $legacyMayorista->id)->doesntExist()) {
            PrizeStockHistory::where('branch_id', $legacyMayorista->id)->delete();
            PrizeBranch::where('branch_id', $legacyMayorista->id)->delete();
            $legacyMayorista->delete();
        }

        // 2. Sucursales físicas Dismac (https://www.dismac.com.bo/encuentra-tu-tienda-dismac + DATOS PDC NACIONAL)
        $retailBranchesData = [
            // Santa Cruz
            ['name' => 'Parque Industrial – Mz. 14 showroom', 'city' => 'Santa Cruz', 'address' => 'Av. Principal Parque Industrial S/N Mz. 14, Santa Cruz', 'email' => 'Lukas.matheo10@gmail.com', 'user_name' => 'Lukas Azogue'],
            ['name' => 'La Ramada – Av. Isabel la Católica', 'city' => 'Santa Cruz', 'address' => 'Isabel La Católica esq. Chiriguano Zona La Ramada S/N, Santa Cruz', 'email' => 'maiterojasburgos83@gmail.com', 'user_name' => 'Maite Rojas Burgos'],
            ['name' => 'Pampa de la Isla – Av. Virgen de Cotoca', 'city' => 'Santa Cruz', 'address' => 'Av. Virgen de Cotoca S/N Zona Pampa de la Isla, Santa Cruz', 'email' => 'matiasquispeperrogon@gamil.com', 'user_name' => 'Matias Quispe Perrogon'],
            ['name' => 'Villa 1ero de Mayo – Av. Principal', 'city' => 'Santa Cruz', 'address' => 'Av. Principal N° 2, Zona Villa 1ro. De mayo, Santa Cruz', 'email' => 'villa.1mayo@dismac.com.bo', 'user_name' => 'Mariana Quiroga'],
            ['name' => '2do Anillo NORTE - Av. Cristóbal de Mendoza #1055', 'city' => 'Santa Cruz', 'address' => 'Av. Cristobal de Mendoza N° 1055 2° Anillo, Santa Cruz', 'email' => '2do.anillo.norte@dismac.com.bo', 'user_name' => 'Karen vaca'],
            ['name' => '2do Anillo SUR – Av. El Trompillo #554', 'city' => 'Santa Cruz', 'address' => 'Av. Trompillo N° 554, Barrio Santa Rosa, Santa Cruz', 'email' => 'montenegropenanataly@gmail.com', 'user_name' => 'Nathaly Montenegro'],
            ['name' => 'Plan 3000 – Av. Paurito #6005', 'city' => 'Santa Cruz', 'address' => 'Av. Paurito N° 6005, Zona Plan 3000, Santa Cruz', 'email' => 'plan.3000@dismac.com.bo', 'user_name' => 'Sebastián Paz'],
            ['name' => 'MONTERO HIPERMAXI', 'city' => 'Santa Cruz', 'address' => 'Av. Circunvalacion, Montero, Santa Cruz', 'email' => 'murielqr180@gmail.com', 'user_name' => 'Muriel Quispe Rojas'],
            ['name' => '5to Anillo NORTE – Av. Cristo Redentor #5180', 'city' => 'Santa Cruz', 'address' => 'Av. Cristo Redentor, Nro. S/N, B/ Villa Luz, Entre 5to y 6to anillo, Santa Cruz', 'email' => 'nicoxdddgv@gmail.com', 'user_name' => 'Nicolás Guzmán Villarroel'],
            ['name' => '5to Anillo SUR – Av. Santos Dumont (Rotonda)', 'city' => 'Santa Cruz', 'address' => 'Av. Santos Dumont / 5to. Anillo, Santa Cruz', 'email' => 'eepnjr8@gmail.com', 'user_name' => 'Enrique Patiño'],
            ['name' => 'Av. Doble vía ente 5to y 6to anillo', 'city' => 'Santa Cruz', 'address' => 'Av. Doble vía ente 5to y 6to anillo, Santa Cruz', 'email' => 'nicocghotmail@gmail.com', 'user_name' => 'Nicolas Cabrera Grageda'],
            ['name' => 'SCZ - ISABEL LA CATOLICA No.2', 'city' => 'Santa Cruz', 'address' => 'Calle Isabel la Católica No. 202, zona Ramada, Santa Cruz', 'email' => 'isabel.catolica2@dismac.com.bo', 'user_name' => 'Nicol Cronembol'],
            ['name' => 'T. 4to. Anillo Canal Isuto', 'city' => 'Santa Cruz', 'address' => '4to. Anillo Canal Isuto, Santa Cruz', 'email' => 'genarovs0807@gmail.com', 'user_name' => 'Genaro Vega'],

            // Cochabamba
            ['name' => 'AV. AYACUCHO #469', 'city' => 'Cochabamba', 'address' => 'Av. Ayacucho 469 Esq. México, Cochabamba', 'email' => 'carlosviscarra553@gmail.com', 'user_name' => 'Carlos Ignacio Viscarra Vargas'],
            ['name' => 'QUILLACOLLO', 'city' => 'Cochabamba', 'address' => 'Av. Blanco Galindo - Torre Ágreda (Acera Norte), entre Av. Antofagasta y C. Tocopilla, Cochabamba', 'email' => 'miguelangelgo094@gmail.com', 'user_name' => 'Miguel Angel Gonzales'],
            ['name' => 'AV.AMERICA #459', 'city' => 'Cochabamba', 'address' => 'Av.America #459 Torre MONTREAL, Local 2 y 3, Cochabamba', 'email' => 'luciadelatorrepenaloza1@gmail.com', 'user_name' => 'Lucia De La Torre Peñaloza'],
            ['name' => 'SACABA', 'city' => 'Cochabamba', 'address' => 'Av. Barrientos esq. Av. Monseñor Alcocer #022, Cochabamba', 'email' => 'anibarrofabio3sa@gmail.com', 'user_name' => 'Fabio Anibarro Barrera'],

            // La Paz y El Alto
            ['name' => 'ELOY SALMON 1053', 'city' => 'La Paz', 'address' => 'C./ Eloy Salmon No. 1053, Zona Gran Poder, La Paz', 'email' => 'harlebu05@gmail.com', 'user_name' => 'RUTH HARLET YUJRA PATANA'],
            ['name' => 'EL ALTO 4', 'city' => 'El Alto', 'address' => 'Calle 5 Villa Dolores, Esquina Francisco Carvajal, frente al hotel Espectacular, La Paz', 'email' => 'addaluzandrea@gmail.com', 'user_name' => 'ADDALUZ ANDREA CONDORI NATTES'],
            ['name' => 'CALACOTO', 'city' => 'La Paz', 'address' => 'Av. Ballivian entre Calle 12 y 13, Calacoto, La Paz', 'email' => 'burgoayalile@gmail.com', 'user_name' => 'YALILE KARINA BURGOA QUISPE'],
            ['name' => 'EL ALTO MULTICINE', 'city' => 'El Alto', 'address' => 'Av. Juan Pablo II, Multicine Piso 1, Local 6, La Paz', 'email' => 'gabriela.tq001@gmail.com', 'user_name' => 'GABRIELA TORRES QUENALLATA'],
            ['name' => 'EL ALTO SATELITE', 'city' => 'El Alto', 'address' => 'Av. Satélite Nro. 656, Zona el Alto entre Av. Diego Portugal y Av. Ballivian Otero, La Paz', 'email' => 'rainer.osbouren@gmail.com', 'user_name' => 'RAINER AURELIO VARGAS OPORTO'],
            ['name' => 'Villa Adela', 'city' => 'El Alto', 'address' => 'Av. Ladislao Cabrera No. 11 (Carretera a Viacha), Zona Villa Bolívar Municipal - Cruce a Villa Adela, La Paz', 'email' => 'juankevingonzalestenorio@gmail.com', 'user_name' => 'JUAN KEVIN GONZALES TENORIO'],
            ['name' => 'SOCABAYA', 'city' => 'La Paz', 'address' => 'CALLE: SOCABAYA EDIF. TORRE CENTRO N° 78 P/BAJA, La Paz', 'email' => 'mateorodriguez1106@gmail.com', 'user_name' => 'MATEO BENJAMIN RODRIGUEZ PRADO'],

            // Chuquisaca y Tarija
            ['name' => 'SUCRE C/ RAVELO #136', 'city' => 'Chuquisaca', 'address' => 'Calle Ravelo #136 zona Casco Viejo, entre Junín y Loa, Chuquisaca', 'email' => 'muruchidaniel69@gmail.com', 'user_name' => 'Daniel Muruchi'],
            ['name' => 'TARIJA', 'city' => 'Tarija', 'address' => 'Calle Sucre, Nro S/N Zona Central, Esquina Avaroa y Alejandro del Carpio, Tarija', 'email' => 'Markinho1107@gmail.com', 'user_name' => 'Marco Antonio Quispe Choque'],
        ];

        $allBranches = collect([$centralDismac]);

        User::firstOrCreate(
            ['email' => 'ecommerce@dismac.com.bo'],
            [
                'name' => 'Central Dismac Ecommerce',
                'password' => Hash::make('password'),
                'role' => 'subadmin',
                'branch_id' => $centralDismac->id,
            ]
        );

        foreach ($retailBranchesData as $bData) {
            $branch = Branch::where('name', $bData['name'])->first();
            if (! $branch) {
                $branch = Branch::create([
                    'id' => (string) Str::uuid(),
                    'name' => $bData['name'],
                    'city' => $bData['city'],
                    'channel' => 'RETAIL',
                    'address' => $bData['address'],
                ]);
            } else {
                $branch->update([
                    'city' => $bData['city'],
                    'channel' => 'RETAIL',
                    'address' => $bData['address'],
                ]);
            }

            $existingUser = User::where('branch_id', $branch->id)->first();
            if ($existingUser) {
                $existingUser->update([
                    'name' => $bData['user_name'],
                    'email' => trim($bData['email']),
                ]);
            } else {
                User::firstOrCreate(
                    ['email' => trim($bData['email'])],
                    [
                        'name' => $bData['user_name'],
                        'password' => Hash::make('password'),
                        'role' => 'subadmin',
                        'branch_id' => $branch->id,
                    ]
                );
            }

            $allBranches->push($branch);
        }

        // 3. Definición de Premios y Stock inicial por defecto (100 unidades por premio en cada sucursal)
        $prizesData = [
            ['name' => 'Premio 10000 Bs', 'amount' => 10000.00, 'description' => 'Vale de Consumo de 10000 Bs', 'default_stock' => 100],
            ['name' => 'Premio 5000 Bs', 'amount' => 5000.00, 'description' => 'Vale de Consumo de 5000 Bs', 'default_stock' => 100],
            ['name' => 'Premio 2000 Bs', 'amount' => 2000.00, 'description' => 'Vale de Consumo de 2000 Bs', 'default_stock' => 100],
            ['name' => 'Premio 1000 Bs', 'amount' => 1000.00, 'description' => 'Vale de Consumo de 1000 Bs', 'default_stock' => 100],
            ['name' => 'Premio 500 Bs', 'amount' => 500.00, 'description' => 'Vale de Consumo de 500 Bs', 'default_stock' => 100],
            ['name' => 'Premio 200 Bs', 'amount' => 200.00, 'description' => 'Vale de Consumo de 200 Bs', 'default_stock' => 100],
            ['name' => 'Premio 100 Bs', 'amount' => 100.00, 'description' => 'Vale de Consumo de 100 Bs', 'default_stock' => 100],
            ['name' => 'Premio 50 Bs', 'amount' => 50.00, 'description' => 'Vale de Consumo de 50 Bs', 'default_stock' => 100],
            ['name' => 'Cupón de Ahorro 5%', 'amount' => 0.00, 'description' => 'Cupón de Ahorro 5% (no aplica combos ni Starlink)', 'default_stock' => 100],
            ['name' => 'Cupón de Ahorro 5% + Regalo Dismac', 'amount' => 0.00, 'description' => 'Cupón de Ahorro 5% + Regalo Dismac', 'default_stock' => 100],
        ];

        // Eliminar premios de 3000 y 250 Bs si no tienen formularios asociados (o desactivar si tienen)
        foreach (['Premio 3000 Bs', 'Premio 250 Bs'] as $obsoleteName) {
            $obsoletePrize = Prize::where('name', $obsoleteName)->first();
            if ($obsoletePrize) {
                if (Form::where('prize_id', $obsoletePrize->id)->doesntExist()) {
                    PrizeStockHistory::where('prize_id', $obsoletePrize->id)->delete();
                    PrizeBranch::where('prize_id', $obsoletePrize->id)->delete();
                    $obsoletePrize->delete();
                } else {
                    $obsoletePrize->update(['active' => false]);
                }
            }
        }

        foreach ($prizesData as $data) {
            $prize = Prize::where('name', $data['name'])->first();
            if (! $prize) {
                $prize = Prize::create([
                    'id' => (string) Str::uuid(),
                    'name' => $data['name'],
                    'amount' => $data['amount'],
                    'description' => $data['description'],
                    'active' => true,
                ]);
            }

            foreach ($allBranches as $branch) {
                $hasInitialHistory = PrizeStockHistory::where('prize_id', $prize->id)
                    ->where('branch_id', $branch->id)
                    ->exists();

                if (! $hasInitialHistory) {
                    // PrizeStockHistory::created incrementa automáticamente PrizeBranch::stock
                    PrizeStockHistory::create([
                        'id' => (string) Str::uuid(),
                        'prize_id' => $prize->id,
                        'branch_id' => $branch->id,
                        'quantity' => $data['default_stock'],
                        'type' => 'addition',
                        'description' => "Carga inicial de stock - {$branch->name} ({$branch->channel})",
                    ]);
                }
            }
        }
    }
}
