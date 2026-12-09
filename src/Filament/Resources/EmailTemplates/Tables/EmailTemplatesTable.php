<?php

namespace Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\EmailTemplateResource;

class EmailTemplatesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['publishedVersion', 'latestVersion']))
            ->columns([
                TextColumn::make('key')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('publishedVersion.number')
                    ->label('Published')
                    ->formatStateUsing(fn (int $state): string => "v{$state}")
                    ->placeholder('Not published'),
                TextColumn::make('latestVersion.number')
                    ->label('Latest')
                    ->formatStateUsing(fn (int $state): string => "v{$state}"),
                TextColumn::make('updated_at')
                    ->dateTime(EmailTemplateResource::DATE_TIME_FORMAT, EmailTemplateResource::displayTimezone())
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
