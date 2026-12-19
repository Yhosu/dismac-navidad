<?php

namespace App\Filament\Pages;

use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\File;

class LogViewer extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-document-magnifying-glass';

    protected static ?string $navigationGroup = 'Herramientas Admin';

    protected static ?string $navigationLabel = 'Buscar en Logs';

    protected static ?string $title = 'Buscador en Logs (Grep)';

    protected static ?int $navigationSort = 10;

    protected static string $view = 'filament.pages.log-viewer';

    public string $selectedFile = 'laravel.log';

    public string $query = '';

    public int $limit = 100;

    public bool $matchAllWords = true;

    public array $results = [];

    public int $totalMatched = 0;

    public ?string $fileSizeFormatted = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function mount(): void
    {
        $files = $this->getAvailableLogFiles();
        if (! in_array($this->selectedFile, $files, true) && ! empty($files)) {
            $this->selectedFile = $files[0];
        }
        $this->updateFileSize();
    }

    public function getAvailableLogFiles(): array
    {
        $logDir = storage_path('logs');
        if (! is_dir($logDir)) {
            return [];
        }

        $files = collect(File::files($logDir))
            ->filter(fn ($f) => strtolower($f->getExtension()) === 'log')
            ->sortByDesc(fn ($f) => $f->getMTime())
            ->map(fn ($f) => $f->getFilename())
            ->values()
            ->all();

        return $files;
    }

    public function updatedSelectedFile(): void
    {
        $this->updateFileSize();
    }

    protected function updateFileSize(): void
    {
        $path = $this->resolveLogPath();
        if ($path && is_file($path)) {
            $bytes = filesize($path) ?: 0;
            $this->fileSizeFormatted = $bytes >= 1048576
                ? number_format($bytes / 1048576, 2).' MB'
                : number_format($bytes / 1024, 1).' KB';
        } else {
            $this->fileSizeFormatted = 'No encontrado';
        }
    }

    protected function resolveLogPath(): ?string
    {
        $filename = basename($this->selectedFile);
        if (! str_ends_with(strtolower($filename), '.log')) {
            return null;
        }

        $fullPath = storage_path('logs'.DIRECTORY_SEPARATOR.$filename);

        return is_file($fullPath) ? $fullPath : null;
    }

    public function search(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->results = [];
        $this->totalMatched = 0;

        $term = trim($this->query);
        if ($term === '') {
            Notification::make()
                ->title('Ingresa una palabra o código para buscar')
                ->warning()
                ->send();

            return;
        }

        $path = $this->resolveLogPath();
        if (! $path) {
            Notification::make()
                ->title('Archivo de log no encontrado')
                ->danger()
                ->send();

            return;
        }

        $this->updateFileSize();
        $maxResults = max(10, min(500, $this->limit));
        $words = $this->matchAllWords
            ? array_values(array_filter(preg_split('/\s+/', $term) ?: []))
            : [$term];

        $handle = @fopen($path, 'rb');
        if (! $handle) {
            Notification::make()
                ->title('No se pudo abrir el archivo de log')
                ->danger()
                ->send();

            return;
        }

        $ring = [];
        $lineNumber = 0;

        try {
            while (($line = fgets($handle)) !== false) {
                $lineNumber++;
                $matched = true;
                foreach ($words as $word) {
                    if (stripos($line, $word) === false) {
                        $matched = false;
                        break;
                    }
                }

                if ($matched) {
                    $this->totalMatched++;
                    $ring[] = [
                        'line' => $lineNumber,
                        'text' => rtrim($line, "\r\n"),
                    ];
                    if (count($ring) > $maxResults) {
                        array_shift($ring);
                    }
                }
            }
        } finally {
            fclose($handle);
        }

        $this->results = array_reverse($ring);
    }
}
