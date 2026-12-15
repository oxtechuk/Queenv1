<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Filament\Resources\Products\ProductResource;
use App\Filament\Support\Localized;
use App\Models\Color;
use App\Models\Product;
use App\Models\ProductImage;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * @method Product getOwnerRecord()
 */
class ImagesRelationManager extends RelationManager
{
    protected static string $relationship = 'images';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.products.tabs.media');
    }

    public function isReadOnly(): bool
    {
        return ! ProductResource::userCan('update');
    }

    /**
     * @return array<string, string>
     */
    public static function typeOptions(): array
    {
        return collect(['front', 'detail', 'back', 'other'])
            ->mapWithKeys(fn (string $type): array => [$type => __("admin.products.image_types.{$type}")])
            ->all();
    }

    protected static function colorSelect(): Select
    {
        return Select::make('color_id')
            ->label(__('admin.products.fields.color'))
            ->placeholder(__('admin.products.fields.all_colors'))
            ->options(fn (): array => Color::query()->orderBy('sort_order')->get()
                ->mapWithKeys(fn (Color $color): array => [$color->id => Localized::pick($color->name_ar, $color->name_en)])
                ->all())
            ->native(false);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                static::colorSelect(),
                Select::make('type')
                    ->label(__('admin.products.fields.type'))
                    ->options(static::typeOptions())
                    ->default('front')
                    ->native(false)
                    ->required(),
                TextInput::make('alt')
                    ->label(__('admin.products.fields.alt'))
                    ->maxLength(191)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('alt')
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->contentGrid(['sm' => 2, 'md' => 3, 'xl' => 4])
            ->paginated(false)
            ->columns([
                Stack::make([
                    ImageColumn::make('path')
                        ->state(fn (ProductImage $record): string => url($record->url))
                        ->imageHeight('15rem')
                        ->imageWidth('100%')
                        ->extraImgAttributes(['class' => 'qs-product-card__img']),
                    Split::make([
                        TextColumn::make('color.name_ar')
                            ->state(fn (ProductImage $record): string => $record->color
                                ? Localized::pick($record->color->name_ar, $record->color->name_en)
                                : __('admin.products.fields.all_colors'))
                            ->icon(Heroicon::OutlinedSwatch)
                            ->size('sm'),
                        TextColumn::make('type')
                            ->badge()
                            ->color('gray')
                            ->formatStateUsing(fn (string $state): string => static::typeOptions()[$state] ?? $state)
                            ->grow(false),
                    ]),
                ])->space(2),
            ])
            ->headerActions([
                $this->uploadAction(),
            ])
            ->recordActions([
                EditAction::make()->iconButton(),
                DeleteAction::make()->iconButton(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    protected function uploadAction(): Action
    {
        return Action::make('uploadImages')
            ->label(__('admin.products.actions.upload_images'))
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->visible(fn (): bool => ! $this->isReadOnly())
            ->modalWidth('2xl')
            ->schema([
                FileUpload::make('files')
                    ->label(__('admin.products.fields.images'))
                    ->image()
                    ->multiple()
                    ->reorderable()
                    ->panelLayout('grid')
                    ->imageEditor()
                    ->maxSize(5120)
                    ->disk('public')
                    ->directory('products')
                    ->required(),
                static::colorSelect(),
                Select::make('type')
                    ->label(__('admin.products.fields.type'))
                    ->options(static::typeOptions())
                    ->default('other')
                    ->native(false)
                    ->required(),
            ])
            ->action(function (array $data): void {
                $product = $this->getOwnerRecord();
                $nextSort = (int) $product->images()->max('sort_order') + 1;
                $files = array_values($data['files']);

                foreach ($files as $offset => $path) {
                    $product->images()->create([
                        'path' => $path,
                        'color_id' => $data['color_id'] ?? null,
                        'type' => $data['type'],
                        'sort_order' => $nextSort + $offset,
                    ]);
                }

                Notification::make()
                    ->title(__('admin.products.actions.images_uploaded', ['count' => count($files)]))
                    ->success()
                    ->send();
            });
    }
}
