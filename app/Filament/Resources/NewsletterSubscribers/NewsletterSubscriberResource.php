<?php

namespace App\Filament\Resources\NewsletterSubscribers;

use App\Filament\Concerns\ChecksPanelPermissions;
use App\Filament\Navigation\AdminNavigationGroup;
use App\Filament\Resources\NewsletterSubscribers\Pages\ListNewsletterSubscribers;
use App\Models\NewsletterSubscriber;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class NewsletterSubscriberResource extends Resource
{
    use ChecksPanelPermissions;

    public static function permissionArea(): string
    {
        return 'newsletter';
    }

    protected static ?string $model = NewsletterSubscriber::class;

    protected static ?string $slug = 'newsletter';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelopeOpen;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Marketing;

    protected static ?int $navigationSort = 50;

    public static function getModelLabel(): string
    {
        return __('admin.resources.newsletter.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.newsletter.plural');
    }

    /**
     * Subscribers sign up on the storefront.
     */
    protected static function allows(string $ability, ?Model $record = null): bool
    {
        return $ability !== 'create';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('subscribed_at', 'desc')
            ->columns([
                TextColumn::make('email')
                    ->label(__('admin.newsletter.fields.email'))
                    ->icon(Heroicon::OutlinedEnvelope)
                    ->copyable()
                    ->searchable(),
                TextColumn::make('state')
                    ->label(__('admin.newsletter.fields.state'))
                    ->state(fn (NewsletterSubscriber $record): string => $record->unsubscribed_at ? 'unsubscribed' : 'active')
                    ->formatStateUsing(fn (string $state): string => __("admin.newsletter.states.{$state}"))
                    ->badge()
                    ->color(fn (string $state): string => $state === 'active' ? 'success' : 'gray'),
                TextColumn::make('subscribed_at')
                    ->label(__('admin.newsletter.fields.subscribed_at'))
                    ->dateTime('Y-m-d')
                    ->sortable(),
                TextColumn::make('unsubscribed_at')
                    ->label(__('admin.newsletter.fields.unsubscribed_at'))
                    ->dateTime('Y-m-d')
                    ->placeholder('—')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('state')
                    ->label(__('admin.newsletter.fields.state'))
                    ->options([
                        'active' => __('admin.newsletter.states.active'),
                        'unsubscribed' => __('admin.newsletter.states.unsubscribed'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'active' => $query->whereNull('unsubscribed_at'),
                        'unsubscribed' => $query->whereNotNull('unsubscribed_at'),
                        default => $query,
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('unsubscribe')
                        ->authorize(fn (): bool => static::userCan('update'))
                        ->label(__('admin.newsletter.actions.unsubscribe'))
                        ->icon(Heroicon::OutlinedNoSymbol)
                        ->requiresConfirmation()
                        ->action(fn (Collection $records): int => NewsletterSubscriber::query()
                            ->whereKey($records->modelKeys())
                            ->whereNull('unsubscribed_at')
                            ->update(['unsubscribed_at' => now()]))
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('resubscribe')
                        ->authorize(fn (): bool => static::userCan('update'))
                        ->label(__('admin.newsletter.actions.resubscribe'))
                        ->icon(Heroicon::OutlinedArrowPath)
                        ->action(fn (Collection $records): int => NewsletterSubscriber::query()
                            ->whereKey($records->modelKeys())
                            ->update(['unsubscribed_at' => null]))
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNewsletterSubscribers::route('/'),
        ];
    }
}
