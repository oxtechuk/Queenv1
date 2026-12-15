<?php

namespace App\Filament\Resources\NewsletterSubscribers\Pages;

use App\Filament\Resources\NewsletterSubscribers\NewsletterSubscriberResource;
use App\Models\NewsletterSubscriber;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListNewsletterSubscribers extends ListRecords
{
    protected static string $resource = NewsletterSubscriberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label(__('admin.newsletter.actions.export'))
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->action(fn (): StreamedResponse => static::exportActiveSubscribers()),
        ];
    }

    /**
     * Streams active subscribers as CSV, guarding against spreadsheet formula injection.
     */
    public static function exportActiveSubscribers(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['email', 'subscribed_at']);

            NewsletterSubscriber::query()
                ->whereNull('unsubscribed_at')
                ->orderBy('id')
                ->lazy()
                ->each(function (NewsletterSubscriber $subscriber) use ($handle): void {
                    fputcsv($handle, [
                        static::safeCell($subscriber->email),
                        $subscriber->subscribed_at?->toDateTimeString(),
                    ]);
                });

            fclose($handle);
        }, 'newsletter-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    protected static function safeCell(string $value): string
    {
        return in_array($value[0] ?? '', ['=', '+', '-', '@'], true) ? "'".$value : $value;
    }
}
