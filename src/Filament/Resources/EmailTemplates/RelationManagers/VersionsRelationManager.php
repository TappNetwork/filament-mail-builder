<?php

namespace Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\RelationManagers;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Tapp\FilamentMailBuilder\Models\EmailTemplate;
use Tapp\FilamentMailBuilder\Models\EmailTemplateVersion;
use Tapp\FilamentMailBuilder\Preview\PreviewVariables;
use Tapp\FilamentMailBuilder\Preview\TemplatePreview;
use Tapp\FilamentMailBuilder\Preview\TemplatePreviewer;
use Tapp\FilamentMailBuilder\Templates\TemplateDefinition;
use Tapp\FilamentMailBuilder\Templates\TemplateRegistry;
use Tapp\FilamentMailBuilder\Templates\TemplateVersions;

class VersionsRelationManager extends RelationManager
{
    protected static string $relationship = 'versions';

    protected static ?string $title = 'Versions';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('number')
            ->defaultSort('number', 'desc')
            ->columns([
                TextColumn::make('number')
                    ->label('Version')
                    ->formatStateUsing(fn (int $state): string => "v{$state}"),
                TextColumn::make('status')
                    ->badge()
                    ->state(fn (EmailTemplateVersion $record): string => $this->isLive($record) ? 'Published' : 'Draft')
                    ->color(fn (string $state): string => $state === 'Published' ? 'success' : 'gray'),
                TextColumn::make('subject')
                    ->limit(50),
                TextColumn::make('note')
                    ->limit(40)
                    ->placeholder('-'),
                TextColumn::make('content_hash')
                    ->label('Hash')
                    ->limit(12)
                    ->copyable()
                    ->fontFamily('mono'),
                TextColumn::make('created_at')
                    ->label('Saved')
                    ->dateTime(),
                TextColumn::make('published_at')
                    ->label('Last published')
                    ->dateTime()
                    ->placeholder('-'),
            ])
            ->recordActions([
                Action::make('preview')
                    ->icon('heroicon-o-eye')
                    ->modalHeading(fn (EmailTemplateVersion $record): string => "Preview v{$record->number}")
                    ->modalWidth(Width::FiveExtraLarge)
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close')
                    ->modalContent(fn (EmailTemplateVersion $record): View => $this->previewView($record)),
                Action::make('publish')
                    ->label(fn (EmailTemplateVersion $record): string => $this->isOlderThanLive($record) ? 'Roll back to this' : 'Publish')
                    ->icon('heroicon-o-rocket-launch')
                    ->color('primary')
                    ->authorize(fn (): bool => Gate::allows((string) config('filament-mail-builder.authorization.publish', 'publishEmailTemplate'), $this->owner()))
                    ->hidden(fn (EmailTemplateVersion $record): bool => $this->isLive($record))
                    ->requiresConfirmation()
                    ->modalDescription(fn (EmailTemplateVersion $record): string => "Recipients will get v{$record->number} from now on.")
                    ->action(function (EmailTemplateVersion $record): void {
                        app(TemplateVersions::class)->publish($this->owner()->key, $record->number, $record->content_hash);
                        $this->owner()->refresh();

                        Notification::make()
                            ->title("v{$record->number} is live")
                            ->success()
                            ->send();
                    }),
            ]);
    }

    protected function previewView(EmailTemplateVersion $version): View
    {
        $registry = app(TemplateRegistry::class);
        $owner = $this->owner();
        $definition = $registry->has($owner->key) ? $registry->get($owner->key) : new TemplateDefinition($owner->key, $owner->name, '', []);
        $render = fn (PreviewVariables $variables): TemplatePreview => app(TemplatePreviewer::class)->preview(
            $definition,
            $version->subject,
            $version->html,
            withImage: false,
            variables: $variables,
        );
        $highlighted = $render(PreviewVariables::Highlighted);
        $raw = $render(PreviewVariables::Raw);

        return view('filament-mail-builder::filament.preview', [
            'contentHash' => $highlighted->contentHash,
            'modes' => [
                'highlighted' => ['subject' => $highlighted->rendered->subject, 'html' => $highlighted->rendered->html, 'text' => $highlighted->rendered->text, 'url' => $highlighted->url],
                'raw' => ['subject' => $raw->rendered->subject, 'html' => $raw->rendered->html, 'text' => $raw->rendered->text, 'url' => $raw->url],
            ],
        ]);
    }

    protected function owner(): EmailTemplate
    {
        /** @var EmailTemplate */
        return $this->getOwnerRecord();
    }

    protected function isLive(EmailTemplateVersion $version): bool
    {
        return $this->owner()->published_version_id === $version->id;
    }

    protected function isOlderThanLive(EmailTemplateVersion $version): bool
    {
        $published = $this->owner()->publishedVersion;

        return $published !== null && $version->number < $published->number;
    }
}
