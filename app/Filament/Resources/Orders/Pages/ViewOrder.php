<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderLabels;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Services\OrderWorkflow;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

/**
 * @property Order $record
 */
class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    public function getTitle(): string
    {
        return __('admin.resources.orders.single').' '.$this->record->number;
    }

    public function getSubheading(): string
    {
        return $this->record->customer_name.' · '.OrderLabels::money($this->record->total);
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->statusAction('confirm', 'confirmed', Heroicon::OutlinedCheckBadge, 'primary'),
            $this->statusAction('ship', 'shipped', Heroicon::OutlinedTruck, 'primary', withTracking: true),
            $this->statusAction('deliver', 'delivered', Heroicon::OutlinedHomeModern, 'success'),
            ActionGroup::make([
                $this->paymentAction('mark_paid', 'paid', Heroicon::OutlinedBanknotes, 'success'),
                $this->paymentAction('mark_failed', 'failed', Heroicon::OutlinedExclamationTriangle, 'warning'),
                $this->paymentAction('refund', 'refunded', Heroicon::OutlinedReceiptRefund, 'gray', __('admin.orders.actions.refund_warning')),
                $this->statusAction('return', 'returned', Heroicon::OutlinedArrowUturnLeft, 'warning', __('admin.orders.actions.return_warning')),
                $this->statusAction('cancel', 'cancelled', Heroicon::OutlinedXCircle, 'danger', __('admin.orders.actions.cancel_warning')),
            ])
                ->icon(Heroicon::OutlinedEllipsisVertical)
                ->color('gray')
                ->button()
                ->label(''),
            Action::make('whatsapp')
                ->label(__('admin.orders.actions.whatsapp'))
                ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                ->color('gray')
                ->url(fn (): string => 'https://wa.me/'.static::internationalPhone($this->record->phone))
                ->openUrlInNewTab(),
            Action::make('invoice')
                ->label(__('admin.orders.actions.invoice'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('gray')
                ->url(fn (): string => route('admin.orders.invoice', $this->record))
                ->openUrlInNewTab(),
            EditAction::make()
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('gray'),
            DeleteAction::make(),
        ];
    }

    protected function statusAction(string $name, string $status, Heroicon $icon, string $color, ?string $warning = null, bool $withTracking = false): Action
    {
        return Action::make($name)
            ->label(__("admin.orders.actions.{$name}"))
            ->icon($icon)
            ->color($color)
            ->visible(fn (OrderWorkflow $workflow): bool => OrderResource::userCan('update') && $workflow->canMoveTo($this->record, $status))
            ->requiresConfirmation()
            ->modalIcon($icon)
            ->modalDescription($warning)
            ->schema(array_values(array_filter([
                $withTracking
                    ? TextInput::make('tracking_number')
                        ->label(__('admin.orders.fields.tracking_number'))
                        ->default($this->record->tracking_number)
                        ->maxLength(100)
                    : null,
                Textarea::make('note')
                    ->label(__('admin.orders.fields.note'))
                    ->rows(2)
                    ->maxLength(500),
            ])))
            ->action(function (array $data, OrderWorkflow $workflow) use ($status): void {
                $workflow->moveTo($this->record, $status, $data['tracking_number'] ?? null, $data['note'] ?? null);
                $this->afterWorkflowChange();
            });
    }

    protected function paymentAction(string $name, string $paymentStatus, Heroicon $icon, string $color, ?string $warning = null): Action
    {
        return Action::make($name)
            ->label(__("admin.orders.actions.{$name}"))
            ->icon($icon)
            ->color($color)
            ->visible(fn (OrderWorkflow $workflow): bool => OrderResource::userCan('update') && $workflow->canMovePaymentTo($this->record, $paymentStatus))
            ->requiresConfirmation()
            ->modalDescription($warning)
            ->schema([
                Textarea::make('note')
                    ->label(__('admin.orders.fields.note'))
                    ->rows(2)
                    ->maxLength(500),
            ])
            ->action(function (array $data, OrderWorkflow $workflow) use ($paymentStatus): void {
                $workflow->movePaymentTo($this->record, $paymentStatus, $data['note'] ?? null);
                $this->afterWorkflowChange();
            });
    }

    protected function afterWorkflowChange(): void
    {
        $this->record->refresh();
        $this->record->load(['items.product.primaryImage', 'statusHistory.user', 'payments']);

        Notification::make()
            ->title(__('admin.orders.actions.done'))
            ->success()
            ->send();
    }

    /**
     * Converts local Saudi numbers (05xxxxxxxx) to the 9665xxxxxxxx format WhatsApp expects.
     */
    public static function internationalPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (Str::startsWith($digits, '00')) {
            return substr($digits, 2);
        }

        if (Str::startsWith($digits, '05') && strlen($digits) === 10) {
            return '966'.substr($digits, 1);
        }

        return $digits;
    }
}
