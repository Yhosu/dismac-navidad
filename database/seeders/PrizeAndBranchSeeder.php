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
    public static function getRetailBranchesData(): array
    {
        return [
            // Santa Cruz
            ['name' => 'T. Parque Industrial - Showroom', 'old_name' => 'Parque Industrial – Mz. 14 showroom', 'city' => 'Santa Cruz', 'address' => 'Av. Principal Parque Industrial S/N Mz. 14, Santa Cruz', 'email' => 'Lukas.matheo10@gmail.com', 'user_name' => 'Lukas Azogue', 'password' => 'Dmc#7K2mP9'],
            ['name' => 'T. La Ramada - Isabel la Católica', 'old_name' => 'La Ramada – Av. Isabel la Católica', 'city' => 'Santa Cruz', 'address' => 'Isabel La Católica esq. Chiriguano Zona La Ramada S/N, Santa Cruz', 'email' => 'maiterojasburgos83@gmail.com', 'user_name' => 'Maite Rojas Burgos', 'password' => 'Dmc#4R8vT3'],
            ['name' => 'T. Pampa de la Isla', 'old_name' => 'Pampa de la Isla – Av. Virgen de Cotoca', 'city' => 'Santa Cruz', 'address' => 'Av. Virgen de Cotoca S/N Zona Pampa de la Isla, Santa Cruz', 'email' => 'matiasquispeperrogon@gamil.com', 'user_name' => 'Matias Quispe Perrogon', 'password' => 'Dmc#9N5wQ6'],
            ['name' => 'T. Villa 1ro. de Mayo', 'old_name' => 'Villa 1ero de Mayo – Av. Principal', 'city' => 'Santa Cruz', 'address' => 'Av. Principal N° 2, Zona Villa 1ro. De mayo, Santa Cruz', 'email' => 'villa.1mayo@dismac.com.bo', 'user_name' => 'Mariana Quiroga', 'password' => 'Dmc#2H6xL8'],
            ['name' => 'T. Cristóbal de Mendoza', 'old_name' => '2do Anillo NORTE - Av. Cristóbal de Mendoza #1055', 'city' => 'Santa Cruz', 'address' => 'Av. Cristobal de Mendoza N° 1055 2° Anillo, Santa Cruz', 'email' => '2do.anillo.norte@dismac.com.bo', 'user_name' => 'Karen vaca', 'password' => 'Dmc#5J9zB4'],
            ['name' => 'T. El Trompillo #554', 'old_name' => '2do Anillo SUR – Av. El Trompillo #554', 'city' => 'Santa Cruz', 'address' => 'Av. Trompillo N° 554, Barrio Santa Rosa, Santa Cruz', 'email' => 'montenegropenanataly@gmail.com', 'user_name' => 'Nathaly Montenegro', 'password' => 'Dmc#8M3cY7'],
            ['name' => 'T. Plan 3.000', 'old_name' => 'Plan 3000 – Av. Paurito #6005', 'city' => 'Santa Cruz', 'address' => 'Av. Paurito N° 6005, Zona Plan 3000, Santa Cruz', 'email' => 'plan.3000@dismac.com.bo', 'user_name' => 'Sebastián Paz', 'password' => 'Dmc#6P4dF2'],
            ['name' => 'T. Montero HIPERMAXI', 'old_name' => 'MONTERO HIPERMAXI', 'city' => 'Santa Cruz', 'address' => 'Av. Circunvalacion, Montero, Santa Cruz', 'email' => 'murielqr180@gmail.com', 'user_name' => 'Muriel Quispe Rojas', 'password' => 'Dmc#3T7gW5'],
            ['name' => 'T. Av. Cristo Redentor #5180', 'old_name' => '5to Anillo NORTE – Av. Cristo Redentor #5180', 'city' => 'Santa Cruz', 'address' => 'Av. Cristo Redentor, Nro. S/N, B/ Villa Luz, Entre 5to y 6to anillo, Santa Cruz', 'email' => 'nicoxdddgv@gmail.com', 'user_name' => 'Nicolás Guzmán Villarroel', 'password' => 'Dmc#9V2kN8'],
            ['name' => 'T. Av. Santos Dumont/5to.Anillo', 'old_name' => '5to Anillo SUR – Av. Santos Dumont (Rotonda)', 'city' => 'Santa Cruz', 'address' => 'Av. Santos Dumont / 5to. Anillo, Santa Cruz', 'email' => 'eepnjr8@gmail.com', 'user_name' => 'Enrique Patiño', 'password' => 'Dmc#4X8jM3'],
            ['name' => 'T. Doble Vía 5to Anillo', 'old_name' => 'Av. Doble vía ente 5to y 6to anillo', 'city' => 'Santa Cruz', 'address' => 'Av. Doble vía ente 5to y 6to anillo, Santa Cruz', 'email' => 'nicocghotmail@gmail.com', 'user_name' => 'Nicolas Cabrera Grageda', 'password' => 'Dmc#7B5qR9'],
            ['name' => 'T. Isabel La Católica NO.2', 'old_name' => 'SCZ - ISABEL LA CATOLICA No.2', 'city' => 'Santa Cruz', 'address' => 'Calle Isabel la Católica No. 202, zona Ramada, Santa Cruz', 'email' => 'isabel.catolica2@dismac.com.bo', 'user_name' => 'Nicol Cronembol', 'password' => 'Dmc#2C6wZ4'],
            ['name' => 'T. 4to. Anillo Canal Isuto', 'old_name' => 'T. 4to. Anillo Canal Isuto', 'city' => 'Santa Cruz', 'address' => '4to. Anillo Canal Isuto, Santa Cruz', 'email' => 'genarovs0807@gmail.com', 'user_name' => 'Genaro Vega', 'password' => 'Dmc#8G9tL5'],

            // Cochabamba
            ['name' => 'T. Av. Ayacucho', 'old_name' => 'AV. AYACUCHO #469', 'city' => 'Cochabamba', 'address' => 'Av. Ayacucho 469 Esq. México, Cochabamba', 'email' => 'carlosviscarra553@gmail.com', 'user_name' => 'Carlos Ignacio Viscarra Vargas', 'password' => 'Dmc#5F3nK7'],
            ['name' => 'T. Quillacollo Av. Blanco Galindo', 'old_name' => 'QUILLACOLLO', 'city' => 'Cochabamba', 'address' => 'Av. Blanco Galindo - Torre Ágreda (Acera Norte), entre Av. Antofagasta y C. Tocopilla, Cochabamba', 'email' => 'miguelangelgo094@gmail.com', 'user_name' => 'Miguel Angel Gonzales', 'password' => 'Dmc#9D4yH2'],
            ['name' => 'T. Av. América Torre MONTREAL', 'old_name' => 'AV.AMERICA #459', 'city' => 'Cochabamba', 'address' => 'Av.America #459 Torre MONTREAL, Local 2 y 3, Cochabamba', 'email' => 'luciadelatorrepenaloza1@gmail.com', 'user_name' => 'Lucia De La Torre Peñaloza', 'password' => 'Dmc#3L7pV6'],
            ['name' => 'T. Sacaba, Av. Barrientos', 'old_name' => 'SACABA', 'city' => 'Cochabamba', 'address' => 'Av. Barrientos esq. Av. Monseñor Alcocer #022, Cochabamba', 'email' => 'anibarrofabio3sa@gmail.com', 'user_name' => 'Fabio Anibarro Barrera', 'password' => 'Dmc#6Q8rX4'],

            // La Paz y El Alto
            ['name' => 'T. E. Salmon 1053', 'old_name' => 'ELOY SALMON 1053', 'city' => 'La Paz', 'address' => 'C./ Eloy Salmon No. 1053, Zona Gran Poder, La Paz', 'email' => 'harlebu05@gmail.com', 'user_name' => 'RUTH HARLET YUJRA PATANA', 'password' => 'Dmc#4W2mS9'],
            ['name' => 'T. El Alto 4 – Calle 5 Villa Dolores', 'old_name' => 'EL ALTO 4', 'city' => 'El Alto', 'address' => 'Calle 5 Villa Dolores, Esquina Francisco Carvajal, frente al hotel Espectacular, La Paz', 'email' => 'addaluzandrea@gmail.com', 'user_name' => 'ADDALUZ ANDREA CONDORI NATTES', 'password' => 'Dmc#8Z5cN3'],
            ['name' => 'T. Calacoto, Av. Ballivian', 'old_name' => 'CALACOTO', 'city' => 'La Paz', 'address' => 'Av. Ballivian entre Calle 12 y 13, Calacoto, La Paz', 'email' => 'burgoayalile@gmail.com', 'user_name' => 'YALILE KARINA BURGOA QUISPE', 'password' => 'Dmc#2Y9fK6'],
            ['name' => 'T. El Alto MULTICINE', 'old_name' => 'EL ALTO MULTICINE', 'city' => 'El Alto', 'address' => 'Av. Juan Pablo II, Multicine Piso 1, Local 6, La Paz', 'email' => 'gabriela.tq001@gmail.com', 'user_name' => 'GABRIELA TORRES QUENALLATA', 'password' => 'Dmc#7N3jT8'],
            ['name' => 'T. El Alto - Av. Satélite #656', 'old_name' => 'EL ALTO SATELITE', 'city' => 'El Alto', 'address' => 'Av. Satélite Nro. 656, Zona el Alto entre Av. Diego Portugal y Av. Ballivian Otero, La Paz', 'email' => 'rainer.osbouren@gmail.com', 'user_name' => 'RAINER AURELIO VARGAS OPORTO', 'password' => 'Dmc#5K8gP4'],
            ['name' => 'T. Cruce Villa Adela', 'old_name' => 'Villa Adela', 'city' => 'El Alto', 'address' => 'Av. Ladislao Cabrera No. 11 (Carretera a Viacha), Zona Villa Bolívar Municipal - Cruce a Villa Adela, La Paz', 'email' => 'juankevingonzalestenorio@gmail.com', 'user_name' => 'JUAN KEVIN GONZALES TENORIO', 'password' => 'Dmc#9V4hM7'],
            ['name' => 'T. Socabaya #78', 'old_name' => 'SOCABAYA', 'city' => 'La Paz', 'address' => 'CALLE: SOCABAYA EDIF. TORRE CENTRO N° 78 P/BAJA, La Paz', 'email' => 'mateorodriguez1106@gmail.com', 'user_name' => 'MATEO BENJAMIN RODRIGUEZ PRADO', 'password' => 'Dmc#3R6wB5'],

            // Chuquisaca y Tarija
            ['name' => 'T. Sucre c/ Ravelo #136', 'old_name' => 'SUCRE C/ RAVELO #136', 'city' => 'Chuquisaca', 'address' => 'Calle Ravelo #136 zona Casco Viejo, entre Junín y Loa, Chuquisaca', 'email' => 'muruchidaniel69@gmail.com', 'user_name' => 'Daniel Muruchi', 'password' => 'Dmc#6M9dQ2'],
            ['name' => 'T. Tarija c/ Sucre esq. Avaroa', 'old_name' => 'TARIJA', 'city' => 'Tarija', 'address' => 'Calle Sucre, Nro S/N Zona Central, Esquina Avaroa y Alejandro del Carpio, Tarija', 'email' => 'Markinho1107@gmail.com', 'user_name' => 'Marco Antonio Quispe Choque', 'password' => 'Dmc#8T4nX7'],
        ];
    }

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

        // 2. Sucursales físicas Dismac (nombres y horarios oficiales según Bases y Condiciones + DATOS PDC NACIONAL)
        $scheduleDefault = 'Lun a Vie 15:00–20:00 · Sáb y Dom 13:00–20:00';
        $retailBranchesData = self::getRetailBranchesData();

        $allBranches = collect([$centralDismac]);
        $validBranchEmails = ['ecommerce@dismac.com.bo'];

        User::updateOrCreate(
            ['email' => 'ecommerce@dismac.com.bo'],
            [
                'name' => 'Central Dismac Ecommerce',
                'password' => Hash::make('Dmc#9E4kW2'),
                'role' => 'subadmin',
                'branch_id' => $centralDismac->id,
            ]
        );

        foreach ($retailBranchesData as $bData) {
            $email = trim($bData['email']);
            $validBranchEmails[] = $email;

            $branch = Branch::whereIn('name', [$bData['name'], $bData['old_name']])->first();
            if (! $branch) {
                $branch = Branch::create([
                    'id' => (string) Str::uuid(),
                    'name' => $bData['name'],
                    'city' => $bData['city'],
                    'channel' => 'RETAIL',
                    'address' => $bData['address'],
                    'schedule' => $scheduleDefault,
                ]);
            } else {
                $branch->update([
                    'name' => $bData['name'],
                    'city' => $bData['city'],
                    'channel' => 'RETAIL',
                    'address' => $bData['address'],
                    'schedule' => $scheduleDefault,
                ]);
            }

            $existingUser = User::where('branch_id', $branch->id)->first();
            if ($existingUser) {
                $existingUser->update([
                    'name' => $bData['user_name'],
                    'email' => $email,
                    'password' => Hash::make($bData['password']),
                ]);
            } else {
                User::updateOrCreate(
                    ['email' => $email],
                    [
                        'name' => $bData['user_name'],
                        'password' => Hash::make($bData['password']),
                        'role' => 'subadmin',
                        'branch_id' => $branch->id,
                    ]
                );
            }

            $allBranches->push($branch);
        }

        // Eliminar cuentas anteriores de sucursales que ya no pertenecen a la lista vigente
        User::where('role', '!=', 'admin')
            ->where(function ($q) {
                $q->whereNotNull('branch_id')
                    ->orWhere('email', 'like', '%@dismac.com.bo');
            })
            ->whereNotIn('email', array_merge($validBranchEmails, ['subadmin@dismac.com.bo', 'consul@dismac.com.bo']))
            ->delete();

        // 3. Definición de Premios y Stock inicial por defecto (100 unidades por premio en cada sucursal)
        $prizesData = [
            ['name' => 'Premio 10000 Bs', 'amount' => 10000.00, 'description' => 'Vale de consumo · Válido hasta el 28/02/2027', 'default_stock' => 100],
            ['name' => 'Premio 5000 Bs', 'amount' => 5000.00, 'description' => 'Vale de consumo · Válido hasta el 28/02/2027', 'default_stock' => 100],
            ['name' => 'Premio 2000 Bs', 'amount' => 2000.00, 'description' => 'Vale de consumo · Válido hasta el 28/02/2027', 'default_stock' => 100],
            ['name' => 'Premio 1000 Bs', 'amount' => 1000.00, 'description' => 'Vale de consumo · Válido hasta el 28/02/2027', 'default_stock' => 100],
            ['name' => 'Premio 500 Bs', 'amount' => 500.00, 'description' => 'Vale de consumo · Válido hasta el 28/02/2027', 'default_stock' => 100],
            ['name' => 'Premio 200 Bs', 'amount' => 200.00, 'description' => 'Vale de consumo · Válido hasta el 28/02/2027', 'default_stock' => 100],
            ['name' => 'Premio 100 Bs', 'amount' => 100.00, 'description' => 'Vale de consumo · Válido hasta el 28/02/2027', 'default_stock' => 100],
            ['name' => 'Premio 50 Bs', 'amount' => 50.00, 'description' => 'Vale de consumo · Válido hasta el 28/02/2027', 'default_stock' => 100],
            ['name' => 'Cupón de Ahorro 5%', 'amount' => 0.00, 'description' => 'Cupón de ahorro · Válido hasta el 10/01/2027 · No aplica a combos ni productos Starlink', 'default_stock' => 100],
            ['name' => 'Cupón de Ahorro 5% + Regalo Dismac', 'amount' => 0.00, 'description' => 'Cupón de ahorro · Válido hasta el 10/01/2027 · No aplica a combos ni productos Starlink', 'default_stock' => 100],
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
