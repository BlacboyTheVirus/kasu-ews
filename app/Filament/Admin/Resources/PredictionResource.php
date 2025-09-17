<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\PredictionResource\Pages;
use App\Models\Prediction;
use App\Rules\ValidJsonFeatures;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PredictionResource extends Resource
{
    protected static ?string $model = Prediction::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('ml_model_id')
                    ->relationship('mlModel', 'name')
                    ->required()
                    ->searchable(),
                Forms\Components\TextInput::make('student_identifier')
                    ->label('Student Identifier')
                    ->maxLength(255)
                    ->placeholder('e.g., STUDENT_001'),
                Forms\Components\Toggle::make('use_json_input')
                    ->label('Use Array Input')
                    ->default(false)
                    ->live()
                    ->columnSpanFull(),
                Forms\Components\KeyValue::make('input_data')
                    ->label('Input Features')
                    ->required(fn ($get) => ! $get('use_json_input'))
                    ->columnSpanFull()
                    ->visible(fn ($get) => ! $get('use_json_input'))
                    ->formatStateUsing(function ($state, $record) {
                        return $record ? static::formatInputFeatures($record->input_data, $record->mlModel) : $state;
                    }),
                Forms\Components\Textarea::make('input_data_json')
                    ->label('Input Features (Array)')
                    ->placeholder('["300", "Business Administration", "UTME", 24, "Female", 9, 1, 1, 24, 1.00, 4, 1, 2, 1, 1, 5, 5, 4, 3, 0, 3, 5, 4, 5, 4, 2, 5]')
                    ->required(fn ($get) => $get('use_json_input'))
                    ->rows(8)
                    ->columnSpanFull()
                    ->visible(fn ($get) => $get('use_json_input'))
                    ->helperText('Enter feature values as a JSON array. Each value will be used in order for the ML model prediction.')
                    ->rules(['json', new ValidJsonFeatures]),
                Forms\Components\Section::make('Model Results')
                    ->schema([
                        Forms\Components\Placeholder::make('results_info')
                            ->label('')
                            ->content('Individual model results (Logistic Regression, K-NN, Random Forest) will be populated after prediction runs.')
                            ->columnSpanFull()
                            ->visibleOn('create'),
                        Forms\Components\Textarea::make('logistic_regression_display')
                            ->label('Logistic Regression Results')
                            ->columnSpan(1)
                            ->hiddenOn('create')
                            ->disabled()
                            ->rows(4)
                            ->formatStateUsing(function ($state, $record) {
                                return $record ? static::formatPredictionResult($record->logistic_regression_result) : '';
                            }),
                        Forms\Components\Textarea::make('knn_display')
                            ->label('K-NN Results')
                            ->columnSpan(1)
                            ->hiddenOn('create')
                            ->disabled()
                            ->rows(4)
                            ->formatStateUsing(function ($state, $record) {
                                return $record ? static::formatPredictionResult($record->knn_result) : '';
                            }),
                        Forms\Components\Textarea::make('random_forest_display')
                            ->label('Random Forest Results')
                            ->columnSpan(1)
                            ->hiddenOn('create')
                            ->disabled()
                            ->rows(4)
                            ->formatStateUsing(function ($state, $record) {
                                return $record ? static::formatPredictionResult($record->random_forest_result) : '';
                            }),
                    ])
                    ->columns(3)
                    ->columnSpanFull()
                    ->collapsed(fn (string $operation): bool => $operation === 'create')
                    ->collapsible(),
                Forms\Components\Section::make('Final Prediction')
                    ->schema([
                        Forms\Components\Placeholder::make('prediction_info')
                            ->label('')
                            ->content('Ensemble prediction and risk level will be automatically calculated after model prediction runs.')
                            ->columnSpanFull()
                            ->visibleOn('create'),
                        Forms\Components\TextInput::make('ensemble_prediction')
                            ->label('Ensemble Prediction')
                            ->hiddenOn('create')
                            ->disabled()
                            ->formatStateUsing(fn ($state) => is_numeric($state) ? number_format($state, 4) : $state),
                        Forms\Components\TextInput::make('risk_level')
                            ->label('Risk Level')
                            ->hiddenOn('create')
                            ->disabled(),
                    ])
                    ->columns(2)
                    ->columnSpanFull()
                    ->collapsed(fn (string $operation): bool => $operation === 'create')
                    ->collapsible(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('mlModel.name')
                    ->label('Model')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('student_identifier')
                    ->label('Student ID')
                    ->searchable()
                    ->copyable(),
                Tables\Columns\TextColumn::make('ensemble_prediction')
                    ->label('Prediction Score')
                    ->numeric(decimalPlaces: 4)
                    ->sortable(),
                Tables\Columns\BadgeColumn::make('risk_level')
                    ->label('Risk Level')
                    ->colors([
                        'success' => 'Low',
                        'warning' => 'Watch',
                        'danger' => 'High-risk',
                    ])
                    ->searchable(),
                Tables\Columns\TextColumn::make('average_fail_probability')
                    ->label('Avg. Fail Probability')
                    ->numeric(decimalPlaces: 4)
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Predicted At')
                    ->dateTime()
                    ->sortable()
                    ->since(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('risk_level')
                    ->options([
                        'Low' => 'Low',
                        'Watch' => 'Watch',
                        'High-risk' => 'High-risk',
                    ]),
                Tables\Filters\SelectFilter::make('ml_model_id')
                    ->relationship('mlModel', 'name')
                    ->label('Model'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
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
            'index' => Pages\ListPredictions::route('/'),
            'create' => Pages\CreatePrediction::route('/create'),
            'view' => Pages\ViewPrediction::route('/{record}'),
            'edit' => Pages\EditPrediction::route('/{record}/edit'),
        ];
    }

    protected static function formatPredictionResult(?array $result): string
    {
        if (empty($result)) {
            return 'No data available';
        }

        $formatted = [];
        foreach ($result as $key => $value) {
            if (is_numeric($value)) {
                $value = number_format($value, 4);
            } elseif (is_array($value) || is_object($value)) {
                $value = json_encode($value, JSON_PRETTY_PRINT);
            }
            $formatted[] = ucfirst($key).': '.$value;
        }

        return implode("\n", $formatted);
    }

    protected static function formatInputFeatures(?array $inputData, $mlModel): array
    {
        if (empty($inputData) || ! $mlModel) {
            return $inputData ?? [];
        }

        $featureNames = $mlModel->feature_names ?? [];
        $formatted = [];

        foreach ($inputData as $index => $value) {
            $featureName = $featureNames[$index] ?? "Feature $index";
            $formatted[$featureName] = $value;
        }

        return $formatted;
    }
}
