<?php

namespace Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Mail;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\EmailTemplateResource;
use Tapp\FilamentMailBuilder\Mail\TemplateMailable;
use Tapp\FilamentMailBuilder\Models\EmailTemplate;
use Tapp\FilamentMailBuilder\Rendering\TemplateRenderer;

class EditEmailTemplate extends EditRecord
{
    protected static string $resource = EmailTemplateResource::class;

    /**
     * @var array<string, mixed>
     */
    public array $previewSampleData = [];

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $this->previewSampleData = config('filament-mail-builder.preview_sample_data', []);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')
                ->label('Preview')
                ->icon('heroicon-o-eye')
                ->modalHeading(fn (): string => 'Preview: '.$this->getRecord()->name)
                ->modalWidth(Width::FiveExtraLarge)
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close')
                ->form([
                    Textarea::make('sample_data_json')
                        ->label('Sample data (JSON object)')
                        ->helperText('Edit and blur to refresh the preview below.')
                        ->rows(5)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (?string $state): void {
                            $decoded = json_decode((string) $state, true);
                            if (is_array($decoded)) {
                                $this->previewSampleData = $decoded;
                            }
                        })
                        ->default(fn (): string => json_encode(
                            $this->previewSampleData,
                            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
                        )),
                ])
                // Form (sample data) renders first; preview sections follow underneath.
                ->modalContentFooter(fn (): View => $this->previewView()),
            Action::make('sendTest')
                ->label('Send test')
                ->icon('heroicon-o-paper-airplane')
                ->form([
                    TextInput::make('email')
                        ->email()
                        ->required()
                        ->label('Recipient'),
                    Textarea::make('sample_data_json')
                        ->label('Sample data (JSON object)')
                        ->rows(6)
                        ->default(fn (): string => json_encode(
                            $this->previewSampleData,
                            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
                        )),
                ])
                ->action(function (array $data): void {
                    $sample = json_decode((string) ($data['sample_data_json'] ?? '{}'), true);
                    if (! is_array($sample)) {
                        Notification::make()
                            ->title('Sample data must be a JSON object')
                            ->danger()
                            ->send();

                        return;
                    }

                    /** @var EmailTemplate $record */
                    $record = $this->getRecord();

                    Mail::to($data['email'])->send(new TemplateMailable($record, $sample));

                    Notification::make()
                        ->title('Test email sent')
                        ->success()
                        ->send();
                }),
            Action::make('duplicate')
                ->label('Duplicate')
                ->icon('heroicon-o-document-duplicate')
                ->requiresConfirmation()
                ->action(function (): void {
                    /** @var EmailTemplate $record */
                    $record = $this->getRecord();
                    $copy = $record->duplicate();

                    Notification::make()
                        ->title('Template duplicated')
                        ->success()
                        ->send();

                    $this->redirect(EmailTemplateResource::getUrl('edit', ['record' => $copy]));
                }),
            DeleteAction::make(),
        ];
    }

    protected function previewView(): View
    {
        /** @var EmailTemplate $record */
        $record = $this->getRecord();
        $rendered = app(TemplateRenderer::class)->render($record, $this->previewSampleData);

        return view('filament-mail-builder::filament.preview', [
            'subject' => $rendered['subject'],
            'previewText' => $rendered['preview_text'],
            'html' => $rendered['html'],
            'text' => $rendered['text'],
        ]);
    }
}
