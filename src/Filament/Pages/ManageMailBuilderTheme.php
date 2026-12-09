<?php

namespace Tapp\FilamentMailBuilder\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Icons\Heroicon;
use Tapp\FilamentMailBuilder\Support\ThemeRepository;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class ManageMailBuilderTheme extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static ?string $navigationLabel = 'Brand theme';

    protected static ?string $title = 'Brand theme';

    protected static ?string $slug = 'mail-builder-theme';

    protected static bool $isDiscovered = false;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return config('filament-mail-builder.navigation_group', 'Mail');
    }

    public static function getNavigationSort(): ?int
    {
        return (int) config('filament-mail-builder.navigation_sort', 50) + 1;
    }

    public function mount(): void
    {
        $this->form->fill(app(ThemeRepository::class)->resolved());
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Colors & layout')
                    ->columns(2)
                    ->schema([
                        TextInput::make('content_width')->numeric()->required()->minValue(1)->maxValue(800),
                        TextInput::make('font_size')->numeric()->required()->minValue(1)->maxValue(32),
                        TextInput::make('background_color')->required(),
                        TextInput::make('body_color')->required(),
                        TextInput::make('text_color')->required(),
                        TextInput::make('muted_color')->required(),
                        TextInput::make('link_color')->required(),
                        TextInput::make('button_background')->required(),
                        TextInput::make('button_text')->required(),
                        TextInput::make('font_family')->required()->columnSpanFull(),
                    ]),
                Section::make('Logo')
                    ->columns(2)
                    ->schema([
                        TextInput::make('logo_url')->label('Logo URL')->columnSpanFull(),
                        TextInput::make('logo_alt')->label('Logo alt'),
                        TextInput::make('logo_width')->numeric()->minValue(1)->maxValue(600),
                    ]),
                Section::make('Required footer')
                    ->schema([
                        Textarea::make('footer_html')
                            ->label('Footer HTML')
                            ->rows(3)
                            ->helperText('Required in every template. Agents copy it into their HTML, and the linter rejects HTML without its text.'),
                    ]),
            ]);
    }

    public function save(): void
    {
        app(ThemeRepository::class)->replace($this->form->getState());

        Notification::make()
            ->title('Brand theme saved')
            ->success()
            ->send();
    }

    /**
     * @return array<Action>
     */
    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Save theme')
                ->submit('save'),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getFormContentComponent(),
            ]);
    }

    public function getFormContentComponent(): Component
    {
        return Form::make([EmbeddedSchema::make('form')])
            ->id('form')
            ->livewireSubmitHandler('save')
            ->footer([
                Actions::make($this->getFormActions())
                    ->alignment(Alignment::Start)
                    ->key('form-actions'),
            ]);
    }
}
