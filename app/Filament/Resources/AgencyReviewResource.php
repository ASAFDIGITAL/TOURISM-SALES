<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AgencyReviewResource\Pages;
use App\Models\AgencyReview;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AgencyReviewResource extends Resource
{
    protected static ?string $model = AgencyReview::class;

    protected static ?string $navigationIcon = 'heroicon-o-star';

    protected static ?int $navigationSort = 11;

    public static function getNavigationLabel(): string
    {
        return __('ui.agency_reviews_nav');
    }

    public static function getModelLabel(): string
    {
        return __('ui.agency_review_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.agency_reviews_nav');
    }

    public static function getNavigationBadge(): ?string
    {
        try {
            $pending = AgencyReview::query()->where('is_approved', false)->count();

            return $pending > 0 ? (string) $pending : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('ui.agency_review_singular'))
                    ->schema([
                        Forms\Components\TextInput::make('author_name')
                            ->label(__('ui.rate_us_display_name'))
                            ->required()
                            ->maxLength(120),
                        Forms\Components\TextInput::make('agency_name')
                            ->label(__('ui.agency_name'))
                            ->maxLength(160),
                        Forms\Components\TextInput::make('city')
                            ->label(__('ui.rate_us_city'))
                            ->maxLength(100),
                        Forms\Components\Select::make('rating')
                            ->label(__('ui.rate_us_rating_label'))
                            ->options([
                                5 => '★★★★★ (5)',
                                4 => '★★★★ (4)',
                                3 => '★★★ (3)',
                                2 => '★★ (2)',
                                1 => '★ (1)',
                            ])
                            ->default(5)
                            ->required(),
                        Forms\Components\Select::make('language')
                            ->label(__('ui.language'))
                            ->options([
                                'he' => 'עברית',
                                'ar' => 'العربية',
                                'en' => 'English',
                            ])
                            ->default('he')
                            ->required(),
                        Forms\Components\TextInput::make('sort_order')
                            ->label(__('ui.sort_order'))
                            ->numeric()
                            ->default(0),
                        Forms\Components\Textarea::make('review_text')
                            ->label(__('ui.rate_us_review_label'))
                            ->rows(4)
                            ->required()
                            ->maxLength(1000)
                            ->columnSpanFull(),
                        Forms\Components\Toggle::make('is_approved')
                            ->label(__('ui.review_publish_on_site'))
                            ->default(true)
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('author_name')
                    ->label(__('ui.rate_us_display_name'))
                    ->weight('bold')
                    ->searchable(),
                Tables\Columns\TextColumn::make('agency_name')
                    ->label(__('ui.agency_name'))
                    ->placeholder('-')
                    ->searchable(),
                Tables\Columns\TextColumn::make('rating')
                    ->label(__('ui.rate_us_rating_label'))
                    ->formatStateUsing(fn (int $state): string => str_repeat('★', max(1, min(5, $state))))
                    ->color('warning'),
                Tables\Columns\TextColumn::make('review_text')
                    ->label(__('ui.rate_us_review_label'))
                    ->limit(70)
                    ->wrap(),
                Tables\Columns\TextColumn::make('language')
                    ->label(__('ui.language'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'ar' => 'عربي',
                        'en' => 'EN',
                        default => 'עב',
                    }),
                Tables\Columns\ToggleColumn::make('is_approved')
                    ->label(__('ui.review_publish_on_site')),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('ui.delivery_sent_at_col'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAgencyReviews::route('/'),
            'create' => Pages\CreateAgencyReview::route('/create'),
            'edit' => Pages\EditAgencyReview::route('/{record}/edit'),
        ];
    }
}
