<?php

namespace App\Filament\Resources\Reviews\Tables;

use App\Filament\Resources\Reviews\ReviewResource;
use App\Filament\Support\Localized;
use App\Models\Review;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ReviewsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('product.primaryImage'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('product_image')
                    ->label('')
                    ->state(fn (Review $record): ?string => $record->product?->primaryImage ? url($record->product->primaryImage->url) : null)
                    ->defaultImageUrl(asset('images/admin/product-placeholder.svg'))
                    ->imageSize(44)
                    ->extraImgAttributes(['class' => 'qs-product-thumb']),
                TextColumn::make('product.name_ar')
                    ->label(__('admin.reviews.fields.product'))
                    ->state(fn (Review $record): string => Localized::pick($record->product?->name_ar, $record->product?->name_en))
                    ->description(fn (Review $record): ?string => $record->product?->code)
                    ->searchable(['name_ar', 'name_en', 'code']),
                TextColumn::make('name')
                    ->label(__('admin.reviews.fields.name'))
                    ->weight(FontWeight::SemiBold)
                    ->description(fn (Review $record): ?string => $record->city)
                    ->searchable(),
                TextColumn::make('rating')
                    ->label(__('admin.reviews.fields.rating'))
                    ->icon(Heroicon::Star)
                    ->iconColor(fn (int $state): string => $state >= 4 ? 'gold' : ($state === 3 ? 'warning' : 'danger'))
                    ->formatStateUsing(fn (int $state): string => $state.' / 5')
                    ->sortable(),
                TextColumn::make('body')
                    ->label(__('admin.reviews.fields.body'))
                    ->limit(90)
                    ->tooltip(fn (Review $record): string => $record->body)
                    ->wrap()
                    ->searchable(),
                IconColumn::make('reply')
                    ->label(__('admin.reviews.fields.reply'))
                    ->state(fn (Review $record): bool => filled($record->reply))
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedChatBubbleLeftEllipsis)
                    ->falseIcon(Heroicon::OutlinedMinus)
                    ->alignCenter(),
                ToggleColumn::make('is_approved')
                    ->disabled(fn (): bool => ! ReviewResource::userCan('update'))
                    ->label(__('admin.reviews.fields.is_approved')),
                TextColumn::make('created_at')
                    ->label(__('admin.reviews.fields.created_at'))
                    ->date()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('rating')
                    ->label(__('admin.reviews.fields.rating'))
                    ->options(collect(range(5, 1))->mapWithKeys(fn (int $stars): array => [$stars => __('admin.reviews.stars', ['count' => $stars])])->all()),
            ])
            ->recordActions([
                static::replyAction(),
                EditAction::make()->iconButton(),
                DeleteAction::make()->iconButton(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    static::approvalBulkAction('approve', true, Heroicon::OutlinedCheckCircle),
                    static::approvalBulkAction('unapprove', false, Heroicon::OutlinedEyeSlash),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    protected static function replyAction(): Action
    {
        return Action::make('reply')
            ->authorize(fn (): bool => ReviewResource::userCan('update'))
            ->label(__('admin.reviews.actions.reply'))
            ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
            ->iconButton()
            ->color('gray')
            ->modalHeading(fn (Review $record): string => __('admin.reviews.actions.reply').' — '.$record->name)
            ->modalDescription(fn (Review $record): string => $record->body)
            ->fillForm(fn (Review $record): array => ['reply' => $record->reply])
            ->schema([
                Textarea::make('reply')
                    ->label(__('admin.reviews.fields.reply'))
                    ->required()
                    ->rows(4)
                    ->maxLength(2000),
            ])
            ->action(function (Review $record, array $data): void {
                $record->update(['reply' => $data['reply']]);

                Notification::make()->title(__('admin.reviews.actions.replied'))->success()->send();
            });
    }

    /**
     * Saves each review individually so the observer keeps product ratings in sync.
     */
    protected static function approvalBulkAction(string $name, bool $approved, Heroicon $icon): BulkAction
    {
        return BulkAction::make($name)
            ->authorize(fn (): bool => ReviewResource::userCan('update'))
            ->label(__("admin.reviews.actions.{$name}"))
            ->icon($icon)
            ->action(function (Collection $records) use ($approved): void {
                $records->each(fn (Review $review): bool => $review->update(['is_approved' => $approved]));

                Notification::make()->title(__('admin.reviews.actions.updated'))->success()->send();
            })
            ->deselectRecordsAfterCompletion();
    }
}
