<?php

namespace Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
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
use Tapp\FilamentMailBuilder\Editing\BlockKind;
use Tapp\FilamentMailBuilder\Editing\ContentBlock;
use Tapp\FilamentMailBuilder\Editing\ContentBlockList;
use Tapp\FilamentMailBuilder\Editing\ContentBlocks;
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
 * Content editing for people. Headings, paragraphs and buttons in the email's content list can be edited, added,
 * moved and deleted. Other text stays in place and can be edited. The result is saved as a new draft through the same
 * save path and lint as MCP. Layout, colors, logo and footer stay with the agent.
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

        $this->form->fill([
            'regions' => collect($this->regions())
                ->mapWithKeys(fn (TextRegion $region): array => [$region->key => TextRegions::toEditor($region->inner, $this->variables())])
                ->all(),
            'blocks' => array_map(fn (ContentBlock $block, int $index): array => [
                'type' => $block->kind->value,
                'data' => ['source' => $index, 'text' => TextRegions::toEditor($block->text, $this->variables()), 'href' => $block->link()],
            ], $this->blockList()->blocks ?? [], array_keys($this->blockList()->blocks ?? [])),
        ]);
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
        $list = $this->blockList();
        $editor = fn (TextRegion $region): RichEditor => $this->textEditor("regions.{$region->key}", $region->allowsLinks())->label($region->label);
        $before = array_filter($this->regions(), fn (TextRegion $region): bool => $list === null || $region->start < $list->start);
        $after = array_filter($this->regions(), fn (TextRegion $region): bool => $list !== null && $region->start >= $list->end);

        return $schema->components([
            ...array_map($editor, array_values($before)),
            ...($list === null ? [] : [$this->blocksBuilder()]),
            ...array_map($editor, array_values($after)),
        ]);
    }

    protected function blocksBuilder(): Builder
    {
        $variables = array_map(fn (string $name): string => '{{ '.$name.' }}', $this->variables());

        return Builder::make('blocks')
            ->label('Content')
            ->blocks([
                Block::make(BlockKind::Heading->value)->label(BlockKind::Heading->label())->schema([
                    Hidden::make('source'),
                    $this->textEditor('text', true)->hiddenLabel(),
                ]),
                Block::make(BlockKind::Paragraph->value)->label(BlockKind::Paragraph->label())->schema([
                    Hidden::make('source'),
                    $this->textEditor('text', true)->hiddenLabel(),
                ]),
                Block::make(BlockKind::Button->value)->label(BlockKind::Button->label())->schema([
                    Hidden::make('source'),
                    $this->textEditor('text', false)->label('Label'),
                    TextInput::make('href')
                        ->label('Link')
                        ->placeholder('https://… or a variable')
                        ->datalist($variables)
                        ->helperText($variables === [] ? 'A full https:// address.' : 'A full https:// address, or one of: '.implode(', ', $variables).'.')
                        ->live(debounce: 600),
                ]),
            ])
            ->reorderableWithButtons()
            ->addActionLabel('Add block')
            ->blockNumbers(false)
            ->live();
    }

    protected function textEditor(string $name, bool $links): RichEditor
    {
        $tags = array_combine($this->variables(), $this->variables());

        return RichEditor::make($name)
            ->toolbarButtons([$links ? ['bold', 'italic', 'link'] : ['bold', 'italic'], ['mergeTags']])
            ->plugins([new VariablesRichContentPlugin])
            ->mergeTags($tags)
            ->live(debounce: 600);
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
                    ->description('Updates as you edit. Open Variables in a field\'s toolbar to insert one, and drag a chip to move it.')
                    ->schema([
                        View::make('filament-mail-builder::filament.edit-preview')->viewData(fn (): array => $this->previewData()),
                    ]),
            ]),
        ]);
    }

    public function save(): void
    {
        $this->lintErrors = $this->linkErrors();
        $base = $this->base();

        if ($this->lintErrors !== []) {
            return;
        }

        try {
            $saved = app(TemplateVersions::class)->save(
                $this->template()->key,
                $base->subject,
                $this->composedHtml(),
                ($this->changesBlocks() ? 'Blocks' : 'Text').' edited by '.(auth()->user()?->name ?? 'an admin'),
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
        $state = $this->form->getState();
        /** @var array<string, string|null> $edits */
        $edits = $state['regions'] ?? [];
        $html = $this->base()->html;
        $list = $this->blockList();

        if ($list === null) {
            return TextRegions::apply($html, $this->regions(), $edits, $this->variables());
        }

        $html = TextRegions::apply($html, array_values(array_filter($this->regions(), fn (TextRegion $r): bool => $r->start >= $list->end)), $edits, $this->variables());
        $html = ContentBlocks::apply($html, $list, $this->items($state), $this->variables());

        return TextRegions::apply($html, array_values(array_filter($this->regions(), fn (TextRegion $r): bool => $r->start < $list->start)), $edits, $this->variables());
    }

    /**
     * @param  array<string, mixed>  $state
     * @return list<array{kind: BlockKind, source: int|null, text: string|null, href: string|null}>
     */
    protected function items(array $state): array
    {
        /** @var array<array-key, array{type: string, data?: array<string, mixed>}> $blocks */
        $blocks = $state['blocks'] ?? [];

        return array_values(array_map(fn (array $block): array => [
            'kind' => BlockKind::from($block['type']),
            'source' => is_numeric($block['data']['source'] ?? null) ? (int) $block['data']['source'] : null,
            'text' => is_string($block['data']['text'] ?? null) ? $block['data']['text'] : null,
            'href' => is_string($block['data']['href'] ?? null) ? $block['data']['href'] : null,
        ], $blocks));
    }

    /**
     * Button links are checked here rather than as field rules, so the live preview keeps rendering while one is
     * half typed.
     *
     * @return list<string>
     */
    protected function linkErrors(): array
    {
        if ($this->blockList() === null) {
            return [];
        }

        $buttons = array_values(array_filter($this->items($this->form->getState()), fn (array $item): bool => $item['kind'] === BlockKind::Button));
        $allowed = $this->variables() === [] ? 'a full http(s) address' : 'a full http(s) address or one of '.implode(', ', array_map(fn (string $v): string => '{{ '.$v.' }}', $this->variables()));
        $errors = [];

        foreach ($buttons as $i => $button) {
            if (ContentBlocks::href((string) $button['href'], $this->variables()) === null) {
                $errors[] = 'Button '.($i + 1).' link must be '.$allowed.'.';
            }
        }

        return $errors;
    }

    protected function changesBlocks(): bool
    {
        $list = $this->blockList();

        if ($list === null) {
            return false;
        }

        $items = $this->items($this->form->getState());

        if (array_column($items, 'source') !== array_keys($list->blocks)) {
            return true;
        }

        foreach ($items as $i => $item) {
            if ($item['kind'] === BlockKind::Button && trim((string) $item['href']) !== $list->blocks[$i]->link()) {
                return true;
            }
        }

        return false;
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
        $list = $this->blockList();

        return array_values(array_filter(TextRegions::find($this->base()->html), fn (TextRegion $region): bool => $list === null || ! $list->contains($region)));
    }

    protected function blockList(): ?ContentBlockList
    {
        return ContentBlocks::find($this->base()->html);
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
