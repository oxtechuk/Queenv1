<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Filament\Support\Localized;
use App\Models\Category;
use App\Models\Color;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class CategoryForm
{
    protected static function label(string $key): string
    {
        return __("admin.catalog.fields.{$key}");
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make([
                    Section::make()
                        ->schema([
                            Tabs::make('language')
                                ->contained(false)
                                ->tabs([
                                    Tab::make(__('admin.common.arabic'))->schema([
                                        TextInput::make('name_ar')
                                            ->label(static::label('name_ar'))
                                            ->required()
                                            ->maxLength(191),
                                        Textarea::make('description')
                                            ->label(static::label('description'))
                                            ->rows(3),
                                    ]),
                                    Tab::make(__('admin.common.english'))->schema([
                                        TextInput::make('name_en')
                                            ->label(static::label('name_en'))
                                            ->maxLength(191)
                                            ->extraInputAttributes(['dir' => 'ltr'])
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(function (Get $get, Set $set, ?string $state, string $operation): void {
                                                if ($operation === 'create' && blank($get('slug')) && filled($state)) {
                                                    $set('slug', Str::slug($state));
                                                }
                                            }),
                                        Textarea::make('description_en')
                                            ->label(static::label('description'))
                                            ->rows(3)
                                            ->extraInputAttributes(['dir' => 'ltr']),
                                    ]),
                                ]),
                            TextInput::make('slug')
                                ->label(static::label('slug'))
                                ->required()
                                ->alphaDash()
                                ->maxLength(191)
                                ->unique(ignoreRecord: true)
                                ->extraInputAttributes(['dir' => 'ltr']),
                        ]),
                    Section::make(static::label('image'))
                        ->icon(Heroicon::OutlinedPhoto)
                        ->columns(2)
                        ->schema([
                            FileUpload::make('image')
                                ->label(static::label('image'))
                                ->image()
                                ->imageEditor()
                                ->maxSize(4096)
                                ->disk('public')
                                ->directory('categories'),
                            FileUpload::make('hero_image')
                                ->label(static::label('hero_image'))
                                ->helperText(__('admin.catalog.hints.hero_image'))
                                ->image()
                                ->imageEditor()
                                ->maxSize(6144)
                                ->disk('public')
                                ->directory('categories'),
                        ]),
                ])->columnSpan(['default' => 3, 'lg' => 2]),

                Section::make()
                    ->columnSpan(['default' => 3, 'lg' => 1])
                    ->schema([
                        Select::make('parent_id')
                            ->label(static::label('parent'))
                            ->relationship(
                                'parent',
                                'name_ar',
                                fn (Builder $query, ?Category $record): Builder => $query->when($record, fn (Builder $query) => $query->whereKeyNot($record->getKey())),
                            )
                            ->getOptionLabelFromRecordUsing(fn (Category $category): string => Localized::pick($category->name_ar, $category->name_en))
                            ->searchable()
                            ->preload(),
                        Select::make('color_key')
                            ->label(static::label('color_key'))
                            ->options(fn (): array => Color::query()->orderBy('sort_order')->get()
                                ->mapWithKeys(fn (Color $color): array => [$color->key => Localized::pick($color->name_ar, $color->name_en)])
                                ->all())
                            ->native(false),
                        TextInput::make('sort_order')
                            ->label(static::label('sort_order'))
                            ->numeric()
                            ->integer()
                            ->default(0),
                        Toggle::make('is_active')
                            ->label(static::label('is_active'))
                            ->default(true),
                        Toggle::make('show_in_menu')
                            ->label(static::label('show_in_menu'))
                            ->default(true),
                    ]),
            ]);
    }
}
