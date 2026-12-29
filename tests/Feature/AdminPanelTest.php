<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Form;
use App\Models\Prize;
use App\Models\PrizeBranch;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'admin@dismac.com.bo',
        ]);
    }

    public function test_root_route_redirects_to_admin(): void
    {
        $response = $this->get('/');
        $response->assertRedirect('/admin');
    }

    public function test_guest_accessing_admin_is_redirected_to_login(): void
    {
        $response = $this->get('/admin');
        $response->assertRedirect('/admin/login');
    }

    public function test_authenticated_admin_can_access_forms_resource(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/forms');
        $response->assertSuccessful();
    }

    public function test_authenticated_admin_can_access_sales_resource(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/sales');
        $response->assertSuccessful();
    }

    public function test_authenticated_admin_can_access_stock_matrix_page(): void
    {
        $branch = Branch::create([
            'name' => 'Central Dismac',
            'city' => 'Santa Cruz',
            'channel' => 'ECOMMERCE',
        ]);
        $prize = Prize::create([
            'name' => 'Premio 500 Bs',
            'amount' => 500,
            'active' => 1,
        ]);
        PrizeBranch::create([
            'branch_id' => $branch->id,
            'prize_id' => $prize->id,
            'stock' => 10,
        ]);

        $response = $this->actingAs($this->admin)->get('/admin/stock-matrix');
        $response->assertSuccessful();
        $response->assertSee('Matriz de Inventario Real-Time');
        $response->assertSee('Stock Inicial Total');
        $response->assertSee('Stock Disponible Actual');
        $response->assertSee('Premios Entregados / Reducidos');

        // Verify polling is disabled on panel database notifications
        $panel = \Filament\Facades\Filament::getPanel('admin');
        $this->assertNull($panel->getDatabaseNotificationsPollingInterval());
    }

    public function test_authenticated_admin_can_access_prize_stock_history_resource(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/prize-stock-histories');
        $response->assertSuccessful();
    }

    public function test_admin_panel_is_restricted_to_dark_mode_always(): void
    {
        $panel = \Filament\Facades\Filament::getPanel('admin');
        $this->assertTrue($panel->hasDarkMode());
        $this->assertTrue($panel->hasDarkModeForced());

        $response = $this->actingAs($this->admin)->get('/admin');
        $response->assertSuccessful();
        $response->assertSee("localStorage.setItem('theme', 'dark')", false);
    }

    public function test_validar_action_changes_status_from_pending_to_registered(): void
    {
        $form = \App\Models\Form::create([
            'name' => 'Juan Perez',
            'ci_number' => '1234567',
            'cellphone' => '70012345',
            'city' => 'Santa Cruz',
            'code' => 'TEST-VALIDATE-01',
            'type' => 'informal-market',
            'status' => 'pending',
            'business_unit' => 'RET',
        ]);

        \Livewire\Livewire::actingAs($this->admin)
            ->test(\App\Filament\Resources\FormResource\Pages\ManageForms::class)
            ->assertTableActionVisible('validar', $form)
            ->callTableAction('validar', $form);

        $this->assertEquals('registered', $form->fresh()->status);
        $this->assertEquals($this->admin->id, $form->fresh()->user_id);
    }

    public function test_validar_action_is_hidden_for_non_pending_forms(): void
    {
        $registeredForm = \App\Models\Form::create([
            'name' => 'Maria Lopez',
            'ci_number' => '7654321',
            'cellphone' => '70054321',
            'city' => 'Cochabamba',
            'code' => 'TEST-REGISTERED-01',
            'type' => 'dismac',
            'status' => 'registered',
            'business_unit' => 'ECO',
        ]);

        $usedForm = \App\Models\Form::create([
            'name' => 'Carlos Gomez',
            'ci_number' => '8888888',
            'cellphone' => '70088888',
            'city' => 'La Paz',
            'code' => 'TEST-USED-01',
            'type' => 'dismac',
            'status' => 'used',
            'business_unit' => 'WEB',
        ]);

        \Livewire\Livewire::actingAs($this->admin)
            ->test(\App\Filament\Resources\FormResource\Pages\ManageForms::class)
            ->assertTableActionHidden('validar', $registeredForm)
            ->assertTableActionHidden('validar', $usedForm);
    }

    public function test_anular_used_form_restores_prize_stock(): void
    {
        $branch = Branch::create([
            'name' => 'Central Dismac',
            'city' => 'Santa Cruz',
            'channel' => 'ECOMMERCE',
        ]);

        $prize = Prize::create([
            'name' => 'Premio 500 Bs',
            'amount' => 500,
            'active' => 1,
        ]);

        $prizeBranch = PrizeBranch::create([
            'branch_id' => $branch->id,
            'prize_id' => $prize->id,
            'stock' => 5,
        ]);

        $usedForm = \App\Models\Form::create([
            'name' => 'Pedro Anulacion',
            'ci_number' => '9988776',
            'cellphone' => '70099887',
            'city' => 'Santa Cruz',
            'code' => 'TEST-ANULAR-01',
            'type' => 'dismac',
            'status' => 'used',
            'branch_id' => $branch->id,
            'prize_id' => $prize->id,
            'business_unit' => 'ECO',
        ]);

        \Livewire\Livewire::actingAs($this->admin)
            ->test(\App\Filament\Resources\FormResource\Pages\ManageForms::class)
            ->callTableAction('anular', $usedForm, data: [
                'invalidation_reason' => 'Prueba de anulación y reposición de stock',
            ]);

        $this->assertEquals('invalidated', $usedForm->fresh()->status);
        $this->assertEquals(6, $prizeBranch->fresh()->stock);

        $this->assertDatabaseHas('prize_stock_history', [
            'form_id' => $usedForm->id,
            'prize_id' => $prize->id,
            'branch_id' => $branch->id,
            'type' => 'addition',
            'quantity' => 1,
        ]);
    }

    public function test_anular_dismac_form_liberates_assigned_code_and_restores_stock(): void
    {
        $branch = Branch::create([
            'name' => 'Central Dismac Nacional',
            'city' => 'Santa Cruz',
            'channel' => 'ECOMMERCE',
        ]);

        $prize = Prize::create([
            'name' => 'Premio 250 Bs',
            'amount' => 250,
            'active' => 1,
        ]);

        $prizeBranch = PrizeBranch::create([
            'branch_id' => $branch->id,
            'prize_id' => $prize->id,
            'stock' => 10,
        ]);

        $code = \App\Models\Code::create([
            'code' => 'COUPON-ANULAR-TEST',
            'value' => 250,
            'prize_id' => $prize->id,
            'status' => 'used',
            'is_used' => true,
            'used_at' => now(),
        ]);

        $dismacForm = \App\Models\Form::create([
            'name' => 'Cliente Dismac Test',
            'ci_number' => '11223344',
            'cellphone' => '71122334',
            'city' => 'Santa Cruz',
            'type' => 'dismac',
            'status' => 'used',
            'branch_id' => $branch->id,
            'prize_id' => $prize->id,
            'code_id' => $code->id,
            'business_unit' => 'RET',
        ]);

        $code->update(['form_id' => $dismacForm->id]);

        \Livewire\Livewire::actingAs($this->admin)
            ->test(\App\Filament\Resources\FormResource\Pages\ManageForms::class)
            ->callTableAction('anular', $dismacForm, data: [
                'invalidation_reason' => 'Anulación Dismac con liberación de cupón',
            ]);

        $this->assertEquals('invalidated', $dismacForm->fresh()->status);
        $this->assertEquals(11, $prizeBranch->fresh()->stock);

        $freshCode = $code->fresh();
        $this->assertFalse($freshCode->is_used);
        $this->assertEquals('available', $freshCode->status);
        $this->assertNull($freshCode->used_at);
        $this->assertNull($freshCode->form_id);

        $this->assertStringContainsString('COUPON-ANULAR-TEST', $dismacForm->fresh()->observations);
    }

    public function test_marcar_entregado_action_updates_dismac_used_form_to_delivered(): void
    {
        $code = \App\Models\Code::create([
            'code' => 'COUPON-DELIVERY-TEST',
            'value' => 500,
            'status' => 'used',
            'is_used' => true,
        ]);

        $dismacUsedForm = \App\Models\Form::create([
            'name' => 'Cliente Dismac Entregado',
            'ci_number' => '44332211',
            'cellphone' => '72233445',
            'city' => 'Santa Cruz',
            'type' => 'dismac',
            'status' => 'used',
            'code_id' => $code->id,
            'business_unit' => 'RET',
        ]);

        \Livewire\Livewire::actingAs($this->admin)
            ->test(\App\Filament\Resources\FormResource\Pages\ManageForms::class)
            ->assertTableActionVisible('marcar_entregado', $dismacUsedForm)
            ->callTableAction('marcar_entregado', $dismacUsedForm, data: [
                'observations' => 'Cupón utilizado en compras Dismac Central',
            ]);

        $freshForm = $dismacUsedForm->fresh();
        $this->assertEquals('delivered', $freshForm->status);
        $this->assertEquals($this->admin->id, $freshForm->user_id);
        $this->assertStringContainsString('Cupón utilizado en compras Dismac Central', $freshForm->observations);

        // Test with empty/optional observations
        $dismacUsedForm2 = \App\Models\Form::create([
            'name' => 'Cliente Dismac Entregado 2',
            'ci_number' => '99881122',
            'cellphone' => '73344556',
            'city' => 'Cochabamba',
            'type' => 'dismac',
            'status' => 'used',
            'business_unit' => 'ECO',
        ]);

        \Livewire\Livewire::actingAs($this->admin)
            ->test(\App\Filament\Resources\FormResource\Pages\ManageForms::class)
            ->callTableAction('marcar_entregado', $dismacUsedForm2);

        $this->assertEquals('delivered', $dismacUsedForm2->fresh()->status);
    }

    public function test_marcar_entregado_action_visibility_rules(): void
    {
        $dismacRegistered = \App\Models\Form::create([
            'name' => 'Dismac Registrado',
            'ci_number' => '555111',
            'cellphone' => '70011122',
            'city' => 'La Paz',
            'type' => 'dismac',
            'status' => 'registered',
        ]);

        $informalUsed = \App\Models\Form::create([
            'name' => 'Informal Usado',
            'ci_number' => '555222',
            'cellphone' => '70022233',
            'city' => 'Cochabamba',
            'type' => 'informal-market',
            'status' => 'used',
        ]);

        $dismacDelivered = \App\Models\Form::create([
            'name' => 'Dismac Ya Entregado',
            'ci_number' => '555333',
            'cellphone' => '70033344',
            'city' => 'Santa Cruz',
            'type' => 'dismac',
            'status' => 'delivered',
        ]);

        \Livewire\Livewire::actingAs($this->admin)
            ->test(\App\Filament\Resources\FormResource\Pages\ManageForms::class)
            ->assertTableActionHidden('marcar_entregado', $dismacRegistered)
            ->assertTableActionHidden('marcar_entregado', $informalUsed)
            ->assertTableActionHidden('marcar_entregado', $dismacDelivered);
    }

    public function test_admin_can_edit_forms_and_sales(): void
    {
        $form = Form::create([
            'name' => 'Cliente Form Edit',
            'ci_number' => '12341234',
            'cellphone' => '70012345',
            'city' => 'Santa Cruz',
            'type' => 'informal-market',
            'status' => 'pending',
            'code' => 'FORM-EDIT-01',
        ]);

        $sale = Sale::create([
            'name' => 'Cliente Sale Edit',
            'control_code' => 'SALE-CTRL-01',
            'invoice_number' => 'FAC-01',
            'city_agency' => 'Santa Cruz',
            'business_unit' => 'RET',
            'sale_type' => 'CONTADO',
            'sale_date' => now()->toDateString(),
            'quantity_items' => 1,
            'total_amount' => 1500,
            'active' => 1,
        ]);

        $this->actingAs($this->admin);
        $this->assertTrue(\App\Filament\Resources\FormResource::canEdit($form));
        $this->assertTrue(\App\Filament\Resources\SaleResource::canEdit($sale));

        \Livewire\Livewire::actingAs($this->admin)
            ->test(\App\Filament\Resources\FormResource\Pages\ManageForms::class)
            ->assertTableActionVisible('edit', $form);

        \Livewire\Livewire::actingAs($this->admin)
            ->test(\App\Filament\Resources\SaleResource\Pages\ListSales::class)
            ->assertTableActionVisible('edit', $sale);
    }

    public function test_subadmin_has_access_to_everything_except_editing_in_forms_and_sales(): void
    {
        $subadmin = User::factory()->create([
            'role' => 'subadmin',
            'email' => 'subadmin@dismac.com.bo',
        ]);

        // Subadmin can access dashboard and other panel sections
        $this->actingAs($subadmin)->get('/admin')->assertSuccessful();
        $this->actingAs($subadmin)->get('/admin/forms')->assertSuccessful();
        $this->actingAs($subadmin)->get('/admin/sales')->assertSuccessful();
        $this->actingAs($subadmin)->get('/admin/stock-matrix')->assertSuccessful();
        $this->actingAs($subadmin)->get('/admin/prize-stock-histories')->assertSuccessful();

        $form = Form::create([
            'name' => 'Cliente Subadmin Form',
            'ci_number' => '9876543',
            'cellphone' => '70098765',
            'city' => 'Cochabamba',
            'type' => 'informal-market',
            'status' => 'pending',
            'code' => 'SUBADMIN-FORM-01',
        ]);

        $sale = Sale::create([
            'name' => 'Cliente Subadmin Sale',
            'control_code' => 'SUBADMIN-CTRL-01',
            'invoice_number' => 'FAC-SUBADMIN-01',
            'city_agency' => 'Cochabamba',
            'business_unit' => 'ECO',
            'sale_type' => 'CONTADO',
            'sale_date' => now()->toDateString(),
            'quantity_items' => 1,
            'total_amount' => 2000,
            'active' => 1,
        ]);

        // canEdit returns false for subadmin
        $this->actingAs($subadmin);
        $this->assertFalse(\App\Filament\Resources\FormResource::canEdit($form));
        $this->assertFalse(\App\Filament\Resources\SaleResource::canEdit($sale));

        // In tables: edit is hidden, view is visible
        \Livewire\Livewire::actingAs($subadmin)
            ->test(\App\Filament\Resources\FormResource\Pages\ManageForms::class)
            ->assertTableActionHidden('edit', $form)
            ->assertTableActionVisible('view', $form);

        \Livewire\Livewire::actingAs($subadmin)
            ->test(\App\Filament\Resources\SaleResource\Pages\ListSales::class)
            ->assertTableActionHidden('edit', $sale)
            ->assertTableActionVisible('view', $sale);
    }

    public function test_admin_can_change_prize_within_sphere_and_adjusts_stock(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $subadmin = User::factory()->create(['role' => 'subadmin']);

        $branch = \App\Models\Branch::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'name' => 'Sucursal Cambio Premio',
            'city' => 'Santa Cruz',
            'channel' => 'RETAIL',
        ]);

        $prize50 = \App\Models\Prize::create(['name' => 'Premio 50 Bs', 'amount' => 50, 'active' => true]);
        $prize200 = \App\Models\Prize::create(['name' => 'Premio 200 Bs', 'amount' => 200, 'active' => true]);
        $prize500 = \App\Models\Prize::create(['name' => 'Premio 500 Bs', 'amount' => 500, 'active' => true]);

        \App\Models\PrizeStockHistory::create(['prize_id' => $prize50->id, 'branch_id' => $branch->id, 'quantity' => 5, 'type' => 'addition']);
        \App\Models\PrizeStockHistory::create(['prize_id' => $prize200->id, 'branch_id' => $branch->id, 'quantity' => 5, 'type' => 'addition']);
        \App\Models\PrizeStockHistory::create(['prize_id' => $prize500->id, 'branch_id' => $branch->id, 'quantity' => 5, 'type' => 'addition']);

        $form = \App\Models\Form::create([
            'name' => 'Cliente Dorada',
            'ci_number' => '77112233',
            'city' => 'Santa Cruz',
            'business_unit' => 'RET',
            'sphere_color' => 'Dorada',
            'sphere_tier' => 'T3',
            'status' => 'delivered',
            'branch_id' => $branch->id,
            'prize_id' => $prize200->id,
            'type' => 'dismac',
        ]);

        // Para Esfera Dorada (T3): 50 Bs NO es elegible; 500 Bs SÍ es elegible (y excluye 200 Bs actual)
        $options = \App\Filament\Resources\FormResource::eligiblePrizeOptions($form, $branch->id, $prize200->id);
        $this->assertArrayNotHasKey($prize50->id, $options);
        $this->assertArrayNotHasKey($prize200->id, $options);
        $this->assertArrayHasKey($prize500->id, $options);

        // Subadmin no ve el botón cambiar_premio
        \Livewire\Livewire::actingAs($subadmin)
            ->test(\App\Filament\Resources\FormResource\Pages\ManageForms::class)
            ->assertTableActionHidden('cambiar_premio', $form);

        // Admin ejecuta cambiar_premio de 200 Bs -> 500 Bs
        \Livewire\Livewire::actingAs($admin)
            ->test(\App\Filament\Resources\FormResource\Pages\ManageForms::class)
            ->assertTableActionVisible('cambiar_premio', $form)
            ->callTableAction('cambiar_premio', $form, [
                'new_prize_id' => $prize500->id,
                'observations' => 'Cambio solicitado en prueba',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertEquals($prize500->id, $form->fresh()->prize_id);
        $this->assertEquals(6, \App\Models\PrizeBranch::where('branch_id', $branch->id)->where('prize_id', $prize200->id)->value('stock'));
        $this->assertEquals(4, \App\Models\PrizeBranch::where('branch_id', $branch->id)->where('prize_id', $prize500->id)->value('stock'));
    }

    public function test_admin_can_change_eco_pickup_branch(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $subadmin = User::factory()->create(['role' => 'subadmin']);

        $branchA = \App\Models\Branch::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'name' => 'Sucursal Origen ECO',
            'city' => 'Santa Cruz',
            'channel' => 'RETAIL',
        ]);
        $branchB = \App\Models\Branch::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'name' => 'Sucursal Destino ECO',
            'city' => 'La Paz',
            'channel' => 'RETAIL',
        ]);

        $ecoForm = \App\Models\Form::create([
            'name' => 'Cliente ECO Cambio Sucursal',
            'ci_number' => '88112233',
            'city' => 'Santa Cruz',
            'business_unit' => 'ECO',
            'status' => 'used',
            'pickup_branch_id' => $branchA->id,
            'type' => 'dismac',
        ]);

        $retForm = \App\Models\Form::create([
            'name' => 'Cliente RET',
            'ci_number' => '88112244',
            'city' => 'Santa Cruz',
            'business_unit' => 'RET',
            'status' => 'registered',
            'type' => 'dismac',
        ]);

        // Subadmin no ve el botón; tampoco debe verse Asignar Premio (POS) en registros ECO sin premio
        \Livewire\Livewire::actingAs($subadmin)
            ->test(\App\Filament\Resources\FormResource\Pages\ManageForms::class)
            ->assertTableActionHidden('cambiar_sucursal_eco', $ecoForm);

        $ecoUnopened = \App\Models\Form::create([
            'name' => 'Cliente ECO Sin Abrir',
            'ci_number' => '88112255',
            'city' => 'Santa Cruz',
            'business_unit' => 'ECO',
            'status' => 'registered',
            'prize_id' => null,
            'type' => 'dismac',
        ]);

        // Admin lo ve solo en ECO y no en RET, y puede cambiarlo; Asignar Premio (POS) oculto en ECO
        \Livewire\Livewire::actingAs($admin)
            ->test(\App\Filament\Resources\FormResource\Pages\ManageForms::class)
            ->assertTableActionHidden('cambiar_sucursal_eco', $retForm)
            ->assertTableActionHidden('cambiar_sucursal_eco', $ecoUnopened)
            ->assertTableActionHidden('asignar_premio_pos', $ecoUnopened)
            ->assertTableActionVisible('asignar_premio_pos', $retForm)
            ->assertTableActionVisible('cambiar_sucursal_eco', $ecoForm)
            ->callTableAction('cambiar_sucursal_eco', $ecoForm, [
                'new_pickup_branch_id' => $branchB->id,
                'observations' => 'Cliente eligió sucursal equivocada',
            ])
            ->assertHasNoTableActionErrors();

        $fresh = $ecoForm->fresh();
        $this->assertEquals($branchB->id, $fresh->pickup_branch_id);
        $this->assertStringContainsString('Sucursal Destino ECO', $fresh->observations);
    }

    public function test_only_admin_can_cancel_delivered_form_and_restores_stock(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $subadmin = User::factory()->create(['role' => 'subadmin']);

        $branch = \App\Models\Branch::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'name' => 'Sucursal Anulacion Entregado',
            'city' => 'Santa Cruz',
            'channel' => 'RETAIL',
        ]);

        $prize = \App\Models\Prize::create(['name' => 'Premio 100 Bs', 'amount' => 100, 'active' => true]);
        \App\Models\PrizeStockHistory::create(['prize_id' => $prize->id, 'branch_id' => $branch->id, 'quantity' => 5, 'type' => 'addition']);

        $deliveredForm = \App\Models\Form::create([
            'name' => 'Cliente Entregado Anular',
            'ci_number' => '77998811',
            'city' => 'Santa Cruz',
            'business_unit' => 'RET',
            'status' => 'delivered',
            'branch_id' => $branch->id,
            'prize_id' => $prize->id,
            'type' => 'dismac',
        ]);
        \App\Models\PrizeStockHistory::create([
            'prize_id' => $prize->id,
            'branch_id' => $branch->id,
            'quantity' => -1,
            'type' => 'subtraction',
            'form_id' => $deliveredForm->id,
        ]);

        // Stock actual = 4; Subadmin no ve Anular en un formulario delivered
        \Livewire\Livewire::actingAs($subadmin)
            ->test(\App\Filament\Resources\FormResource\Pages\ManageForms::class)
            ->assertTableActionHidden('anular', $deliveredForm);

        // Admin sí ve Anular y al ejecutarlo lo invalida y devuelve +1 al stock (4 -> 5)
        \Livewire\Livewire::actingAs($admin)
            ->test(\App\Filament\Resources\FormResource\Pages\ManageForms::class)
            ->assertTableActionVisible('anular', $deliveredForm)
            ->callTableAction('anular', $deliveredForm, [
                'invalidation_reason' => 'Anulado por error de entrega',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertEquals('invalidated', $deliveredForm->fresh()->status);
        $this->assertEquals('Anulado por error de entrega', $deliveredForm->fresh()->invalidation_reason);
        $this->assertEquals(5, \App\Models\PrizeBranch::where('branch_id', $branch->id)->where('prize_id', $prize->id)->value('stock'));
    }

    public function test_only_admin_can_reset_non_eco_delivery_keeping_sphere_and_restoring_stock(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $subadmin = User::factory()->create(['role' => 'subadmin']);

        $branch = \App\Models\Branch::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'name' => 'Sucursal Reset Entrega',
            'city' => 'Santa Cruz',
            'channel' => 'RETAIL',
        ]);

        $prize = \App\Models\Prize::create(['name' => 'Premio 100 Bs', 'amount' => 100, 'active' => true]);
        \App\Models\PrizeStockHistory::create([
            'prize_id' => $prize->id,
            'branch_id' => $branch->id,
            'quantity' => 5,
            'type' => 'addition',
        ]);

        $retForm = \App\Models\Form::create([
            'name' => 'Cliente Reset RET',
            'ci_number' => '66554433',
            'city' => 'Santa Cruz',
            'business_unit' => 'RET',
            'status' => 'delivered',
            'sphere_color' => 'Plateada',
            'sphere_tier' => 'T2',
            'branch_id' => $branch->id,
            'prize_id' => $prize->id,
            'user_id' => $admin->id,
            'is_scratched' => true,
            'type' => 'dismac',
        ]);
        \App\Models\PrizeStockHistory::create([
            'prize_id' => $prize->id,
            'branch_id' => $branch->id,
            'quantity' => -1,
            'type' => 'subtraction',
            'form_id' => $retForm->id,
        ]);

        $ecoForm = \App\Models\Form::create([
            'name' => 'Cliente Reset ECO',
            'ci_number' => '66554434',
            'city' => 'Santa Cruz',
            'business_unit' => 'ECO',
            'status' => 'delivered',
            'sphere_color' => 'Roja',
            'sphere_tier' => 'T1',
            'branch_id' => $branch->id,
            'prize_id' => $prize->id,
            'type' => 'dismac',
        ]);

        // Subadmin no ve reset_delivery
        \Livewire\Livewire::actingAs($subadmin)
            ->test(\App\Filament\Resources\FormResource\Pages\ManageForms::class)
            ->assertTableActionHidden('reset_delivery', $retForm);

        // Admin no lo ve en ECO, sí lo ve en RET y al ejecutarlo resetea entrega conservando esfera y reponiendo stock
        \Livewire\Livewire::actingAs($admin)
            ->test(\App\Filament\Resources\FormResource\Pages\ManageForms::class)
            ->assertTableActionHidden('reset_delivery', $ecoForm)
            ->assertTableActionVisible('reset_delivery', $retForm)
            ->callTableAction('reset_delivery', $retForm)
            ->assertHasNoTableActionErrors();

        $fresh = $retForm->fresh();
        $this->assertEquals('registered', $fresh->status);
        $this->assertNull($fresh->prize_id);
        $this->assertNull($fresh->branch_id);
        $this->assertNull($fresh->user_id);
        $this->assertFalse((bool) $fresh->is_scratched);
        $this->assertEquals('Plateada', $fresh->sphere_color);
        $this->assertEquals('T2', $fresh->sphere_tier);
        $this->assertEquals(5, \App\Models\PrizeBranch::where('branch_id', $branch->id)->where('prize_id', $prize->id)->value('stock'));
        $this->assertDatabaseMissing('prize_stock_history', ['form_id' => $retForm->id]);
    }

    public function test_only_admin_can_access_log_viewer_and_search_logs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $subadmin = User::factory()->create(['role' => 'subadmin']);

        $this->actingAs($subadmin)->get('/admin/log-viewer')->assertForbidden();
        $this->actingAs($admin)->get('/admin/log-viewer')->assertOk();

        $testLogName = 'test_grep_'.uniqid().'.log';
        $testLogPath = storage_path('logs'.DIRECTORY_SEPARATOR.$testLogName);
        file_put_contents($testLogPath, "[2026-12-19 10:00:00] production.INFO: otra linea\n[2026-12-19 10:05:00] production.INFO: data {\"control_code\":\"9988776\"}\n");

        try {
            \Livewire\Livewire::actingAs($admin)
                ->test(\App\Filament\Pages\LogViewer::class)
                ->set('selectedFile', $testLogName)
                ->set('query', '9988776')
                ->call('search')
                ->assertSet('totalMatched', 1)
                ->assertSee('9988776');
        } finally {
            @unlink($testLogPath);
        }
    }

    public function test_only_admin_can_access_manual_register_participant_and_submit_json(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $subadmin = User::factory()->create(['role' => 'subadmin']);

        $this->actingAs($subadmin)->get('/admin/manual-register-participant')->assertForbidden();
        $this->actingAs($admin)->get('/admin/manual-register-participant')->assertOk();

        $logLine = '[2026-12-19 10:00:00] production.INFO: data '.json_encode([
            'data' => [
                'name' => 'PRUEBA MANUAL JSON',
                'cellphone' => '70011223',
                'ci_number' => '99887711',
                'city' => 'Santa Cruz',
                'city_agency' => 'EL TROMPILLO #554',
                'total_amount' => 2800,
                'invoice_number' => 1209999,
                'invoice_url' => 'https://siat.impuestos.gob.bo/consulta/QR?nit=1027967025&cuf=TEST&numero=1209999&t=1',
                'sale_date' => '2026-12-19T10:00:00-04:00',
                'document_type' => 'CI',
                'business_unit' => 'RET',
                'control_code' => 'TESTJSON9988',
                'sale_type' => 'CONTADO',
                'sale_items' => [
                    [
                        'code_brand' => 1,
                        'name' => 'Producto Test JSON',
                        'amount' => 2800,
                        'quantity' => 1,
                        'category' => 100,
                    ],
                ],
            ],
        ]);

        \Livewire\Livewire::actingAs($admin)
            ->test(\App\Filament\Pages\ManualRegisterParticipant::class)
            ->set('jsonInput', $logLine)
            ->call('submit')
            ->assertSet('isSuccess', true);

        $this->assertDatabaseHas('sales', ['control_code' => 'TESTJSON9988']);
        $this->assertDatabaseHas('forms', [
            'control_code' => 'TESTJSON9988',
            'sphere_color' => 'Roja',
            'sphere_tier' => 'T1',
            'status' => 'registered',
        ]);
    }

    public function test_only_admin_can_access_invoice_photo_extractor_and_register_json(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $subadmin = User::factory()->create(['role' => 'subadmin']);

        $this->actingAs($subadmin)->get('/admin/invoice-photo-extractor')->assertForbidden();
        $this->actingAs($admin)->get('/admin/invoice-photo-extractor')->assertOk();

        $json = json_encode([
            'name' => 'PRUEBA FOTO FACTURA',
            'cellphone' => '70044556',
            'ci_number' => '99887722',
            'city' => 'Santa Cruz',
            'city_agency' => 'ALMACEN 101044',
            'total_amount' => 3500,
            'invoice_number' => 1208888,
            'invoice_url' => 'https://siat.impuestos.gob.bo/consulta/QR?nit=1027967025&cuf=TEST2&numero=1208888&t=1',
            'sale_date' => '2026-12-19T11:00:00-04:00',
            'document_type' => 'CI',
            'business_unit' => 'RET',
            'control_code' => 'TESTFOTO9988',
            'sale_type' => 'CONTADO',
            'sale_items' => [
                [
                    'code_brand' => 0,
                    'name' => 'Producto Factura Foto',
                    'amount' => 3500,
                    'quantity' => 1,
                    'category' => 0,
                ],
            ],
        ]);

        \Livewire\Livewire::actingAs($admin)
            ->test(\App\Filament\Pages\InvoicePhotoExtractor::class)
            ->set('generatedJson', $json)
            ->call('registerFromJson')
            ->assertSet('isSuccess', true);

        $this->assertDatabaseHas('sales', ['control_code' => 'TESTFOTO9988']);
        $this->assertDatabaseHas('forms', [
            'control_code' => 'TESTFOTO9988',
            'sphere_color' => 'Plateada',
            'sphere_tier' => 'T2',
            'status' => 'registered',
        ]);
    }

    public function test_only_nataly_can_access_sheet_reconciliation_and_match_records(): void
    {
        $branch = \App\Models\Branch::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'name' => 'Sucursal Nataly Test',
            'city' => 'Santa Cruz',
            'channel' => 'RETAIL',
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $subadmin = User::factory()->create(['role' => 'subadmin', 'branch_id' => $branch->id]);
        $nataly = User::factory()->create([
            'email' => 'montenegropenanataly@gmail.com',
            'role' => 'subadmin',
            'branch_id' => $branch->id,
        ]);

        // Solo Nataly puede acceder (ni admin ni otro subadmin)
        $this->actingAs($admin)->get('/admin/sheet-reconciliation')->assertForbidden();
        $this->actingAs($subadmin)->get('/admin/sheet-reconciliation')->assertForbidden();
        $this->actingAs($nataly)->get('/admin/sheet-reconciliation')->assertOk();

        $prize100 = \App\Models\Prize::create(['name' => 'Premio 100 Bs', 'amount' => 100, 'active' => true]);
        \App\Models\PrizeStockHistory::create([
            'prize_id' => $prize100->id,
            'branch_id' => $branch->id,
            'quantity' => 10,
            'type' => 'addition',
        ]);

        $participant = \App\Models\Participant::create([
            'name' => 'Cliente Hoja',
            'ci_number' => '5856490',
            'cellphone' => '70000001',
            'city' => 'Santa Cruz',
            'document_type' => 'CI',
            'date' => '2026-12-22',
            'time' => '15:00:00',
        ]);

        $saleDelivered = \App\Models\Sale::create([
            'participant_id' => $participant->id,
            'name' => 'Cliente Hoja 1',
            'city_agency' => 'TEST',
            'sale_date' => '2026-12-22T15:00:00-04:00',
            'control_code' => 'HOJA-CTRL-1',
            'business_unit' => 'RET',
            'quantity_items' => 1,
            'total_amount' => 3200,
            'invoice_number' => 4721019,
            'sale_type' => 'CONTADO',
        ]);

        \App\Models\Form::create([
            'participant_id' => $participant->id,
            'sale_id' => $saleDelivered->id,
            'name' => 'Cliente Hoja 1',
            'ci_number' => '5856490',
            'city' => 'Santa Cruz',
            'control_code' => 'HOJA-CTRL-1',
            'business_unit' => 'RET',
            'sphere_color' => 'Plateada',
            'sphere_tier' => 'T2',
            'status' => 'delivered',
            'branch_id' => $branch->id,
            'prize_id' => $prize100->id,
            'type' => 'dismac',
        ]);

        $salePending = \App\Models\Sale::create([
            'participant_id' => $participant->id,
            'name' => 'Cliente Hoja 2',
            'city_agency' => 'TEST',
            'sale_date' => '2026-12-22T16:00:00-04:00',
            'control_code' => 'HOJA-CTRL-2',
            'business_unit' => 'RET',
            'quantity_items' => 1,
            'total_amount' => 3200,
            'invoice_number' => 1614372,
            'sale_type' => 'CONTADO',
        ]);

        $pendingForm = \App\Models\Form::create([
            'participant_id' => $participant->id,
            'sale_id' => $salePending->id,
            'name' => 'Cliente Hoja 2',
            'ci_number' => '1108847',
            'city' => 'Santa Cruz',
            'control_code' => 'HOJA-CTRL-2',
            'business_unit' => 'RET',
            'sphere_color' => 'Plateada',
            'sphere_tier' => 'T2',
            'status' => 'registered',
            'type' => 'dismac',
        ]);

        $component = \Livewire\Livewire::actingAs($nataly)
            ->test(\App\Filament\Pages\SheetReconciliation::class)
            ->call('setExtractedData', '2026-12-22', [
                ['invoice_number' => '4721019', 'ci_number' => '5856490', 'sphere_color' => 'Plateada', 'prize_label' => '100 Bs'],
                ['invoice_number' => '1614372', 'ci_number' => '1108847', 'sphere_color' => 'Plateada', 'prize_label' => '100 Bs'],
                ['invoice_number' => '9999999', 'ci_number' => '9999999', 'sphere_color' => 'Dorada', 'prize_label' => '500 Bs'],
            ])
            ->call('verifyCurrentSheet')
            ->assertSet('lastSheetSummary.delivered', 1)
            ->assertSet('lastSheetSummary.pending_delivery', 1)
            ->assertSet('lastSheetSummary.not_found', 1);

        $sheetId = $component->get('lastSheetSummary.id');
        $component->call('completePendingForm', $sheetId, 1);

        $freshPending = $pendingForm->fresh();
        $this->assertEquals('delivered', $freshPending->status);
        $this->assertEquals($prize100->id, $freshPending->prize_id);
        $this->assertEquals($branch->id, $freshPending->branch_id);
        $this->assertEquals(9, \App\Models\PrizeBranch::where('branch_id', $branch->id)->where('prize_id', $prize100->id)->value('stock'));
    }
}

