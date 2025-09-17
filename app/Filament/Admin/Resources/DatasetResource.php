<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\DatasetResource\Pages;
use App\Models\Dataset;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class DatasetResource extends Resource
{
    protected static ?string $model = Dataset::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Grid::make(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Name')
                            ->required()
                            ->maxLength(255)
                            ->columnSpan(1),
                        Forms\Components\FileUpload::make('csv_file')
                            ->label('CSV File')
                            ->acceptedFileTypes(['text/csv', 'application/csv', '.csv'])
                            ->disk('local')
                            ->directory('datasets')
                            ->helperText('Upload a CSV file. The file will be analyzed automatically when you save the dataset.')
                            ->required()
                            ->columnSpan(1),
                    ]),
                Forms\Components\Grid::make(2)
                    ->schema([
                        Forms\Components\TextInput::make('rows_count')
                            ->label('Total Rows')
                            ->placeholder('Will be calculated after saving')
                            ->disabled()
                            ->dehydrated(false)
                            ->columnSpan(1),
                        Forms\Components\TextInput::make('columns_count')
                            ->label('Total Columns')
                            ->placeholder('Will be calculated after saving')
                            ->disabled()
                            ->dehydrated(false)
                            ->columnSpan(1),
                    ]),
                Forms\Components\Textarea::make('columns_info')
                    ->label('Schema Analysis')
                    ->placeholder('Schema will be analyzed after saving')
                    ->disabled()
                    ->dehydrated(false)
                    ->rows(6)
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('slug')
                    ->required()
                    ->maxLength(255)
                    ->hiddenOn('create'),
                Forms\Components\TextInput::make('filename')
                    ->hiddenOn('create'),
                Forms\Components\TextInput::make('file_path')
                    ->hiddenOn('create'),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Dataset Information')
                    ->schema([
                        Infolists\Components\Grid::make(2)
                            ->schema([
                                Infolists\Components\TextEntry::make('name')
                                    ->label('Dataset Name'),
                                Infolists\Components\TextEntry::make('slug')
                                    ->label('Slug')
                                    ->badge()
                                    ->color('gray'),
                                Infolists\Components\TextEntry::make('filename')
                                    ->label('Original Filename'),
                                Infolists\Components\TextEntry::make('file_path')
                                    ->label('File Path')
                                    ->copyable(),
                            ]),
                    ]),

                Infolists\Components\Section::make('Dataset Statistics')
                    ->schema([
                        Infolists\Components\Grid::make(3)
                            ->schema([
                                Infolists\Components\TextEntry::make('rows_count')
                                    ->label('Total Rows')
                                    ->formatStateUsing(fn ($state) => number_format($state ?? 0))
                                    ->badge()
                                    ->color('info'),
                                Infolists\Components\TextEntry::make('columns_count')
                                    ->label('Total Columns')
                                    ->formatStateUsing(fn ($state) => number_format($state ?? 0))
                                    ->badge()
                                    ->color('success'),
                                Infolists\Components\TextEntry::make('created_at')
                                    ->label('Created')
                                    ->dateTime(),
                            ]),
                    ]),

                Infolists\Components\Section::make('Schema Analysis')
                    ->schema([
                        //                        Infolists\Components\TextEntry::make('columns_info.headers')
                        //                            ->label('Column Headers')
                        //                            ->formatStateUsing(function ($state) {
                        //                                if (!is_array($state)) return 'No headers available';
                        //                                $total = count($state);
                        //                                if ($total <= 15) {
                        //                                    return implode(', ', $state);
                        //                                }
                        //                                $shown = array_slice($state, 0, 15);
                        //                                return implode(', ', $shown) . " ... (and " . ($total - 15) . " more columns)";
                        //                            })
                        //                            ->prose(),

                        Infolists\Components\Section::make('Data Preview')
                            ->schema([
                                Infolists\Components\ViewEntry::make('columns_info.preview')
                                    ->label('')
                                    ->view('filament.infolists.dataset-preview-table')
                                    ->visible(fn ($record) => ! empty($record->columns_info['preview'] ?? [])),
                            ])
                            ->collapsible(),

                        //                        Infolists\Components\Section::make('Feature Details')
                        //                            ->schema([
                        //                                Infolists\Components\TextEntry::make('columns_info.feature_names')
                        //                                    ->label('Feature Names')
                        //                                    ->formatStateUsing(function ($state) {
                        //                                        if (!is_array($state)) return 'N/A';
                        //                                        $total = count($state);
                        //                                        if ($total <= 20) {
                        //                                            return implode(', ', $state);
                        //                                        }
                        //                                        $shown = array_slice($state, 0, 20);
                        //                                        return implode(', ', $shown) . " ... (and " . ($total - 20) . " more features)";
                        //                                    })
                        //                                    ->prose(),
                        //                            ])
                        //                            ->collapsed()
                        //                            ->collapsible(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('filename')
                    ->searchable(),
                Tables\Columns\TextColumn::make('columns_count')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('rows_count')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDatasets::route('/'),
            'create' => Pages\CreateDataset::route('/create'),
            'view' => Pages\ViewDataset::route('/{record}'),
        ];
    }
}
