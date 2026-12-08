<?php

namespace Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates;

use BackedEnum;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Pages\ListEmailTemplates;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Pages\ViewEmailTemplate;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\RelationManagers\VersionsRelationManager;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Tables\EmailTemplatesTable;
use Tapp\FilamentMailBuilder\Models\EmailTemplate;
use UnitEnum;

/**
 * Read-only: agents design templates over MCP. Admins review versions, publish and roll back here.
 */
class EmailTemplateResource extends Resource
{
    protected static ?string $model = EmailTemplate::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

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
            ->columns(3)
            ->components([
                TextEntry::make('key')->copyable(),
                TextEntry::make('name'),
                TextEntry::make('publishedVersion.number')
                    ->label('Published version')
                    ->placeholder('Not published. The app sends its fallback email.'),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            VersionsRelationManager::class,
        ];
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
        ];
    }
}
