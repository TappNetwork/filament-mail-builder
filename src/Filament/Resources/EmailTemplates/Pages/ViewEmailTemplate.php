<?php

namespace Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Pages;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\EmailTemplateResource;
use Tapp\FilamentMailBuilder\Models\EmailTemplate;
use Tapp\FilamentMailBuilder\Models\EmailTemplateVersion;
use Tapp\FilamentMailBuilder\Preview\PreviewVariables;
use Tapp\FilamentMailBuilder\Rendering\ContentHash;
use Tapp\FilamentMailBuilder\Rendering\HtmlRenderer;
use Tapp\FilamentMailBuilder\Templates\TemplateRegistry;
use Tapp\FilamentMailBuilder\Templates\TemplateVersions;

/**
 * One page per template: when it is sent, then the selected version rendered inline with Publish beside it.
 */
class ViewEmailTemplate extends ViewRecord
{
    protected static string $resource = EmailTemplateResource::class;

    #[Url]
    public ?int $version = null;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $this->version = $this->selectedVersion()?->number;
    }

    public function getTitle(): string
    {
        return $this->getRecordTitle();
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedSchema::make('infolist'),
            View::make('filament-mail-builder::filament.version')
                ->viewData(fn (): array => $this->versionViewData()),
        ]);
    }

    public function publishAction(): Action
    {
        return Action::make('publish')
            ->label(fn (array $arguments): string => $this->isOlderThanLive($this->versionFromArguments($arguments)) ? 'Roll back to this' : 'Publish')
            ->icon('heroicon-o-rocket-launch')
            ->authorize(fn (): bool => Gate::allows((string) config('filament-mail-builder.authorization.publish', 'publishEmailTemplate'), $this->template()))
            ->hidden(fn (array $arguments): bool => ! $this->canPublish($this->versionFromArguments($arguments)))
            ->requiresConfirmation()
            ->modalDescription(fn (array $arguments): string => 'Recipients will get v'.($this->versionFromArguments($arguments)?->number).' from now on.')
            ->action(function (array $arguments): void {
                $version = $this->versionFromArguments($arguments);

                if (! $this->canPublish($version)) {
                    return;
                }

                try {
                    app(TemplateVersions::class)->publish($this->template()->key, $version->number, (string) ($arguments['hash'] ?? ''));
                } catch (InvalidArgumentException $exception) {
                    Notification::make()->title('Not published')->body($exception->getMessage())->danger()->send();

                    return;
                }

                $this->template()->refresh();
                unset($this->versions);

                Notification::make()
                    ->title("v{$version->number} is live")
                    ->success()
                    ->send();
            });
    }

    /**
     * @return array<string, mixed>
     */
    protected function versionViewData(): array
    {
        $selected = $this->selectedVersion();

        return [
            'versions' => $this->versions->map(fn (EmailTemplateVersion $version): array => [
                'number' => $version->number,
                'label' => "v{$version->number} · {$this->statusOf($version)}",
            ])->all(),
            'selected' => $selected,
            'status' => $selected ? $this->statusOf($selected) : null,
            'saved' => $selected?->created_at?->timezone(EmailTemplateResource::displayTimezone())->format(EmailTemplateResource::DATE_TIME_FORMAT),
            'modes' => $selected ? $this->previewModes($selected) : null,
        ];
    }

    /**
     * @return Collection<int, EmailTemplateVersion>
     */
    #[Computed]
    public function versions(): Collection
    {
        return $this->template()->versions()->get();
    }

    protected function selectedVersion(): ?EmailTemplateVersion
    {
        return $this->versions->firstWhere('number', $this->version)
            ?? $this->versions->firstWhere('id', $this->template()->published_version_id)
            ?? $this->versions->first();
    }

    /**
     * @return array<string, array{subject: string, html: string}>
     */
    protected function previewModes(EmailTemplateVersion $version): array
    {
        $registry = app(TemplateRegistry::class);
        $key = $this->template()->key;
        $sampleData = $registry->has($key) ? $registry->get($key)->sampleData() : [];
        $subject = ContentHash::normalize($version->subject);
        $html = ContentHash::normalize($version->html);

        $modes = [];
        foreach (['highlighted' => PreviewVariables::Highlighted, 'raw' => PreviewVariables::Raw] as $mode => $variables) {
            $rendered = app(HtmlRenderer::class)->preview($subject, $html, $sampleData, $variables);
            $modes[$mode] = ['subject' => $rendered->subject, 'html' => $rendered->html];
        }

        return $modes;
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    protected function versionFromArguments(array $arguments): ?EmailTemplateVersion
    {
        return $this->versions->firstWhere('number', (int) ($arguments['version'] ?? 0));
    }

    protected function canPublish(?EmailTemplateVersion $version): bool
    {
        return $version !== null && ! $this->isLive($version);
    }

    protected function statusOf(EmailTemplateVersion $version): string
    {
        return match (true) {
            $this->isLive($version) => 'Live',
            $version->published_at !== null => 'Previous',
            default => 'Draft',
        };
    }

    protected function isLive(EmailTemplateVersion $version): bool
    {
        return $this->template()->published_version_id === $version->id;
    }

    protected function isOlderThanLive(?EmailTemplateVersion $version): bool
    {
        $live = $this->versions->firstWhere('id', $this->template()->published_version_id);

        return $version !== null && $live !== null && $version->number < $live->number;
    }

    protected function template(): EmailTemplate
    {
        /** @var EmailTemplate */
        return $this->getRecord();
    }
}
