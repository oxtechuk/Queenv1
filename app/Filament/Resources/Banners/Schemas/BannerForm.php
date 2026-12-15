<?php

namespace App\Filament\Resources\Banners\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class BannerForm
{
    protected static function label(string $key): string
    {
        return __("admin.banners.fields.{$key}");
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make([
                    Section::make(__('admin.banners.sections.images'))
                        ->icon(Heroicon::OutlinedPhoto)
                        ->columns(2)
                        ->schema([
                            FileUpload::make('image')
                                ->label(static::label('image'))
                                ->helperText(__('admin.banners.hints.image'))
                                ->image()
                                ->imageEditor()
                                ->maxSize(6144)
                                ->disk('public')
                                ->directory('banners')
                                ->required(fn (Get $get): bool => blank($get('video')))
                                ->validationMessages([
                                    'required' => __('admin.banners.hints.media_required'),
                                ]),
                            FileUpload::make('image_mobile')
                                ->label(static::label('image_mobile'))
                                ->helperText(__('admin.banners.hints.image_mobile'))
                                ->image()
                                ->imageEditor()
                                ->maxSize(6144)
                                ->disk('public')
                                ->directory('banners'),
                            FileUpload::make('video')
                                ->label(static::label('video'))
                                ->helperText(__('admin.banners.hints.video'))
                                ->acceptedFileTypes(['video/mp4', 'video/webm', 'video/quicktime'])
                                ->maxSize(51200)
                                ->disk('public')
                                ->directory('banners')
                                ->columnSpanFull(),
                            TextInput::make('alt')
                                ->label(static::label('alt'))
                                ->maxLength(191)
                                ->columnSpanFull(),
                        ]),
                    Section::make(__('admin.banners.sections.content'))
                        ->icon(Heroicon::OutlinedLanguage)
                        ->schema([
                            Tabs::make('language')
                                ->contained(false)
                                ->tabs([
                                    static::languageTab('ar', __('admin.common.arabic'), 'rtl'),
                                    static::languageTab('en', __('admin.common.english'), 'ltr'),
                                ]),
                            TextInput::make('link')
                                ->label(static::label('link'))
                                ->helperText(__('admin.banners.hints.link'))
                                ->maxLength(255)
                                ->extraInputAttributes(['dir' => 'ltr']),
                        ]),
                ])->columnSpan(['default' => 3, 'lg' => 2]),

                Section::make(__('admin.banners.sections.schedule'))
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->columnSpan(['default' => 3, 'lg' => 1])
                    ->schema([
                        Toggle::make('is_active')
                            ->label(static::label('is_active'))
                            ->default(true),
                        DateTimePicker::make('starts_at')
                            ->label(static::label('starts_at'))
                            ->native(false)
                            ->seconds(false),
                        DateTimePicker::make('ends_at')
                            ->label(static::label('ends_at'))
                            ->native(false)
                            ->seconds(false)
                            ->afterOrEqual(fn (Get $get): ?string => $get('starts_at') ?: null),
                        TextInput::make('sort_order')
                            ->label(static::label('sort_order'))
                            ->numeric()
                            ->integer()
                            ->default(0)
                            ->required(),
                    ]),
            ]);
    }

    protected static function languageTab(string $locale, string $label, string $direction): Tab
    {
        return Tab::make($label)->schema([
            TextInput::make("title_{$locale}")
                ->label(static::label('title'))
                ->maxLength(191)
                ->extraInputAttributes(['dir' => $direction]),
            TextInput::make("subtitle_{$locale}")
                ->label(static::label('subtitle'))
                ->maxLength(191)
                ->extraInputAttributes(['dir' => $direction]),
            TextInput::make("cta_{$locale}")
                ->label(static::label('cta'))
                ->maxLength(60)
                ->extraInputAttributes(['dir' => $direction]),
        ]);
    }
}
