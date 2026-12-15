<?php

namespace App\Filament\Resources\VideoReels\Schemas;

use App\Models\Product;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class VideoReelForm
{
    protected static function label(string $key): string
    {
        return __("admin.reels.fields.{$key}");
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make([
                    Section::make(__('admin.reels.sections.source'))
                        ->icon(Heroicon::OutlinedFilm)
                        ->schema([
                            TextInput::make('video_url')
                                ->label(static::label('video_url'))
                                ->helperText(__('admin.reels.hints.video_url'))
                                ->placeholder('https://www.instagram.com/reel/... or https://youtube.com/shorts/...')
                                ->maxLength(500)
                                ->extraInputAttributes(['dir' => 'ltr'])
                                ->required(fn (Get $get): bool => blank($get('video_file')))
                                ->validationMessages([
                                    'required' => __('admin.reels.hints.media_required'),
                                ]),
                            FileUpload::make('video_file')
                                ->label(static::label('video_file'))
                                ->helperText(__('admin.reels.hints.video_file'))
                                ->acceptedFileTypes(['video/mp4', 'video/webm', 'video/quicktime'])
                                ->maxSize(51200)
                                ->disk('public')
                                ->directory('reels/videos'),
                            FileUpload::make('poster_image')
                                ->label(static::label('poster_image'))
                                ->helperText(__('admin.reels.hints.poster_image'))
                                ->image()
                                ->imageEditor()
                                ->maxSize(6144)
                                ->disk('public')
                                ->directory('reels/posters'),
                        ]),
                ])->columnSpan(['default' => 3, 'lg' => 2]),

                Section::make(__('admin.reels.sections.details'))
                    ->icon(Heroicon::OutlinedShoppingBag)
                    ->columnSpan(['default' => 3, 'lg' => 1])
                    ->schema([
                        Select::make('product_id')
                            ->label(static::label('product_id'))
                            ->helperText(__('admin.reels.hints.product_id'))
                            ->relationship('product', 'name_ar')
                            ->getOptionLabelFromRecordUsing(fn (Product $record): string => "{$record->name_ar} ({$record->code})")
                            ->searchable(['name_ar', 'name_en', 'code'])
                            ->preload(),
                        TextInput::make('title_ar')
                            ->label(static::label('title_ar'))
                            ->maxLength(191),
                        TextInput::make('title_en')
                            ->label(static::label('title_en'))
                            ->maxLength(191)
                            ->extraInputAttributes(['dir' => 'ltr']),
                        TextInput::make('sort_order')
                            ->label(static::label('sort_order'))
                            ->numeric()
                            ->default(0)
                            ->required(),
                        Toggle::make('is_active')
                            ->label(static::label('is_active'))
                            ->default(true),
                    ]),
            ]);
    }
}
