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
                    ->preload()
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

                // Conversion Actions Section
                Forms\Components\Section::make('Feature Conversion')
                    ->description('Convert between Key-Value pairs and Array format for easier data entry')
                    ->schema([
                        Forms\Components\Placeholder::make('conversion_help')
                            ->label('')
                            ->content(function () {
                                $activeModel = \App\Models\MLModel::where('is_active', true)->first();
                                $featureCount = $activeModel ? count($activeModel->feature_names) : 0;

                                return "Active model expects {$featureCount} features. Use conversion buttons to switch between input formats.";
                            })
                            ->columnSpanFull(),

                        Forms\Components\Actions::make([
                            Forms\Components\Actions\Action::make('convertToArray')
                                ->label('Convert to Array Format →')
                                ->icon('heroicon-o-arrow-right-circle')
                                ->color('primary')
                                ->visible(fn ($get) => ! $get('use_json_input'))
                                ->tooltip('Convert your key-value entries to JSON array format')
                                ->extraAttributes([
                                    'x-on:click' => 'convertKeyValueToArray()',
                                    'x-data' => '',
                                ]),
                            Forms\Components\Actions\Action::make('convertToKeyValue')
                                ->label('← Convert to Key-Value Format')
                                ->icon('heroicon-o-arrow-left-circle')
                                ->color('success')
                                ->visible(fn ($get) => $get('use_json_input'))
                                ->tooltip('Convert your JSON array to named key-value pairs')
                                ->extraAttributes([
                                    'x-on:click' => 'convertArrayToKeyValue()',
                                    'x-data' => '',
                                ]),
                        ])
                            ->alignCenter()
                            ->columnSpanFull(),

                        // Hidden field to store feature names for JavaScript access
                        Forms\Components\Hidden::make('feature_names_json')
                            ->default(function () {
                                $activeModel = \App\Models\MLModel::where('is_active', true)->first();

                                return $activeModel ? json_encode($activeModel->feature_names) : '[]';
                            }),
                    ])
                    ->collapsible()
                    ->collapsed(false)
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
                            ->rows(5)
                            ->formatStateUsing(function ($state, $record) {
                                return $record ? static::formatPredictionResult($record->logistic_regression_result) : '';
                            }),
                        Forms\Components\Textarea::make('knn_display')
                            ->label('K-NN Results')
                            ->columnSpan(1)
                            ->hiddenOn('create')
                            ->disabled()
                            ->rows(5)
                            ->formatStateUsing(function ($state, $record) {
                                return $record ? static::formatPredictionResult($record->knn_result) : '';
                            }),
                        Forms\Components\Textarea::make('random_forest_display')
                            ->label('Random Forest Results')
                            ->columnSpan(1)
                            ->hiddenOn('create')
                            ->disabled()
                            ->rows(5)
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
            ])
            ->extraAttributes([
                'x-data' => '{
                    showNotification(message, type = "success") {
                        // Use Filament notification system if available
                        if (window.$wire) {
                            if (type === "success") {
                                new Notification("Conversion Successful", {
                                    body: message,
                                    icon: "/favicon.ico"
                                });
                            } else {
                                new Notification("Conversion Error", {
                                    body: message,
                                    icon: "/favicon.ico"
                                });
                            }
                        } else {
                            alert(message);
                        }
                    },

                    convertKeyValueToArray() {
                        const keyValueComponent = this.$wire.get("data.input_data") || {};
                        const featureNames = JSON.parse(this.$wire.get("data.feature_names_json") || "[]");

                        if (Object.keys(keyValueComponent).length === 0) {
                            this.showNotification("No key-value data to convert. Please add some features first.", "error");
                            return;
                        }

                        if (featureNames.length === 0) {
                            this.showNotification("No active ML model found. Please ensure a model is active.", "error");
                            return;
                        }

                        // Convert key-value to array in correct order
                        const arrayData = [];
                        let foundValues = 0;

                        featureNames.forEach(featureName => {
                            const value = keyValueComponent[featureName];
                            arrayData.push(value !== undefined && value !== null ? value : null);
                            if (value !== undefined && value !== null) foundValues++;
                        });

                        if (foundValues === 0) {
                            this.showNotification("No valid values found to convert.", "error");
                            return;
                        }

                        // Set the array data and toggle mode
                        this.$wire.set("data.input_data_json", JSON.stringify(arrayData));
                        this.$wire.set("data.use_json_input", true);

                        // Clear key-value data to avoid conflicts
                        this.$wire.set("data.input_data", {});

                        this.showNotification(`Successfully converted ${foundValues} features to array format.`);
                    },

                    convertArrayToKeyValue() {
                        const arrayDataJson = this.$wire.get("data.input_data_json") || "[]";
                        const featureNames = JSON.parse(this.$wire.get("data.feature_names_json") || "[]");

                        if (!arrayDataJson.trim() || arrayDataJson.trim() === "[]") {
                            this.showNotification("No array data to convert. Please enter some values first.", "error");
                            return;
                        }

                        if (featureNames.length === 0) {
                            this.showNotification("No active ML model found. Please ensure a model is active.", "error");
                            return;
                        }

                        try {
                            const arrayData = JSON.parse(arrayDataJson);

                            if (!Array.isArray(arrayData)) {
                                this.showNotification("Invalid array format. Please enter a valid JSON array.", "error");
                                return;
                            }

                            if (arrayData.length === 0) {
                                this.showNotification("Array is empty. Please add some values.", "error");
                                return;
                            }

                            // Warn if array length doesn\'t match expected feature count
                            if (arrayData.length !== featureNames.length) {
                                const proceed = confirm(
                                    `Array length (${arrayData.length}) doesn\'t match expected features (${featureNames.length}). ` +
                                    "This may cause prediction errors. Continue anyway?"
                                );
                                if (!proceed) return;
                            }

                            // Convert array to key-value pairs
                            const keyValueData = {};
                            arrayData.forEach((value, index) => {
                                const featureName = featureNames[index] || `Feature_${index}`;
                                keyValueData[featureName] = value;
                            });

                            // Set the key-value data and toggle mode
                            this.$wire.set("data.input_data", keyValueData);
                            this.$wire.set("data.use_json_input", false);

                            // Clear array data to avoid conflicts
                            this.$wire.set("data.input_data_json", "");

                            this.showNotification(`Successfully converted ${arrayData.length} values to key-value format.`);

                        } catch (e) {
                            this.showNotification("Invalid JSON format: " + e.message, "error");
                        }
                    }
                }',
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

    /**
     * Get the active ML model's feature names for conversion
     */
    protected static function getActiveModelFeatureNames(): array
    {
        $activeModel = \App\Models\MLModel::where('is_active', true)->first();

        return $activeModel ? $activeModel->feature_names : [];
    }

    /**
     * Convert key-value input to ordered array based on feature schema
     */
    protected static function convertKeyValueToArray(array $keyValueData, array $featureNames): array
    {
        $arrayData = [];
        foreach ($featureNames as $featureName) {
            $arrayData[] = $keyValueData[$featureName] ?? null;
        }

        return $arrayData;
    }

    /**
     * Convert array input to key-value pairs based on feature schema
     */
    protected static function convertArrayToKeyValue(array $arrayData, array $featureNames): array
    {
        $keyValueData = [];
        foreach ($arrayData as $index => $value) {
            $featureName = $featureNames[$index] ?? "Feature_$index";
            $keyValueData[$featureName] = $value;
        }

        return $keyValueData;
    }

    /**
     * Validate that array data matches expected feature count
     */
    protected static function validateFeatureCount(array $data, int $expectedCount): bool
    {
        return count($data) === $expectedCount;
    }
}
