<?php

namespace Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Pages;

use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\EmailTemplateResource;
use Tapp\FilamentMailBuilder\Models\EmailTemplate;
use Tapp\FilamentMailBuilder\Models\EmailTemplateVersion;
use Tapp\FilamentMailBuilder\Preview\PreviewVariables;
use Tapp\FilamentMailBuilder\Rendering\ContentHash;
use Tapp\FilamentMailBuilder\Rendering\HtmlRenderer;
use Tapp\FilamentMailBuilder\Templates\TemplateRegistry;

/**
 * Display only. One page per template: what is live and the latest draft when it differs, then the version history,
 * where any version opens as a preview. Every change goes through the MCP tools.
 */
class ViewEmailTemplate extends ViewRecord
{
    protected static string $resource = EmailTemplateResource::class;

    #[Url]
    public ?int $version = null;

    /**
     * @var array<int, array<string, array{subject: string, html: string}>>
     */
    protected array $renderedModes = [];

    public function getTitle(): string
    {
        return $this->getRecordTitle();
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedSchema::make('infolist'),
            View::make('filament-mail-builder::filament.current')
                ->viewData(fn (): array => $this->currentViewData()),
            View::make('filament-mail-builder::filament.history')
                ->viewData(fn (): array => $this->historyViewData()),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function currentViewData(): array
    {
        $live = $this->versions->firstWhere('id', $this->template()->published_version_id);
        $latest = $this->versions->first();

        return [
            'hasVersions' => $this->versions->isNotEmpty(),
            'live' => $live ? $this->describe($live) : null,
            'draft' => $latest && $latest->isNot($live) ? $this->describe($latest) : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function historyViewData(): array
    {
        $selected = $this->versions->firstWhere('number', $this->version);

        return [
            'versions' => $this->versions->map(fn (EmailTemplateVersion $version): array => $this->describe($version, withModes: false))->all(),
            'selected' => $selected ? $this->describe($selected) : null,
        ];
    }

    /**
     * @return array{id: int, number: int, status: string, saved: string|null, note: string|null, modes: array<string, array{subject: string, html: string}>|null}
     */
    protected function describe(EmailTemplateVersion $version, bool $withModes = true): array
    {
        return [
            'id' => $version->id,
            'number' => $version->number,
            'status' => $this->statusOf($version),
            'saved' => $version->created_at?->timezone(EmailTemplateResource::displayTimezone())->format(EmailTemplateResource::DATE_TIME_FORMAT),
            'note' => $version->note,
            'modes' => $withModes ? $this->previewModes($version) : null,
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

    /**
     * @return array<string, array{subject: string, html: string}>
     */
    protected function previewModes(EmailTemplateVersion $version): array
    {
        if (isset($this->renderedModes[$version->id])) {
            return $this->renderedModes[$version->id];
        }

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

        return $this->renderedModes[$version->id] = $modes;
    }

    protected function statusOf(EmailTemplateVersion $version): string
    {
        return match (true) {
            $this->template()->published_version_id === $version->id => 'Live',
            $version->published_at !== null => 'Previous',
            default => 'Draft',
        };
    }

    protected function template(): EmailTemplate
    {
        /** @var EmailTemplate */
        return $this->getRecord();
    }
}
