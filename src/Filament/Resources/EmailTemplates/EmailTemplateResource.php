<?php

namespace Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Pages\CreateEmailTemplate;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Pages\EditEmailTemplate;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Pages\ListEmailTemplates;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Schemas\EmailTemplateForm;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Tables\EmailTemplatesTable;
use Tapp\FilamentMailBuilder\Models\EmailTemplate;
use UnitEnum;

class EmailTemplateResource extends Resource
{
    protected static ?string $model = EmailTemplate::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedEnvelope;

    public static function getNavigationGroup(): string | UnitEnum | null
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

    public static function form(Schema $schema): Schema
    {
        return EmailTemplateForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EmailTemplatesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmailTemplates::route('/'),
            'create' => CreateEmailTemplate::route('/create'),
            'edit' => EditEmailTemplate::route('/{record}/edit'),
        ];
    }
}
