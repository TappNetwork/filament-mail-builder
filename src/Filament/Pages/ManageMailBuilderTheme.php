<?php

namespace Tapp\FilamentMailBuilder\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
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
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Tapp\FilamentMailBuilder\Support\ThemeRepository;
use Tapp\FilamentMailBuilder\Support\ThemeSchema;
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

    /**
     * Open to every panel user unless the app names a gate in filament-mail-builder.authorization.theme.
     */
    public static function canAccess(): bool
    {
        $gate = config('filament-mail-builder.authorization.theme');

        return ! is_string($gate) || $gate === '' || Gate::allows($gate);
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
                        static::field('content_width'),
                        static::field('font_size'),
                        static::field('background_color'),
                        static::field('body_color'),
                        static::field('text_color'),
                        static::field('muted_color'),
                        static::field('link_color'),
                        static::field('button_background'),
                        static::field('button_text'),
                        static::field('font_family')->columnSpanFull(),
                    ]),
                Section::make('Logo')
                    ->columns(2)
                    ->schema([
                        static::field('logo_url')->label('Logo URL')->columnSpanFull(),
                        static::field('logo_alt')->label('Logo alt'),
                        static::field('logo_width'),
                    ]),
                Section::make('Required footer')
                    ->schema([
                        Textarea::make('footer_html')
                            ->label('Footer HTML')
                            ->rows(3)
                            ->helperText('Shown wherever a template has {{ theme.footer }}. Saving applies it to live emails and previews at once.'),
                    ]),
            ]);
    }

    /**
     * Required and min/max come from ThemeSchema, the same rules save-theme-tool gets, so the two cannot drift.
     */
    protected static function field(string $key): TextInput|ColorPicker
    {
        $rules = ThemeSchema::definition()[$key];

        if ($rules['hex'] ?? false) {
            return ColorPicker::make($key)->hex()->required($rules['required'] ?? false);
        }

        $field = TextInput::make($key)->required($rules['required'] ?? false);

        if ($rules['type'] === 'integer') {
            $field->numeric()->minValue($rules['min'] ?? 1)->maxValue($rules['max'] ?? null);
        }

        return $field;
    }

    public function save(): void
    {
        try {
            app(ThemeRepository::class)->replace($this->form->getState());
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->title('Theme not saved')
                ->body($exception->getMessage())
                ->danger()
                ->send();

            return;
        }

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
