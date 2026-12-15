<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Form;
use App\Models\Prize;
use App\Models\PrizeBranch;
use App\Models\PrizeStockHistory;
use App\Models\User;
use App\Repositories\ParticipantService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DismacNavidadServiceTest extends TestCase
{
    use RefreshDatabase;

    private ParticipantService $service;

    private Branch $ecommerceBranch;

    private Branch $retailBranch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = $this->app->make(ParticipantService::class);

        $this->ecommerceBranch = Branch::create([
            'id' => (string) Str::uuid(),
            'name' => 'Central Ecommerce',
            'city' => 'Nacional',
            'channel' => 'ECOMMERCE',
        ]);

        $this->retailBranch = Branch::create([
            'id' => (string) Str::uuid(),
            'name' => 'Sucursal Equipetrol',
            'city' => 'Santa Cruz',
            'channel' => 'RETAIL',
        ]);
    }

    private function createPrizeWithStock(Branch $branch, string $name, float $amount, int $stock): Prize
    {
        $prize = Prize::create([
            'id' => (string) Str::uuid(),
            'name' => $name,
            'amount' => $amount,
            'active' => true,
        ]);

        PrizeStockHistory::create([
            'prize_id' => $prize->id,
            'branch_id' => $branch->id,
            'quantity' => $stock,
            'type' => 'addition',
            'description' => 'Stock inicial test',
        ]);

        return $prize;
    }

    private function basePayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Juan Pérez',
            'cellphone' => '70012345',
            'ci_number' => '12345678',
            'document_type' => 'CI',
            'business_unit' => 'RET',
            'control_code' => 'CTRL-'.Str::random(8),
            'sale_type' => 'CONTADO',
            'city' => 'Santa Cruz',
            'city_agency' => 'Equipetrol',
            'email' => 'juan@example.com',
            'total_amount' => 2000,
            'sale_date' => now()->toDateString(),
            'sale_items' => [
                [
                    'name' => 'Producto Test',
                    'code_brand' => 10,
                    'amount' => 2000,
                    'quantity' => 1,
                ],
            ],
        ], $overrides);
    }

    public function test_purchase_below_1500_generates_zero_attempts(): void
    {
        $result = $this->service->registerParticipant($this->basePayload([
            'total_amount' => 1499,
            'sale_items' => [['name' => 'Item', 'code_brand' => 10, 'amount' => 1499, 'quantity' => 1]],
        ]));

        $this->assertEquals(0, $result['total_attempts']);
        $this->assertNull($result['sphere_color']);
        $this->assertNull($result['sphere_tier']);
        $this->assertDatabaseCount('forms', 0);
    }

    public function test_retail_purchase_assigns_sphere_color_without_auto_prize(): void
    {
        $result = $this->service->registerParticipant($this->basePayload([
            'business_unit' => 'RET',
            'total_amount' => 2500,
        ]));

        $this->assertEquals(1, $result['total_attempts']);
        $this->assertEquals('Roja', $result['sphere_color']);
        $this->assertEquals('T1', $result['sphere_tier']);
        $this->assertFalse($result['is_ecommerce']);
        $this->assertStringContainsString('Roja', $result['message_promotion']);
        $this->assertStringContainsString('POS', $result['message_promotion']);

        $form = Form::first();
        $this->assertNotNull($form);
        $this->assertEquals('Roja', $form->sphere_color);
        $this->assertEquals('T1', $form->sphere_tier);
        $this->assertNull($form->prize_id);
        $this->assertNull($form->branch_id);
        $this->assertEquals('registered', $form->status);
    }

    public function test_ecommerce_purchase_auto_assigns_prize_within_sphere_range_and_prompts_virtual_balloon(): void
    {
        $coupon = $this->createPrizeWithStock($this->ecommerceBranch, 'Cupón de Ahorro 5%', 0, 5);
        $prize200 = $this->createPrizeWithStock($this->ecommerceBranch, 'Vale Bs 200', 200, 5);
        $prize5000 = $this->createPrizeWithStock($this->ecommerceBranch, 'Vale Bs 5000', 5000, 5);

        // Plateada (T2) en ECO con restricción activa: solo asigna cupones 5% (0), nunca 200/5000
        $result = $this->service->registerParticipant($this->basePayload([
            'business_unit' => 'ECO',
            'total_amount' => 3500,
        ]));

        $this->assertEquals(1, $result['total_attempts']);
        $this->assertEquals('Plateada', $result['sphere_color']);
        $this->assertEquals('T2', $result['sphere_tier']);
        $this->assertTrue($result['is_ecommerce']);
        $this->assertStringContainsString('Plateada', $result['message_promotion']);
        $this->assertStringContainsString('esfera virtual', $result['message_promotion']);

        // Al registrar ECO solo crea el Form en estado registered sin premio asignado todavía
        $form = Form::first();
        $this->assertNull($form->prize_id);
        $this->assertNull($form->branch_id);
        $this->assertEquals('registered', $form->status);

        $stockBeforePop = PrizeBranch::where('prize_id', $coupon->id)
            ->where('branch_id', $this->ecommerceBranch->id)
            ->value('stock');
        $this->assertEquals(5, $stockBeforePop);

        // Al reventar la esfera (markFormAsUsed), recién asigna el premio y descuenta 1 de stock
        $usedResult = $this->service->markFormAsUsed($form->id);
        $this->assertTrue($usedResult['success']);
        $freshForm = $form->fresh();
        $this->assertEquals('used', $freshForm->status);
        $this->assertEquals($coupon->id, $freshForm->prize_id);
        $this->assertEquals($this->ecommerceBranch->id, $freshForm->branch_id);

        $stockAfterUsed = PrizeBranch::where('prize_id', $coupon->id)
            ->where('branch_id', $this->ecommerceBranch->id)
            ->value('stock');
        $this->assertEquals(4, $stockAfterUsed);

        // Un segundo intento de marcar como usado falla y no vuelve a descontar stock
        $secondAttempt = $this->service->markFormAsUsed($form->id);
        $this->assertFalse($secondAttempt['success']);
        $this->assertEquals(4, PrizeBranch::where('prize_id', $coupon->id)->where('branch_id', $this->ecommerceBranch->id)->value('stock'));
    }

    public function test_dorada_sphere_allows_high_prizes(): void
    {
        $coupon = $this->createPrizeWithStock($this->ecommerceBranch, 'Cupón de Ahorro 5%', 0, 5);
        $prize50 = $this->createPrizeWithStock($this->ecommerceBranch, 'Vale Bs 50', 50, 5);
        $prize200 = $this->createPrizeWithStock($this->ecommerceBranch, 'Vale Bs 200', 200, 5);
        $prize500 = $this->createPrizeWithStock($this->ecommerceBranch, 'Vale Bs 500', 500, 5);
        $prize1000 = $this->createPrizeWithStock($this->ecommerceBranch, 'Vale Bs 1000', 1000, 5);
        $prize5000 = $this->createPrizeWithStock($this->ecommerceBranch, 'Vale Bs 5000', 5000, 2);
        $prize10000 = $this->createPrizeWithStock($this->ecommerceBranch, 'Vale Bs 10000', 10000, 2);

        // Por defecto (ECO_ALLOW_HIGH_PRIZES=false), al reventar esfera Dorada T3 en ECO solo asigna cupones 5%
        $resultDefault = $this->service->registerParticipant($this->basePayload([
            'ci_number' => '77665501',
            'control_code' => 'CTRL-DORADA-DEFAULT',
            'business_unit' => 'ECO',
            'total_amount' => 6000,
        ]));

        $this->assertEquals('Dorada', $resultDefault['sphere_color']);
        $this->assertEquals('T3', $resultDefault['sphere_tier']);
        $formDefault = Form::where('control_code', 'CTRL-DORADA-DEFAULT')->first();
        $this->assertNull($formDefault->prize_id);

        $this->service->markFormAsUsed($formDefault->id);
        $this->assertEquals($coupon->id, $formDefault->fresh()->prize_id);

        // Al habilitar ECO_ALLOW_HIGH_PRIZES=true, al reventar esfera sí puede asignar 10000
        config(['services.dismac.eco_allow_high_prizes' => true]);
        PrizeBranch::where('branch_id', $this->ecommerceBranch->id)
            ->whereIn('prize_id', [$coupon->id, $prize200->id, $prize500->id, $prize1000->id, $prize5000->id])
            ->update(['stock' => 0]);

        $this->service->registerParticipant($this->basePayload([
            'ci_number' => '77665502',
            'control_code' => 'CTRL-DORADA-ENABLED',
            'business_unit' => 'ECO',
            'total_amount' => 6000,
        ]));

        $formEnabled = Form::where('control_code', 'CTRL-DORADA-ENABLED')->first();
        $this->service->markFormAsUsed($formEnabled->id);
        $this->assertEquals($prize10000->id, $formEnabled->fresh()->prize_id);
    }

    public function test_daily_limit_one_participation_per_ci_per_day(): void
    {
        $first = $this->service->registerParticipant($this->basePayload([
            'ci_number' => '99887766',
            'control_code' => 'CTRL-1',
            'total_amount' => 2000,
        ]));

        $this->assertEquals(1, $first['total_attempts']);

        // Una segunda compra el mismo día SÍ genera su segunda participación en forms
        $second = $this->service->registerParticipant($this->basePayload([
            'ci_number' => '99887766',
            'control_code' => 'CTRL-2',
            'total_amount' => 5500,
        ]));

        $this->assertEquals(1, $second['total_attempts']);
        $this->assertDatabaseCount('forms', 2);

        $form1 = Form::where('control_code', 'CTRL-1')->first();
        $form2 = Form::where('control_code', 'CTRL-2')->first();

        // Antes de entregar, ninguno está bloqueado
        $this->assertFalse(\App\Filament\Resources\FormResource::hasDeliveredPrizeToday('99887766', $form2->id));

        // Al entregar el primer premio hoy, el segundo queda bloqueado para entrega hoy
        $form1->update(['status' => 'delivered']);
        $this->assertTrue(\App\Filament\Resources\FormResource::hasDeliveredPrizeToday('99887766', $form2->id));

        // Si el primero se entregó ayer, hoy sí puede recibir el segundo
        \Illuminate\Support\Facades\DB::table('forms')
            ->where('id', $form1->id)
            ->update(['updated_at' => now()->subDay()]);
        $this->assertFalse(\App\Filament\Resources\FormResource::hasDeliveredPrizeToday('99887766', $form2->id));

        // CI = 0 (o 00) nunca bloquea a otros clientes con CI = 0
        Form::create([
            'name' => 'Cliente Sin CI 1',
            'ci_number' => '0',
            'city' => 'Santa Cruz',
            'business_unit' => 'RET',
            'status' => 'delivered',
            'type' => 'dismac',
        ]);
        $this->assertFalse(\App\Filament\Resources\FormResource::hasDeliveredPrizeToday('0'));
        $this->assertFalse(\App\Filament\Resources\FormResource::hasDeliveredPrizeToday('00'));
    }

    public function test_find_by_ci_number_returns_sphere_info(): void
    {
        $this->service->registerParticipant($this->basePayload([
            'ci_number' => '55443322',
            'business_unit' => 'ECO',
            'total_amount' => 6000,
        ]));

        $found = $this->service->findByCiNumber('55443322');

        $this->assertEquals(1, $found['total_attempts']);
        $this->assertEquals('Dorada', $found['sphere_color']);
        $this->assertEquals('T3', $found['sphere_tier']);
        $this->assertTrue($found['is_ecommerce']);
        $this->assertStringContainsString('esfera virtual', $found['message_promotion']);
    }

    public function test_user_branch_account_helper(): void
    {
        $branchUser = User::create([
            'name' => 'POS Equipetrol',
            'email' => 'pos@dismac.com.bo',
            'password' => bcrypt('secret123'),
            'role' => 'subadmin',
            'branch_id' => $this->retailBranch->id,
        ]);

        $adminUser = User::create([
            'name' => 'Admin',
            'email' => 'admin@dismac.com.bo',
            'password' => bcrypt('secret123'),
            'role' => 'admin',
            'branch_id' => null,
        ]);

        $this->assertTrue($branchUser->isBranchAccount());
        $this->assertEquals($this->retailBranch->id, $branchUser->branch->id);
        $this->assertFalse($adminUser->isBranchAccount());
    }

    public function test_prize_and_branch_seeder_creates_all_branches_with_100_stock_and_accounts(): void
    {
        $this->seed(\Database\Seeders\PrizeAndBranchSeeder::class);

        // 26 retail + 1 ecommerce (+2 created in setUp = 29 total)
        $this->assertGreaterThanOrEqual(27, Branch::count());
        $this->assertEquals(10, Prize::count());
        $this->assertNull(Prize::where('name', 'Premio 3000 Bs')->first());
        $this->assertNull(Prize::where('name', 'Premio 250 Bs')->first());
        $this->assertNotNull(Prize::where('name', 'Cupón de Ahorro 5%')->first());
        $this->assertNotNull(Prize::where('name', 'Cupón de Ahorro 5% + Regalo Dismac')->first());

        $canalIsuto = Branch::where('name', 'T. 4to. Anillo Canal Isuto')->first();
        $this->assertNotNull($canalIsuto);
        $this->assertEquals('Santa Cruz', $canalIsuto->city);

        $montero = Branch::where('name', 'T. Montero HIPERMAXI')->first();
        $this->assertNotNull($montero);
        $this->assertEquals('Santa Cruz', $montero->city);

        $laRamada = Branch::where('name', 'T. La Ramada - Isabel la Católica')->first();
        $this->assertNotNull($laRamada);
        $this->assertEquals('RETAIL', $laRamada->channel);

        $premio100 = Prize::where('amount', 100)->first();
        $this->assertNotNull($premio100);

        $stock = PrizeBranch::where('branch_id', $laRamada->id)
            ->where('prize_id', $premio100->id)
            ->value('stock');
        $this->assertEquals(100, $stock);

        $branchUser = User::where('branch_id', $canalIsuto->id)->first();
        $this->assertNotNull($branchUser);
        $this->assertEquals('genarovs0807@gmail.com', $branchUser->email);
        $this->assertEquals('Genaro Vega', $branchUser->name);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('Dmc#8G9tL5', $branchUser->password));

        // Re-running after creating an obsolete branch user removes the obsolete account
        User::create([
            'name' => 'Vieja Cuenta',
            'email' => 'parque.industrial@dismac.com.bo',
            'password' => bcrypt('password'),
            'role' => 'subadmin',
        ]);
        $this->seed(\Database\Seeders\PrizeAndBranchSeeder::class);
        $this->assertNull(User::where('email', 'parque.industrial@dismac.com.bo')->first());
    }

    public function test_stock_history_addition_and_subtraction_never_duplicates(): void
    {
        $prize = $this->createPrizeWithStock($this->retailBranch, 'Premio 100 Bs', 100, 10);

        // Subtract 3
        PrizeStockHistory::create([
            'prize_id' => $prize->id,
            'branch_id' => $this->retailBranch->id,
            'quantity' => 3,
            'type' => 'subtraction',
            'description' => 'Ajuste manual prueba',
        ]);

        // Add 5
        PrizeStockHistory::create([
            'prize_id' => $prize->id,
            'branch_id' => $this->retailBranch->id,
            'quantity' => 5,
            'type' => 'addition',
            'description' => 'Reposición manual prueba',
        ]);

        $stock = PrizeBranch::where('prize_id', $prize->id)
            ->where('branch_id', $this->retailBranch->id)
            ->value('stock');

        // 10 - 3 + 5 = 12
        $this->assertEquals(12, $stock);
    }

    public function test_delivered_prize_resource_scopes_by_branch_for_pos_and_shows_all_for_admin(): void
    {
        $otherBranch = Branch::create([
            'id' => (string) Str::uuid(),
            'name' => 'Sucursal Calacoto',
            'city' => 'La Paz',
            'channel' => 'RETAIL',
        ]);

        $prize = $this->createPrizeWithStock($this->retailBranch, 'Premio 100 Bs', 100, 10);

        Form::create([
            'name' => 'Cliente Sucursal 1',
            'ci_number' => '111111',
            'status' => 'delivered',
            'branch_id' => $this->retailBranch->id,
            'prize_id' => $prize->id,
        ]);

        Form::create([
            'name' => 'Cliente Sucursal 2',
            'ci_number' => '222222',
            'status' => 'delivered',
            'branch_id' => $otherBranch->id,
            'prize_id' => $prize->id,
        ]);

        $branchUser = User::create([
            'name' => 'POS 1',
            'email' => 'pos1@dismac.com.bo',
            'password' => bcrypt('password'),
            'role' => 'subadmin',
            'branch_id' => $this->retailBranch->id,
        ]);

        $adminUser = User::create([
            'name' => 'Admin',
            'email' => 'admin.test@dismac.com.bo',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $this->actingAs($branchUser);
        $this->assertEquals(1, \App\Filament\Resources\DeliveredPrizeResource::getEloquentQuery()->count());
        $this->assertEquals('Cliente Sucursal 1', \App\Filament\Resources\DeliveredPrizeResource::getEloquentQuery()->first()->name);

        $this->actingAs($adminUser);
        $this->assertEquals(2, \App\Filament\Resources\DeliveredPrizeResource::getEloquentQuery()->count());
    }

    public function test_form_resource_filters_pending_forms_by_branch_city(): void
    {
        $cbaBranch = Branch::create([
            'id' => (string) Str::uuid(),
            'name' => 'AV. AYACUCHO #469',
            'city' => 'Cochabamba',
            'channel' => 'RETAIL',
        ]);

        $cbaUser = User::create([
            'name' => 'POS Cochabamba',
            'email' => 'pos.cba@dismac.com.bo',
            'password' => bcrypt('password'),
            'role' => 'subadmin',
            'branch_id' => $cbaBranch->id,
        ]);

        Form::create([
            'name' => 'Cliente Cbba',
            'ci_number' => '111000',
            'city' => 'Cochabamba',
            'status' => 'registered',
            'branch_id' => null,
            'prize_id' => null,
        ]);

        Form::create([
            'name' => 'Cliente SCZ',
            'ci_number' => '222000',
            'city' => 'Santa Cruz',
            'status' => 'registered',
            'branch_id' => null,
            'prize_id' => null,
        ]);

        $this->actingAs($cbaUser);
        $visible = \App\Filament\Resources\FormResource::getEloquentQuery()->get();
        $this->assertCount(1, $visible);
        $this->assertEquals('Cliente Cbba', $visible->first()->name);
    }

    public function test_daily_report_service_generates_delivered_and_stock_sheets_and_defaults_to_josu_email(): void
    {
        $this->assertEquals([
            'josuandroidg7@gmail.com',
            'hernan@gooncomunicacion.com',
        ], config('weekly_report.recipients_daily'));

        $prize = $this->createPrizeWithStock($this->retailBranch, 'Premio 100 Bs', 100, 10);
        Form::create([
            'name' => 'Ganador Reporte',
            'ci_number' => '777888',
            'city' => 'Santa Cruz',
            'sphere_color' => 'Roja',
            'sphere_tier' => 'T1',
            'status' => 'delivered',
            'branch_id' => $this->retailBranch->id,
            'prize_id' => $prize->id,
        ]);

        $today = now()->toDateString();
        $ecoUsed = Form::create([
            'name' => 'Ganador ECO Ayer',
            'ci_number' => '777999',
            'city' => 'Santa Cruz',
            'business_unit' => 'ECO',
            'sphere_color' => 'Plateada',
            'sphere_tier' => 'T2',
            'status' => 'used',
            'branch_id' => $this->ecommerceBranch->id,
            'pickup_branch_id' => $this->retailBranch->id,
            'prize_id' => $prize->id,
        ]);
        \Illuminate\Support\Facades\DB::table('forms')
            ->where('id', $ecoUsed->id)
            ->update(['updated_at' => now()->subDay()]);

        $service = app(\App\Services\DailyReportService::class);
        $sheets = $service->generateDailyReportSheets($today);
        $sheetsArray = $sheets->toArray();
        $sheetNames = array_keys($sheetsArray);

        $this->assertEquals([
            "Premios Entregados {$today}",
            'Acumulado a la Fecha',
            'Entregados por Sucursal',
            'Stock por Sucursal',
        ], $sheetNames);

        // Día actual: 1 registro; Acumulado: 2 registros; incluye Sucursal Recojo (ECO)
        $this->assertCount(1, $sheetsArray["Premios Entregados {$today}"]);
        $this->assertCount(2, $sheetsArray['Acumulado a la Fecha']);
        $ecoRow = collect($sheetsArray['Acumulado a la Fecha'])->firstWhere('CI', '777999');
        $this->assertEquals($this->retailBranch->name, $ecoRow['Sucursal Recojo / Entrega']);
        $this->assertEquals($this->retailBranch->city, $ecoRow['Ciudad Recojo / Entrega']);
        $this->assertEquals('Reventado / Pendiente de Recojo', $ecoRow['Estado']);
    }

    public function test_get_branches_endpoint_returns_cached_retail_branches_and_filters_by_city(): void
    {
        Branch::create([
            'id' => (string) Str::uuid(),
            'name' => 'AV. AYACUCHO #469',
            'city' => 'Cochabamba',
            'channel' => 'RETAIL',
            'address' => 'Av. Ayacucho 469',
        ]);

        $response = $this->getJson('/api/branches');
        $response->assertStatus(200)
            ->assertJson(['process' => true]);

        $data = $response->json('data');
        $this->assertCount(2, $data); // retailBranch (Santa Cruz) + Cochabamba; excludes ECOMMERCE

        $filtered = $this->getJson('/api/branches?city=Cochabamba');
        $filtered->assertStatus(200);
        $this->assertCount(1, $filtered->json('data'));
        $this->assertEquals('AV. AYACUCHO #469', $filtered->json('data.0.name'));
    }

    public function test_ecommerce_winner_can_select_pickup_branch_and_retail_cannot(): void
    {
        $this->createPrizeWithStock($this->ecommerceBranch, 'Cupón de Ahorro 5%', 0, 5);

        $this->service->registerParticipant($this->basePayload([
            'ci_number' => '88776655',
            'business_unit' => 'ECO',
            'total_amount' => 3500,
            'control_code' => 'CTRL-ECO-PICKUP',
        ]));

        $ecoForm = Form::where('control_code', 'CTRL-ECO-PICKUP')->first();
        $this->assertNotNull($ecoForm);

        $this->postJson('/api/mark-as-used', [
            'id' => $ecoForm->id,
        ])->assertStatus(200);

        $resp = $this->postJson('/api/select-pickup-branch', [
            'form_id' => $ecoForm->id,
            'branch_id' => $this->retailBranch->id,
            'control_code' => 'CTRL-ECO-PICKUP',
        ]);

        $resp->assertStatus(200)
            ->assertJson([
                'process' => true,
                'data' => [
                    'id' => $ecoForm->id,
                    'pickup_branch_id' => $this->retailBranch->id,
                ],
            ]);

        $this->assertEquals($this->retailBranch->id, $ecoForm->fresh()->pickup_branch_id);
        // Original stock branch remains ECOMMERCE
        $this->assertEquals($this->ecommerceBranch->id, $ecoForm->fresh()->branch_id);

        // Selected pickup branch sees the form in FormResource; another branch does NOT
        $otherBranch = Branch::create([
            'id' => (string) Str::uuid(),
            'name' => 'Otra Sucursal',
            'city' => 'Santa Cruz',
            'channel' => 'RETAIL',
        ]);
        $pickupUser = User::create([
            'name' => 'POS Recojo',
            'email' => 'recojo@dismac.com.bo',
            'password' => bcrypt('password'),
            'role' => 'subadmin',
            'branch_id' => $this->retailBranch->id,
        ]);
        $otherUser = User::create([
            'name' => 'POS Otro',
            'email' => 'otro@dismac.com.bo',
            'password' => bcrypt('password'),
            'role' => 'subadmin',
            'branch_id' => $otherBranch->id,
        ]);

        $this->actingAs($pickupUser);
        $this->assertTrue(\App\Filament\Resources\FormResource::getEloquentQuery()->where('id', $ecoForm->id)->exists());

        $this->actingAs($otherUser);
        $this->assertFalse(\App\Filament\Resources\FormResource::getEloquentQuery()->where('id', $ecoForm->id)->exists());

        // Non-ECO form should be rejected
        $this->service->registerParticipant($this->basePayload([
            'ci_number' => '44332211',
            'business_unit' => 'RET',
            'total_amount' => 2000,
            'control_code' => 'CTRL-RET-NO-PICKUP',
        ]));
        $retForm = Form::where('control_code', 'CTRL-RET-NO-PICKUP')->first();

        $failResp = $this->postJson('/api/select-pickup-branch', [
            'form_id' => $retForm->id,
            'branch_id' => $this->retailBranch->id,
        ]);
        $failResp->assertStatus(400);
    }

    public function test_check_code_returns_same_prize_and_needs_pickup_branch_when_used_without_branch(): void
    {
        $prize = $this->createPrizeWithStock($this->ecommerceBranch, 'Cupón de Ahorro 5%', 0, 5);

        $this->service->registerParticipant($this->basePayload([
            'ci_number' => '66554433',
            'business_unit' => 'ECO',
            'total_amount' => 3500,
            'control_code' => 'CTRL-ECO-PENDING-BRANCH',
        ]));

        $ecoForm = Form::where('control_code', 'CTRL-ECO-PENDING-BRANCH')->first();
        $this->postJson('/api/mark-as-used', ['id' => $ecoForm->id])->assertStatus(200);

        $checkResp = $this->getJson('/api/check-code/CTRL-ECO-PENDING-BRANCH');
        $checkResp->assertStatus(400);
        $usedForm = $checkResp->json('data.used_forms.0');

        $this->assertEquals($prize->id, $usedForm['prize_id']);
        $this->assertTrue($usedForm['needs_pickup_branch']);
        $this->assertNull($usedForm['pickup_branch_id']);

        $this->postJson('/api/select-pickup-branch', [
            'form_id' => $ecoForm->id,
            'branch_id' => $this->retailBranch->id,
        ])->assertStatus(200);

        $checkAfter = $this->getJson('/api/check-code/CTRL-ECO-PENDING-BRANCH');
        $usedFormAfter = $checkAfter->json('data.used_forms.0');
        $this->assertFalse($usedFormAfter['needs_pickup_branch']);
        $this->assertEquals($this->retailBranch->id, $usedFormAfter['pickup_branch_id']);
    }

    public function test_invalid_participants_seeder_blocks_employees_and_spouses(): void
    {
        $this->seed(\Database\Seeders\InvalidParticipantsSeeder::class);

        $this->assertEquals(715, \App\Models\InvalidParticipant::count());

        // Employee CI from DATOS MTK.xlsx
        try {
            $this->service->registerParticipant($this->basePayload([
                'ci_number' => '13490535',
                'control_code' => 'CTRL-EMP-1',
            ]));
            $this->fail('Expected employee CI to be blocked.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertEquals(400, $e->getStatusCode());
        }

        // Spouse CI from DATOS MTK.xlsx
        try {
            $this->service->registerParticipant($this->basePayload([
                'ci_number' => '4805321',
                'control_code' => 'CTRL-SPOUSE-1',
            ]));
            $this->fail('Expected spouse CI to be blocked.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertEquals(400, $e->getStatusCode());
        }
    }

    public function test_unipersonal_and_nit_documents_are_blocked(): void
    {
        // 1. 10+ digit numbers (NITs) and 9-digit NITs ending in 02X (e.g. 172762026) are blocked
        foreach (['1234567013', '1234567025', '1234567037', '1234567890', '172762026'] as $nitCi) {
            try {
                $this->service->registerParticipant($this->basePayload([
                    'document_type' => 'CI',
                    'ci_number' => $nitCi,
                    'control_code' => 'CTRL-'.$nitCi,
                ]));
                $this->fail("Expected {$nitCi} to be blocked.");
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                $this->assertEquals(400, $e->getStatusCode());
            }
        }

        // 2. Legal entity / corporate names are blocked
        foreach ([
            'DISMAC S.A.',
            'Constructora Andina S.R.L.',
            'TOYOSA SA',
            'Avícola Sofía Ltda.',
            'Cooperativa CRE R.L.',
            'Gobierno Autónomo Municipal de La Paz',
            'Importadora Central',
            'Fundación Salud Bolivia',
        ] as $idx => $corpName) {
            try {
                $this->service->registerParticipant($this->basePayload([
                    'name' => $corpName,
                    'document_type' => 'CI',
                    'ci_number' => '880010'.$idx,
                    'control_code' => 'CTRL-CORP-'.$idx,
                ]));
                $this->fail("Expected legal entity '{$corpName}' to be blocked.");
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                $this->assertEquals(400, $e->getStatusCode());
            }
        }

        // 3. 7-digit CI with personal name containing 'Sa' is allowed even if document_type = NIT
        $okNitType = $this->service->registerParticipant($this->basePayload([
            'name' => 'Sandra Saavedra',
            'document_type' => 'NIT',
            'ci_number' => '1234567',
            'control_code' => 'CTRL-NIT-WITH-CI',
        ]));
        $this->assertEquals(1, $okNitType['total_attempts']);

        // 4. 9-digit modern CI (ending in 015) is allowed
        $ok9 = $this->service->registerParticipant($this->basePayload([
            'name' => 'Carlos Salvatierra',
            'document_type' => 'CI',
            'ci_number' => '123456015',
            'control_code' => 'CTRL-CI-9DIGITS',
        ]));
        $this->assertEquals(1, $ok9['total_attempts']);

        // 5. Apellido real "Camara de ..." no debe ser bloqueado por regla de Cámara de Comercio
        $okCamara = $this->service->registerParticipant($this->basePayload([
            'name' => 'LUCILA CAMARA DE OROS',
            'document_type' => 'CI',
            'ci_number' => '1588540',
            'control_code' => 'CTRL-CAMARA-DE-OROS',
        ]));
        $this->assertEquals(1, $okCamara['total_attempts']);
    }

    public function test_coupon_5_percent_prizes_apply_to_all_spheres_with_60_percent_probability(): void
    {
        $coupon = $this->createPrizeWithStock($this->ecommerceBranch, 'Cupón de Ahorro 5%', 0, 500);

        // Roja (T1): 2000 Bs -> al reventar la esfera asigna el cupón 5%
        $this->service->registerParticipant($this->basePayload([
            'ci_number' => '33221100',
            'business_unit' => 'ECO',
            'total_amount' => 2000,
            'control_code' => 'CTRL-ROJA-COUPON',
        ]));
        $fRoja = Form::where('control_code', 'CTRL-ROJA-COUPON')->first();
        $this->service->markFormAsUsed($fRoja->id);
        $this->assertEquals($coupon->id, $fRoja->fresh()->prize_id);

        // Plateada (T2): 3500 Bs -> al reventar la esfera también asigna el cupón 5%
        $this->service->registerParticipant($this->basePayload([
            'ci_number' => '33221101',
            'business_unit' => 'ECO',
            'total_amount' => 3500,
            'control_code' => 'CTRL-PLATEADA-COUPON',
        ]));
        $fPlateada = Form::where('control_code', 'CTRL-PLATEADA-COUPON')->first();
        $this->service->markFormAsUsed($fPlateada->id);
        $this->assertEquals($coupon->id, $fPlateada->fresh()->prize_id);

        // Dorada (T3): 6500 Bs -> al reventar la esfera también asigna el cupón 5%
        $this->service->registerParticipant($this->basePayload([
            'ci_number' => '33221102',
            'business_unit' => 'ECO',
            'total_amount' => 6500,
            'control_code' => 'CTRL-DORADA-COUPON',
        ]));
        $fDorada = Form::where('control_code', 'CTRL-DORADA-COUPON')->first();
        $this->service->markFormAsUsed($fDorada->id);
        $this->assertEquals($coupon->id, $fDorada->fresh()->prize_id);

        // En T1 (2000 Bs) con premio monetario de 100 Bs en stock, la probabilidad del cupón 5% debe rondar el 60%
        $monetary = $this->createPrizeWithStock($this->ecommerceBranch, 'Premio 100 Bs', 100, 500);
        $couponCount = 0;
        $runs = 150;
        for ($i = 0; $i < $runs; $i++) {
            $this->service->registerParticipant($this->basePayload([
                'ci_number' => '4400'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'business_unit' => 'ECO',
                'total_amount' => 2000,
                'control_code' => 'CTRL-PROB-'.$i,
            ]));
            $probForm = Form::where('control_code', 'CTRL-PROB-'.$i)->first();
            $this->service->markFormAsUsed($probForm->id);
            $assignedPrizeId = $probForm->fresh()->prize_id;
            $this->assertContains($assignedPrizeId, [$coupon->id, $monetary->id]);
            if ($assignedPrizeId === $coupon->id) {
                $couponCount++;
            }
        }

        // Banda estadística amplia (40% - 80%) para 60% nominal sobre 150 corridas
        $this->assertGreaterThanOrEqual(60, $couponCount);
        $this->assertLessThanOrEqual(120, $couponCount);
    }

    public function test_branch_account_cannot_access_sales_stock_matrix_or_stock_history(): void
    {
        $branchUser = User::create([
            'name' => 'POS Test',
            'email' => 'pos.access@dismac.com.bo',
            'password' => bcrypt('password'),
            'role' => 'subadmin',
            'branch_id' => $this->retailBranch->id,
        ]);

        $this->actingAs($branchUser);

        $this->assertFalse(\App\Filament\Resources\SaleResource::canViewAny());
        $this->assertFalse(\App\Filament\Pages\StockMatrix::canAccess());
        $this->assertFalse(\App\Filament\Resources\PrizeStockHistoryResource::canAccess());
        $this->assertTrue(\App\Filament\Pages\Dashboard::canAccess());
        $this->assertTrue(\App\Filament\Resources\FormResource::canViewAny());
        $this->assertTrue(\App\Filament\Resources\DeliveredPrizeResource::canViewAny());
    }

    public function test_backfill_missing_daily_limit_forms_only_recovers_skipped_sales(): void
    {
        $coupon = $this->createPrizeWithStock($this->ecommerceBranch, 'Cupón de Ahorro 5%', 0, 10);
        $this->createPrizeWithStock($this->ecommerceBranch, 'Premio 200 Bs', 200, 10);

        // 1. Primera compra del CI 66554433 (genera Sale + Form)
        $this->service->registerParticipant($this->basePayload([
            'ci_number' => '66554433',
            'control_code' => 'CTRL-BF-1',
            'business_unit' => 'RET',
            'total_amount' => 2500,
        ]));
        $participant = \App\Models\Participant::where('ci_number', '66554433')->first();

        // 2. Segunda venta del mismo día sin Form (simula el caso bloqueado por la regla anterior)
        $missedEcoSale = \App\Models\Sale::create([
            'participant_id' => $participant->id,
            'name' => $participant->name,
            'city_agency' => 'Santa Cruz',
            'sale_date' => now()->toDateString(),
            'control_code' => 'CTRL-BF-MISSED-ECO',
            'business_unit' => 'ECO',
            'quantity_items' => 1,
            'total_amount' => 3500,
            'sale_type' => 'CONTADO',
            'active' => 1,
        ]);

        // 3. Venta < 1500 Bs sin Form (NO debe recuperarse)
        \App\Models\Sale::create([
            'participant_id' => $participant->id,
            'name' => $participant->name,
            'city_agency' => 'Santa Cruz',
            'sale_date' => now()->toDateString(),
            'control_code' => 'CTRL-BF-LOW',
            'business_unit' => 'RET',
            'quantity_items' => 1,
            'total_amount' => 900,
            'sale_type' => 'CONTADO',
            'active' => 1,
        ]);

        // Dry-run: detecta 1 sin crear
        $dry = $this->service->backfillMissingDailyLimitForms(true);
        $this->assertEquals(1, $dry['created']);
        $this->assertDatabaseCount('forms', 1);

        // Ejecución real: crea solo el Form faltante de CTRL-BF-MISSED-ECO y asigna premio ECO
        $run = $this->service->backfillMissingDailyLimitForms(false);
        $this->assertEquals(1, $run['created']);
        $this->assertDatabaseCount('forms', 2);

        $recoveredForm = Form::where('sale_id', $missedEcoSale->id)->first();
        $this->assertNotNull($recoveredForm);
        $this->assertEquals('Plateada', $recoveredForm->sphere_color);
        $this->assertEquals('T2', $recoveredForm->sphere_tier);
        $this->assertNull($recoveredForm->prize_id);

        // Al reventar la esfera del formulario recuperado, recién asigna el premio ECO
        $this->service->markFormAsUsed($recoveredForm->id);
        $this->assertEquals($coupon->id, $recoveredForm->fresh()->prize_id);

        // Re-ejecutar es idempotente (0 nuevos)
        $secondRun = $this->service->backfillMissingDailyLimitForms(false);
        $this->assertEquals(0, $secondRun['created']);
    }

    public function test_weighted_monetary_prizes_favor_lower_denominations_in_t1_and_block_200_500_1000_in_eco(): void
    {
        $p50 = $this->createPrizeWithStock($this->ecommerceBranch, 'Premio 50 Bs', 50, 500);
        $p100 = $this->createPrizeWithStock($this->ecommerceBranch, 'Premio 100 Bs', 100, 500);
        $this->createPrizeWithStock($this->ecommerceBranch, 'Premio 200 Bs', 200, 500);
        $this->createPrizeWithStock($this->ecommerceBranch, 'Premio 500 Bs', 500, 500);
        $this->createPrizeWithStock($this->ecommerceBranch, 'Premio 1000 Bs', 1000, 500);

        $counts = [$p50->id => 0, $p100->id => 0];
        $runs = 100;

        for ($i = 0; $i < $runs; $i++) {
            $this->service->registerParticipant($this->basePayload([
                'ci_number' => '5500'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'business_unit' => 'ECO',
                'total_amount' => 2000,
                'control_code' => 'CTRL-WEIGHT-'.$i,
            ]));
            $wForm = Form::where('control_code', 'CTRL-WEIGHT-'.$i)->first();
            $this->service->markFormAsUsed($wForm->id);
            $prizeId = $wForm->fresh()->prize_id;
            $this->assertContains($prizeId, [$p50->id, $p100->id]);
            $counts[$prizeId] = ($counts[$prizeId] ?? 0) + 1;
        }

        // Con pesos 90% (50) / 10% (100), Bs 50 debe salir mucho más que Bs 100
        $this->assertGreaterThan($counts[$p100->id], $counts[$p50->id]);
    }
}
