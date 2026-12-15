<?php

namespace Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates;

use BackedEnum;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Pages\EditEmailTemplateText;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Pages\ListEmailTemplates;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Pages\ViewEmailTemplate;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Tables\EmailTemplatesTable;
use Tapp\FilamentMailBuilder\Models\EmailTemplate;
use Tapp\FilamentMailBuilder\Templates\TemplateRegistry;
use UnitEnum;

/**
 * Agents design templates over MCP. People review versions here, edit text into a new draft, and publish a draft when
 * the app's gate allows it.
 */
class EmailTemplateResource extends Resource
{
    protected static ?string $model = EmailTemplate::class;

    public const DATE_TIME_FORMAT = 'M j, Y g:i A T';

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    /** Null gate: every panel user may edit text. */
    public static function canEditText(): bool
    {
        $gate = config('filament-mail-builder.authorization.edit');

        return ! is_string($gate) || $gate === '' || Gate::allows($gate);
    }

    /** Null gate: nobody publishes from the admin, so an app opts in to letting people reach recipients. */
    public static function canPublishFromAdmin(): bool
    {
        $gate = config('filament-mail-builder.authorization.publish');

        return is_string($gate) && $gate !== '' && Gate::allows($gate);
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return config('filament-mail-builder.navigation_group', 'Mail');
    }

    public static function getNavigationSort(): ?int
    {
        return config('filament-mail-builder.navigation_sort');
    }

    public static function getModelLabel(): string
    {
        return 'Email template';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Email templates';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TextEntry::make('description')
                    ->hiddenLabel()
                    ->state(fn (EmailTemplate $record): ?string => static::descriptionOf($record))
                    ->placeholder('The app no longer sends this email.'),
                TextEntry::make('key')
                    ->hiddenLabel()
                    ->fontFamily(FontFamily::Mono)
                    ->size(TextSize::ExtraSmall)
                    ->color('gray')
                    ->copyable(),
            ]);
    }

    public static function displayTimezone(): string
    {
        $timezone = config('filament-mail-builder.display_timezone');

        return is_string($timezone) && in_array($timezone, timezone_identifiers_list(), true) ? $timezone : (string) config('app.timezone');
    }

    protected static function descriptionOf(EmailTemplate $template): ?string
    {
        $registry = app(TemplateRegistry::class);

        if (! $registry->has($template->key)) {
            return null;
        }

        return $registry->get($template->key)->description ?: null;
    }

    public static function table(Table $table): Table
    {
        return EmailTemplatesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmailTemplates::route('/'),
            'view' => ViewEmailTemplate::route('/{record}'),
            'edit-text' => EditEmailTemplateText::route('/{record}/edit-text'),
        ];
    }
}
