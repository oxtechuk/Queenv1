<?php

namespace App\Filament\Resources\Activities;

use App\Filament\Concerns\ChecksPanelPermissions;
use App\Filament\Navigation\AdminNavigationGroup;
use App\Filament\Resources\Activities\Pages\ListActivities;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;
use UnitEnum;

class ActivityResource extends Resource
{
    use ChecksPanelPermissions;

    protected static ?string $model = Activity::class;

    protected static ?string $slug = 'activity';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Administration;

    protected static ?int $navigationSort = 30;

    public static function getModelLabel(): string
    {
        return __('admin.resources.activity.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.activity.plural');
    }

    public static function permissionArea(): string
    {
        return 'activity';
    }

    /**
     * The log is read-only for everyone.
     */
    protected static function allows(string $ability, ?Model $record = null): bool
    {
        return $ability === 'view';
    }

    public static function subjectLabel(Activity $activity): string
    {
        $type = class_basename((string) $activity->subject_type);
        $label = __("admin.activity.subjects.{$type}");

        return ($label === "admin.activity.subjects.{$type}" ? $type : $label).' #'.$activity->subject_id;
    }

    public static function eventColor(?string $event): string
    {
        return match ($event) {
            'created' => 'success',
            'deleted' => 'danger',
            default => 'info',
        };
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(3)->schema([
                TextEntry::make('causer.name')
                    ->label(__('admin.activity.fields.causer'))
                    ->placeholder(__('admin.activity.system')),
                TextEntry::make('event')
                    ->label(__('admin.activity.fields.event'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => __("admin.activity.events.{$state}"))
                    ->color(fn (?string $state): string => static::eventColor($state)),
                TextEntry::make('created_at')
                    ->label(__('admin.activity.fields.date'))
                    ->dateTime('Y-m-d H:i:s'),
            ]),
            ViewEntry::make('attribute_changes')
                ->label(__('admin.activity.fields.changes'))
                ->view('filament.admin.activity-changes'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('causer'))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('admin.activity.fields.date'))
                    ->dateTime('Y-m-d H:i')
                    ->description(fn (Activity $record): string => $record->created_at?->locale(app()->getLocale())->diffForHumans() ?? '')
                    ->sortable(),
                TextColumn::make('causer.name')
                    ->label(__('admin.activity.fields.causer'))
                    ->icon(Heroicon::OutlinedUser)
                    ->placeholder(__('admin.activity.system'))
                    ->searchable(),
                TextColumn::make('event')
                    ->label(__('admin.activity.fields.event'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => __("admin.activity.events.{$state}"))
                    ->color(fn (?string $state): string => static::eventColor($state)),
                TextColumn::make('subject_type')
                    ->label(__('admin.activity.fields.subject'))
                    ->state(fn (Activity $record): string => static::subjectLabel($record)),
                TextColumn::make('changed_fields')
                    ->label(__('admin.activity.fields.changes'))
                    ->state(fn (Activity $record): string => collect($record->attribute_changes?->get('attributes') ?? $record->attribute_changes?->get('old') ?? [])->keys()->implode('، '))
                    ->limit(60)
                    ->color('gray'),
            ])
            ->filters([
                SelectFilter::make('event')
                    ->label(__('admin.activity.fields.event'))
                    ->options(collect(['created', 'updated', 'deleted'])->mapWithKeys(fn (string $event): array => [$event => __("admin.activity.events.{$event}")])->all()),
                SelectFilter::make('subject_type')
                    ->label(__('admin.activity.fields.subject'))
                    ->options(collect(['Product', 'Order', 'Coupon', 'Promotion', 'Category', 'Banner', 'ShippingCity', 'User'])
                        ->mapWithKeys(fn (string $model): array => ["App\\Models\\{$model}" => __("admin.activity.subjects.{$model}")])
                        ->all()),
            ])
            ->recordActions([
                ViewAction::make()->iconButton()->modalWidth('3xl'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListActivities::route('/'),
        ];
    }
}
