<?php

namespace App\Filament\Pages;

use App\Http\Requests\RegisterParticipantRequest;
use App\Models\Branch;
use App\Repositories\ParticipantService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Validator;

class InvoicePhotoExtractor extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-camera';

    protected static ?string $navigationGroup = 'Herramientas Admin';

    protected static ?string $navigationLabel = 'Factura desde Foto';

    protected static ?string $title = 'Extraer Factura desde Foto (JSON)';

    protected static ?int $navigationSort = 12;

    protected static string $view = 'filament.pages.invoice-photo-extractor';

    public string $generatedJson = '';

    public ?string $responseJson = null;

    public ?bool $isSuccess = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function getBranchesList(): array
    {
        return Branch::query()
            ->orderBy('city')
            ->orderBy('name')
            ->get(['name', 'city'])
            ->map(fn ($b) => "{$b->name} ({$b->city})")
            ->all();
    }

    public function registerFromJson(ParticipantService $participantService): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->responseJson = null;
        $this->isSuccess = null;

        $decoded = json_decode(trim($this->generatedJson), true);
        if (! is_array($decoded)) {
            $this->isSuccess = false;
            $this->responseJson = json_encode([
                'process' => false,
                'message' => 'JSON inválido: '.json_last_error_msg(),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

            Notification::make()->title('JSON inválido')->danger()->send();

            return;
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

            Notification::make()->title('Faltan o hay campos inválidos')->danger()->send();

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
                ->body('La factura fue registrada correctamente en el sistema.')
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
