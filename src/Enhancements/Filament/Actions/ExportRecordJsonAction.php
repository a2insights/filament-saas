<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\Filament\Actions;

use A2Insights\FilamentSaas\Enhancements\Support\RecordPageJsonExporter;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Resources\Resource;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportRecordJsonAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'export_record_json';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Exportar JSON')
            ->icon('heroicon-o-code-bracket-square')
            ->color('gray')
            ->badge('sa')
            ->badgeColor('danger')
            ->visible(static function (): bool {
                $user = Auth::user();

                if ($user === null || ! method_exists($user, 'hasRole')) {
                    return false;
                }

                return (bool) $user->hasRole('super_admin');
            })
            ->action(function (ViewRecord $livewire, RecordPageJsonExporter $exporter): StreamedResponse {
                $record = $livewire->getRecord();
                /** @var class-string<resource> $resource */
                $resource = $livewire::getResource();
                $payload = $exporter->export($record, $resource, $livewire);
                $routeKey = $record->getRouteKey();
                $routeKeyStr = is_scalar($routeKey) ? (string) $routeKey : '';
                $filename = Str::slug($resource::getModelLabel()) . '-' . $routeKeyStr . '.json';

                return response()->streamDownload(
                    static function () use ($payload): void {
                        echo json_encode(
                            $payload,
                            JSON_PRETTY_PRINT
                            | JSON_UNESCAPED_UNICODE
                            | JSON_UNESCAPED_SLASHES
                            | JSON_INVALID_UTF8_SUBSTITUTE
                            | JSON_THROW_ON_ERROR,
                        );
                    },
                    $filename,
                    ['Content-Type' => 'application/json; charset=UTF-8'],
                );
            });
    }
}
