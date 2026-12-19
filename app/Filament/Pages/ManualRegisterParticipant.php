<?php

namespace App\Filament\Pages;

use App\Http\Requests\RegisterParticipantRequest;
use App\Repositories\ParticipantService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Validator;

class ManualRegisterParticipant extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-code-bracket-square';

    protected static ?string $navigationGroup = 'Herramientas Admin';

    protected static ?string $navigationLabel = 'Registrar Participante (JSON)';

    protected static ?string $title = 'Registrar Participante Manual (JSON)';

    protected static ?int $navigationSort = 11;

    protected static string $view = 'filament.pages.manual-register-participant';

    public string $jsonInput = '';

    public ?string $responseJson = null;

    public ?bool $isSuccess = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function loadSample(): void
    {
        $this->jsonInput = json_encode([
            'name' => 'EJEMPLO CLIENTE',
            'cellphone' => '70000000',
            'ci_number' => '1234567',
            'city' => 'Santa Cruz',
            'city_agency' => 'EL TROMPILLO #554',
            'total_amount' => 2800,
            'invoice_number' => 1208160,
            'invoice_url' => 'https://siat.impuestos.gob.bo/consulta/QR?nit=1027967025&cuf=...&numero=1208160&t=1',
            'sale_date' => now('America/La_Paz')->toIso8601String(),
            'document_type' => 'CI',
            'business_unit' => 'RET',
            'control_code' => '3759772',
            'sale_type' => 'CONTADO',
            'sale_items' => [
                [
                    'code_brand' => 1,
                    'name' => 'Producto ejemplo',
                    'amount' => 2800,
                    'quantity' => 1,
                    'category' => 100,
                ],
            ],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function submit(ParticipantService $participantService): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->responseJson = null;
        $this->isSuccess = null;

        $raw = trim($this->jsonInput);
        if ($raw === '') {
            Notification::make()->title('Pega un JSON válido primero')->warning()->send();

            return;
        }

        // Permitir pegar directamente una línea de laravel.log (ej: ... data {"data":{...}})
        $firstBrace = strpos($raw, '{');
        if ($firstBrace !== false && $firstBrace > 0) {
            $raw = substr($raw, $firstBrace);
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            $this->isSuccess = false;
            $this->responseJson = json_encode([
                'process' => false,
                'message' => 'JSON inválido: '.json_last_error_msg(),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

            Notification::make()->title('JSON inválido')->danger()->send();

            return;
        }

        // Si viene envuelto en {"data": {...}} como en el log de producción, desenvolverlo
        if (isset($decoded['data']) && is_array($decoded['data']) && ! isset($decoded['ci_number'])) {
            $decoded = $decoded['data'];
        }

        $formRequest = new RegisterParticipantRequest();
        $validator = Validator::make($decoded, $formRequest->rules(), $formRequest->messages());

        if ($validator->fails()) {
            $this->isSuccess = false;
            $this->responseJson = json_encode([
                'process' => false,
                'message' => 'Error en el envío de parámetros',
                'errors' => $validator->errors()->all(),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

            Notification::make()->title('Error de validación')->danger()->send();

            return;
        }

        try {
            $result = $participantService->registerParticipant($decoded);
            $this->isSuccess = true;
            $this->responseJson = json_encode([
                'process' => true,
                'message' => 'Participante registrado con éxito.',
                'data' => $result,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            Notification::make()
                ->title('Participante registrado')
                ->body('La venta y el formulario se registraron correctamente.')
                ->success()
                ->send();
        } catch (\Throwable $e) {
            $this->isSuccess = false;
            $this->responseJson = json_encode([
                'process' => false,
                'message' => 'Error al crear el participante',
                'error' => $e->getMessage(),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            Notification::make()
                ->title('Error al registrar')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }
}
