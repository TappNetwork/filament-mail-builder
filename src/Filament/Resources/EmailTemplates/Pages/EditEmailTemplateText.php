<?php

namespace Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Tapp\FilamentMailBuilder\Editing\TextRegion;
use Tapp\FilamentMailBuilder\Editing\TextRegions;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\EmailTemplateResource;
use Tapp\FilamentMailBuilder\Filament\VariablesRichContentPlugin;
use Tapp\FilamentMailBuilder\Linting\LintFailed;
use Tapp\FilamentMailBuilder\Models\EmailTemplate;
use Tapp\FilamentMailBuilder\Models\EmailTemplateVersion;
use Tapp\FilamentMailBuilder\Preview\PreviewFrame;
use Tapp\FilamentMailBuilder\Preview\PreviewVariables;
use Tapp\FilamentMailBuilder\Rendering\HtmlRenderer;
use Tapp\FilamentMailBuilder\Templates\TemplateRegistry;
use Tapp\FilamentMailBuilder\Templates\TemplateVersions;

/**
 * Text-only editing for people. Edits the latest version's text regions and saves the result as a new draft through
 * the same save path and lint as MCP. Layout, colors and structure stay with the agent.
 *
 * @property-read Schema $form
 */
class EditEmailTemplateText extends Page
{
    use InteractsWithRecord;

    protected static string $resource = EmailTemplateResource::class;

    private const MERGE_TAGS_LABEL = 'filament-forms::components.rich_editor.tools.merge_tags';

    public int $baseNumber = 0;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * @var list<string>
     */
    public array $lintErrors = [];

    /**
     * Filament words its variable button and panel "Merge tags". Editors know them as variables. Livewire runs boot()
     * on every request, so the label survives each preview refresh.
     */
    public function boot(): void
    {
        $translator = app('translator');
        $translator->get(self::MERGE_TAGS_LABEL);
        $translator->addLines(['components.rich_editor.tools.merge_tags' => 'Variables'], app()->getLocale(), 'filament-forms');
    }

    public static function canAccess(array $parameters = []): bool
    {
        return EmailTemplateResource::canEditText();
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        $base = $this->template()->versions()->first();
        abort_if($base === null, 404);
        $this->baseNumber = $base->number;

        $this->form->fill(['regions' => collect($this->regions())
            ->mapWithKeys(fn (TextRegion $region): array => [$region->key => TextRegions::toEditor($region->inner, $this->variables())])
            ->all()]);
    }

    public function getTitle(): string
    {
        return 'Edit text: '.$this->template()->name;
    }

    public function getSubheading(): string
    {
        return "Starts from v{$this->baseNumber} and saves a new draft. Recipients keep getting the live version until someone publishes the draft.";
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        $tags = array_combine($this->variables(), $this->variables());

        return $schema->components(array_map(
            fn (TextRegion $region): RichEditor => RichEditor::make("regions.{$region->key}")
                ->label($region->label)
                ->toolbarButtons([$region->allowsLinks() ? ['bold', 'italic', 'link'] : ['bold', 'italic'], ['mergeTags']])
                ->plugins([new VariablesRichContentPlugin])
                ->mergeTags($tags)
                ->activePanel($tags === [] ? null : 'mergeTags')
                ->live(debounce: 600),
            $this->regions(),
        ));
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament-mail-builder::filament.lint-errors')->viewData(fn (): array => ['errors' => $this->lintErrors]),
            Grid::make(['default' => 1, 'lg' => 2])->schema([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')->label('Save draft')->submit('save'),
                            Action::make('cancel')->label('Cancel')->color('gray')->url(fn (): string => ViewEmailTemplate::getUrl(['record' => $this->record])),
                        ])->alignment(Alignment::Start)->key('form-actions'),
                    ]),
                Section::make('Preview')
                    ->description('Updates as you edit. Drag a variable chip to move it, or drag one in from the list beside each field.')
                    ->schema([
                        View::make('filament-mail-builder::filament.edit-preview')->viewData(fn (): array => $this->previewData()),
                    ]),
            ]),
        ]);
    }

    public function save(): void
    {
        $this->lintErrors = [];
        $base = $this->base();

        try {
            $saved = app(TemplateVersions::class)->save(
                $this->template()->key,
                $base->subject,
                $this->composedHtml(),
                'Text edited by '.(auth()->user()?->name ?? 'an admin'),
                ($id = auth()->id()) === null ? null : (int) $id,
            );
        } catch (LintFailed $exception) {
            $this->lintErrors = $exception->result->errors;

            return;
        }

        if (! $saved->created) {
            Notification::make()->title('No text changed')->body("This text matches v{$saved->version->number}, so nothing was saved.")->warning()->send();

            return;
        }

        Notification::make()->title("Saved draft v{$saved->version->number}")->body('Recipients still get the live version.')->success()->send();

        $this->redirect(ViewEmailTemplate::getUrl(['record' => $this->record]));
    }

    protected function composedHtml(): string
    {
        /** @var array<string, string|null> $edits */
        $edits = $this->form->getState()['regions'] ?? [];

        return TextRegions::apply($this->base()->html, $this->regions(), $edits, $this->variables());
    }

    /**
     * @return array{modes: array<string, array{subject: string, html: string}>, key: string}
     */
    protected function previewData(): array
    {
        $html = $this->composedHtml();
        $registry = app(TemplateRegistry::class);
        $key = $this->template()->key;
        $sample = $registry->has($key) ? $registry->get($key)->sampleData() : [];

        $modes = [];
        foreach (['highlighted' => PreviewVariables::Highlighted, 'raw' => PreviewVariables::Raw] as $mode => $variables) {
            $rendered = app(HtmlRenderer::class)->preview($this->base()->subject, $html, $sample, $variables);
            $modes[$mode] = ['subject' => $rendered->subject, 'html' => PreviewFrame::linksOpenInNewTab($rendered->html)];
        }

        return ['modes' => $modes, 'key' => md5($html)];
    }

    /**
     * @return list<TextRegion>
     */
    protected function regions(): array
    {
        return TextRegions::find($this->base()->html);
    }

    /**
     * @return list<string>
     */
    protected function variables(): array
    {
        $registry = app(TemplateRegistry::class);

        return $registry->has($this->template()->key) ? array_keys($registry->get($this->template()->key)->variables) : [];
    }

    protected function base(): EmailTemplateVersion
    {
        return $this->template()->versions()->where('number', $this->baseNumber)->firstOrFail();
    }

    protected function template(): EmailTemplate
    {
        /** @var EmailTemplate */
        return $this->getRecord();
    }
}
