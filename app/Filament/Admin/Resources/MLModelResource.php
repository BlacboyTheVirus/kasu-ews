<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\MLModelResource\Pages;
use App\Models\MLModel;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class MLModelResource extends Resource
{
    protected static ?string $model = MLModel::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Model Information')
                    ->schema([
                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->label('Model Name')
                                    ->required()
                                    ->maxLength(255)
                                    ->helperText('A unique name for your ML model'),
                                Forms\Components\Select::make('dataset_id')
                                    ->label('Dataset')
                                    ->relationship('dataset', 'name')
                                    ->required()
                                    ->helperText('Select the dataset to train the model on'),
                            ]),
                    ]),

                Forms\Components\Section::make('Training Configuration')
                    ->schema([
                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('fail_label')
                                    ->label('Failure Threshold')
                                    ->required()
                                    ->numeric()
                                    ->step(0.1)
                                    ->helperText('Threshold value to classify as failure. Students with outcome_sem ≤ this value will be classified as "Fail". '.
                                        'Note: Academic grades typically range from 2.0-5.0. A threshold around 2.5-3.0 is usually appropriate.'),
                                Forms\Components\TextInput::make('holdout_value')
                                    ->label('Test Split Size')
                                    ->required()
                                    ->numeric()
                                    ->step(0.01)
                                    ->minValue(0.1)
                                    ->maxValue(0.5)
                                    ->default(0.20)
                                    ->helperText('Percentage of data reserved for testing (0.1-0.5)'),
                            ]),
                        Forms\Components\Fieldset::make('Risk Bands Configuration')
                            ->schema([
                                Forms\Components\Grid::make(2)
                                    ->schema([
                                        Forms\Components\TextInput::make('risk_bands.thresholds.high')
                                            ->label('High Risk Threshold')
                                            ->required()
                                            ->numeric()
                                            ->step(0.01)
                                            ->minValue(0)
                                            ->maxValue(1)
                                            ->default(0.70)
                                            ->helperText('Threshold for high-risk classification'),
                                        Forms\Components\TextInput::make('risk_bands.thresholds.watch')
                                            ->label('Watch Risk Threshold')
                                            ->required()
                                            ->numeric()
                                            ->step(0.01)
                                            ->minValue(0)
                                            ->maxValue(1)
                                            ->default(0.40)
                                            ->helperText('Threshold for watch-risk classification'),
                                    ]),
                            ]),
                    ]),

                Forms\Components\Section::make('Algorithm Hyperparameters')
                    ->schema([
                        Forms\Components\Tabs::make('Algorithms')
                            ->tabs([
                                Forms\Components\Tabs\Tab::make('Logistic Regression')
                                    ->schema([
                                        Forms\Components\Grid::make(3)
                                            ->schema([
                                                Forms\Components\TextInput::make('hyperparameters.logistic_regression.learning_rate')
                                                    ->label('Learning Rate')
                                                    ->numeric()
                                                    ->step(0.001)
                                                    ->minValue(0.0001)
                                                    ->maxValue(1)
                                                    ->default(0.001)
                                                    ->helperText('Learning rate for gradient descent'),
                                                Forms\Components\TextInput::make('hyperparameters.logistic_regression.epochs')
                                                    ->label('Epochs')
                                                    ->numeric()
                                                    ->minValue(100)
                                                    ->maxValue(5000)
                                                    ->default(1000)
                                                    ->helperText('Number of training iterations'),
                                                Forms\Components\TextInput::make('hyperparameters.logistic_regression.batch_size')
                                                    ->label('Batch Size')
                                                    ->numeric()
                                                    ->minValue(10)
                                                    ->maxValue(500)
                                                    ->default(64)
                                                    ->helperText('Number of samples per batch'),
                                            ]),
                                    ]),
                                Forms\Components\Tabs\Tab::make('K-Nearest Neighbors')
                                    ->schema([
                                        Forms\Components\Grid::make(2)
                                            ->schema([
                                                Forms\Components\TextInput::make('hyperparameters.k_nearest_neighbors.k')
                                                    ->label('K Value')
                                                    ->numeric()
                                                    ->minValue(1)
                                                    ->maxValue(50)
                                                    ->default(5)
                                                    ->helperText('Number of neighbors to consider'),
                                                Forms\Components\Toggle::make('hyperparameters.k_nearest_neighbors.weighted')
                                                    ->label('Distance Weighted')
                                                    ->default(true)
                                                    ->helperText('Weight neighbors by distance'),
                                            ]),
                                    ]),
                                Forms\Components\Tabs\Tab::make('Random Forest')
                                    ->schema([
                                        Forms\Components\Grid::make(2)
                                            ->schema([
                                                Forms\Components\TextInput::make('hyperparameters.random_forest.n_estimators')
                                                    ->label('Number of Trees')
                                                    ->numeric()
                                                    ->minValue(10)
                                                    ->maxValue(500)
                                                    ->default(100)
                                                    ->helperText('Number of trees in the forest'),
                                                Forms\Components\TextInput::make('hyperparameters.random_forest.max_depth')
                                                    ->label('Max Depth')
                                                    ->numeric()
                                                    ->minValue(1)
                                                    ->maxValue(50)
                                                    ->default(10)
                                                    ->helperText('Maximum depth of trees'),
                                            ]),
                                        Forms\Components\Grid::make(2)
                                            ->schema([
                                                Forms\Components\TextInput::make('hyperparameters.random_forest.min_samples_split')
                                                    ->label('Min Samples Split')
                                                    ->numeric()
                                                    ->minValue(2)
                                                    ->maxValue(20)
                                                    ->default(2)
                                                    ->helperText('Minimum samples required to split'),
                                                Forms\Components\Select::make('hyperparameters.random_forest.max_features')
                                                    ->label('Max Features')
                                                    ->options([
                                                        'sqrt' => 'Square Root',
                                                        'log2' => 'Log2',
                                                        'auto' => 'Auto',
                                                    ])
                                                    ->default('sqrt')
                                                    ->helperText('Number of features for best split'),
                                            ]),
                                    ]),
                            ]),
                    ]),

                // Hidden fields for editing
                Forms\Components\TextInput::make('slug')
                    ->hiddenOn('create'),
                Forms\Components\TextInput::make('training_accuracy')
                    ->hiddenOn('create'),
                Forms\Components\Toggle::make('is_active')
                    ->hiddenOn('create'),
                Forms\Components\TextInput::make('feature_schema')
                    ->hiddenOn('create'),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Model Information')
                    ->schema([
                        Infolists\Components\Grid::make(2)
                            ->schema([
                                Infolists\Components\TextEntry::make('name')
                                    ->label('Model Name'),
                                //                                Infolists\Components\TextEntry::make('slug')
                                //                                    ->label('Slug'),
                                Infolists\Components\TextEntry::make('dataset.name')
                                    ->label('Dataset'),
                                Infolists\Components\TextEntry::make('training_accuracy')
                                    ->label('Training Accuracy')
                                    ->formatStateUsing(fn ($state) => $state ? number_format($state * 100, 2).'%' : 'N/A'),
                                Infolists\Components\IconEntry::make('is_active')
                                    ->label('Is Active')
                                    ->boolean()
                                    ->trueIcon('heroicon-o-check-badge')
                                    ->falseIcon('heroicon-o-x-circle'),
                                Infolists\Components\TextEntry::make('created_at')
                                    ->label('Created')
                                    ->dateTime(),
                            ]),
                    ]),

                Infolists\Components\Section::make('Training Configuration')
                    ->schema([
                        Infolists\Components\Grid::make(3)
                            ->schema([
                                Infolists\Components\TextEntry::make('fail_label')
                                    ->label('Failure Threshold'),
                                Infolists\Components\TextEntry::make('holdout_value')
                                    ->label('Test Split Size')
                                    ->formatStateUsing(fn ($state) => $state ? (($state * 100).'%') : 'N/A'),
                                Infolists\Components\TextEntry::make('feature_schema.feature_count')
                                    ->label('Feature Count'),
                            ]),
                        Infolists\Components\KeyValueEntry::make('risk_bands.thresholds')
                            ->label('Risk Band Thresholds')
                            ->keyLabel('Risk Level')
                            ->valueLabel('Threshold'),
                    ]),

                Infolists\Components\Section::make('Model Performance')
                    ->schema([
                        Infolists\Components\Grid::make(2)
                            ->schema([
                                Infolists\Components\TextEntry::make('feature_schema.best_algorithm')
                                    ->label('Best Algorithm')
                                    ->formatStateUsing(fn ($state) => match ($state) {
                                        'logistic_regression' => 'Logistic Regression',
                                        'k_nearest_neighbors' => 'K-Nearest Neighbors',
                                        'random_forest' => 'Random Forest',
                                        default => ucwords(str_replace('_', ' ', $state ?? 'Unknown'))
                                    })
                                    ->badge()
                                    ->color(fn ($state) => match ($state) {
                                        'logistic_regression' => 'info',
                                        'k_nearest_neighbors' => 'success',
                                        'random_forest' => 'warning',
                                        default => 'gray'
                                    }),
                                Infolists\Components\TextEntry::make('feature_schema.total_training_duration')
                                    ->label('Training Duration')
                                    ->formatStateUsing(fn ($state) => $state ? round($state / 1000, 2).'s' : 'N/A'),
                            ]),

                        Infolists\Components\Grid::make(1)
                            ->schema([
                                // Logistic Regression Performance
                                Infolists\Components\Section::make('Logistic Regression Performance')
                                    ->schema([
                                        Infolists\Components\Grid::make(4)
                                            ->schema([
                                                Infolists\Components\TextEntry::make('feature_schema.performance_metrics.logistic_regression.cv_accuracy_mean')
                                                    ->label('CV Accuracy')
                                                    ->formatStateUsing(fn ($state) => $state ? number_format($state * 100, 2).'%' : 'N/A'),
                                                Infolists\Components\TextEntry::make('feature_schema.performance_metrics.logistic_regression.cv_f1_macro_mean')
                                                    ->label('F1 Score')
                                                    ->formatStateUsing(fn ($state) => $state ? number_format($state, 4) : 'N/A'),
                                                Infolists\Components\TextEntry::make('feature_schema.performance_metrics.logistic_regression.cv_mcc_mean')
                                                    ->label('Matthews CC')
                                                    ->formatStateUsing(fn ($state) => $state ? number_format($state, 4) : 'N/A'),
                                                Infolists\Components\TextEntry::make('feature_schema.performance_metrics.logistic_regression.training_duration')
                                                    ->label('Training Time')
                                                    ->formatStateUsing(fn ($state) => $state ? round($state / 1000, 2).'s' : 'N/A'),
                                            ]),
                                    ])
                                    ->compact()
                                    ->visible(fn ($record) => ! empty($record->feature_schema['performance_metrics']['logistic_regression'] ?? [])),

                                // K-Nearest Neighbors Performance
                                Infolists\Components\Section::make('K-Nearest Neighbors Performance')
                                    ->schema([
                                        Infolists\Components\Grid::make(4)
                                            ->schema([
                                                Infolists\Components\TextEntry::make('feature_schema.performance_metrics.k_nearest_neighbors.cv_accuracy_mean')
                                                    ->label('CV Accuracy')
                                                    ->formatStateUsing(fn ($state) => $state ? number_format($state * 100, 2).'%' : 'N/A'),
                                                Infolists\Components\TextEntry::make('feature_schema.performance_metrics.k_nearest_neighbors.cv_f1_macro_mean')
                                                    ->label('F1 Score')
                                                    ->formatStateUsing(fn ($state) => $state ? number_format($state, 4) : 'N/A'),
                                                Infolists\Components\TextEntry::make('feature_schema.performance_metrics.k_nearest_neighbors.cv_mcc_mean')
                                                    ->label('Matthews CC')
                                                    ->formatStateUsing(fn ($state) => $state ? number_format($state, 4) : 'N/A'),
                                                Infolists\Components\TextEntry::make('feature_schema.performance_metrics.k_nearest_neighbors.training_duration')
                                                    ->label('Training Time')
                                                    ->formatStateUsing(fn ($state) => $state ? round($state / 1000, 2).'s' : 'N/A'),
                                            ]),
                                    ])
                                    ->compact()
                                    ->visible(fn ($record) => ! empty($record->feature_schema['performance_metrics']['k_nearest_neighbors'] ?? [])),

                                // Random Forest Performance
                                Infolists\Components\Section::make('Random Forest Performance')
                                    ->schema([
                                        Infolists\Components\Grid::make(4)
                                            ->schema([
                                                Infolists\Components\TextEntry::make('feature_schema.performance_metrics.random_forest.cv_accuracy_mean')
                                                    ->label('CV Accuracy')
                                                    ->formatStateUsing(fn ($state) => $state ? number_format($state * 100, 2).'%' : 'N/A'),
                                                Infolists\Components\TextEntry::make('feature_schema.performance_metrics.random_forest.cv_f1_macro_mean')
                                                    ->label('F1 Score')
                                                    ->formatStateUsing(fn ($state) => $state ? number_format($state, 4) : 'N/A'),
                                                Infolists\Components\TextEntry::make('feature_schema.performance_metrics.random_forest.cv_mcc_mean')
                                                    ->label('Matthews CC')
                                                    ->formatStateUsing(fn ($state) => $state ? number_format($state, 4) : 'N/A'),
                                                Infolists\Components\TextEntry::make('feature_schema.performance_metrics.random_forest.training_duration')
                                                    ->label('Training Time')
                                                    ->formatStateUsing(fn ($state) => $state ? round($state / 1000, 2).'s' : 'N/A'),
                                            ]),
                                    ])
                                    ->compact()
                                    ->visible(fn ($record) => ! empty($record->feature_schema['performance_metrics']['random_forest'] ?? [])),
                            ]),
                    ]),

                Infolists\Components\Section::make('Feature Schema')
                    ->schema([
                        Infolists\Components\TextEntry::make('feature_schema.target_field')
                            ->label('Target Field')
                            ->badge()
                            ->color('success'),
                        Infolists\Components\TextEntry::make('feature_schema.feature_names')
                            ->label('Features')
                            ->formatStateUsing(function ($state) {
                                if (! is_array($state)) {
                                    return 'N/A';
                                }
                                $total = count($state);
                                if ($total <= 15) {
                                    return implode(', ', $state);
                                }
                                $shown = array_slice($state, 0, 15);

                                return implode(', ', $shown).' ... (and '.($total - 15).' more)';
                            })
                            ->prose(),
                    ]),

                Infolists\Components\Section::make('Hyperparameters')
                    ->schema([
                        Infolists\Components\KeyValueEntry::make('hyperparameters.logistic_regression')
                            ->label('Logistic Regression')
                            ->keyLabel('Parameter')
                            ->valueLabel('Value')
                            ->visible(fn ($record) => ! empty($record->hyperparameters['logistic_regression'] ?? [])),

                        Infolists\Components\KeyValueEntry::make('hyperparameters.k_nearest_neighbors')
                            ->label('K-Nearest Neighbors')
                            ->keyLabel('Parameter')
                            ->valueLabel('Value')
                            ->visible(fn ($record) => ! empty($record->hyperparameters['k_nearest_neighbors'] ?? [])),

                        Infolists\Components\KeyValueEntry::make('hyperparameters.random_forest')
                            ->label('Random Forest')
                            ->keyLabel('Parameter')
                            ->valueLabel('Value')
                            ->visible(fn ($record) => ! empty($record->hyperparameters['random_forest'] ?? [])),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable(),
                //                Tables\Columns\TextColumn::make('slug')
                //                    ->searchable(),
                Tables\Columns\TextColumn::make('dataset.name')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('holdout_value')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('fail_label')
                    ->searchable(),
                Tables\Columns\TextColumn::make('risk_bands')
                    ->label('Risk Bands')
                    ->formatStateUsing(function ($state) {
                        if (! is_array($state) || ! isset($state['thresholds'])) {
                            return 'N/A';
                        }

                        $thresholds = $state['thresholds'];
                        $high = $thresholds['high'] ?? 0.7;
                        $watch = $thresholds['watch'] ?? 0.4;

                        return "High: ≥{$high} | Watch: ≥{$watch}, <{$high} | Low: <{$watch}";
                    })
                    ->wrap()
                    ->tooltip(function ($state) {
                        if (! is_array($state) || ! isset($state['thresholds'])) {
                            return 'No risk bands configured';
                        }

                        $thresholds = $state['thresholds'];

                        return 'Risk classification thresholds: '.json_encode($thresholds, JSON_PRETTY_PRINT);
                    }),
                Tables\Columns\TextColumn::make('training_accuracy')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label('Active')
                    ->onIcon('heroicon-m-check-circle')
                    ->offIcon('heroicon-m-x-circle')
                    ->onColor('success')
                    ->offColor('danger'),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
            'index' => Pages\ListMLModels::route('/'),
            'create' => Pages\CreateMLModel::route('/create'),
            'view' => Pages\ViewMLModel::route('/{record}'),
        ];
    }
}
