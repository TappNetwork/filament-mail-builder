<?php

namespace Tapp\FilamentMailBuilder\Filament\Resources\EmailTemplates\Schemas;

use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EmailTemplateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Template')
                    ->columns(2)
                    ->schema([
                        TextInput::make('key')
                            ->label('Key')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->helperText('Machine id used when sending, e.g. auth.welcome')
                            ->maxLength(255),
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('subject')
                            ->required()
                            ->columnSpanFull()
                            ->helperText('Supports {{ variables }}')
                            ->maxLength(255),
                        TextInput::make('preview_text')
                            ->label('Preview text')
                            ->columnSpanFull()
                            ->helperText('Inbox snippet / preheader')
                            ->maxLength(255),
                    ]),
                Section::make('Variables')
                    ->schema([
                        Repeater::make('variables')
                            ->schema([
                                TextInput::make('name')
                                    ->required()
                                    ->regex('/^[a-zA-Z_][a-zA-Z0-9_]*$/')
                                    ->maxLength(64),
                                TextInput::make('default')
                                    ->label('Default')
                                    ->maxLength(255),
                            ])
                            ->columns(2)
                            ->defaultItems(0)
                            ->reorderable()
                            ->addActionLabel('Add variable'),
                    ]),
                Section::make('Blocks')
                    ->schema([
                        Builder::make('blocks')
                            ->blocks(self::blocks())
                            ->collapsible()
                            ->cloneable()
                            ->blockNumbers(false)
                            ->addActionLabel('Add block'),
                    ]),
            ]);
    }

    /**
     * @return list<Block>
     */
    public static function blocks(bool $allowColumns = true): array
    {
        $blocks = [
            Block::make('heading')
                ->schema([
                    TextInput::make('text')->required()->maxLength(255),
                    Select::make('level')
                        ->options([1 => 'H1', 2 => 'H2', 3 => 'H3'])
                        ->default(1)
                        ->required(),
                    Select::make('align')
                        ->options(['left' => 'Left', 'center' => 'Center', 'right' => 'Right'])
                        ->default('left'),
                ])
                ->columns(3),
            Block::make('text')
                ->schema([
                    Textarea::make('html')
                        ->label('HTML')
                        ->rows(4)
                        ->required()
                        ->helperText('Simple tags only: p, strong, em, a, br, ul, ol, li'),
                    Select::make('align')
                        ->options(['left' => 'Left', 'center' => 'Center', 'right' => 'Right'])
                        ->default('left'),
                ]),
            Block::make('button')
                ->schema([
                    TextInput::make('label')->required()->maxLength(120),
                    TextInput::make('url')->required()->maxLength(2048),
                    Select::make('align')
                        ->options(['left' => 'Left', 'center' => 'Center', 'right' => 'Right'])
                        ->default('left'),
                ])
                ->columns(3),
            Block::make('image')
                ->schema([
                    TextInput::make('src')->label('Image URL')->required()->maxLength(2048),
                    TextInput::make('alt')->maxLength(255),
                    TextInput::make('url')->label('Link URL')->maxLength(2048),
                    TextInput::make('width')->numeric()->minValue(1)->maxValue(800),
                    Select::make('align')
                        ->options(['left' => 'Left', 'center' => 'Center', 'right' => 'Right'])
                        ->default('center'),
                ])
                ->columns(2),
            Block::make('divider')
                ->schema([
                    TextInput::make('color')->placeholder('#d4d4d8')->maxLength(32),
                ]),
            Block::make('spacer')
                ->schema([
                    TextInput::make('height')->numeric()->default(24)->minValue(1)->maxValue(200),
                ]),
            Block::make('footer')
                ->schema([
                    Textarea::make('html')
                        ->label('HTML')
                        ->rows(3)
                        ->required()
                        ->helperText('Include {{ unsubscribe_url }} for marketing mail'),
                    Select::make('align')
                        ->options(['left' => 'Left', 'center' => 'Center', 'right' => 'Right'])
                        ->default('center'),
                ]),
        ];

        if ($allowColumns) {
            $blocks[] = Block::make('columns')
                ->schema([
                    Builder::make('left')
                        ->label('Left column')
                        ->blocks(self::blocks(allowColumns: false))
                        ->collapsible(),
                    Builder::make('right')
                        ->label('Right column')
                        ->blocks(self::blocks(allowColumns: false))
                        ->collapsible(),
                ]);
        }

        return $blocks;
    }
}
