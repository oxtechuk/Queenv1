<?php

namespace App\Services;

use App\Mail\NewOrderAdminMail;
use App\Models\Order;
use Illuminate\Mail\Mailer;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Testing\Fakes\MailFake;
use Throwable;

class OrderMailer
{
    public function sendNewOrderAlert(Order $order): void
    {
        $settings = MailSettings::get();
        if (! ($settings['orderEmailEnabled'] ?? false)) {
            return;
        }

        $recipients = $this->parseRecipients($settings['orderNotifyEmail'] ?? null);
        if ($recipients === []) {
            return;
        }

        try {
            $mailer = $this->resolveMailer($settings);
            $mailable = new NewOrderAdminMail($order);
            $this->applyFrom($mailable, $settings);

            $mailer->to($recipients)->send($mailable);
        } catch (Throwable $e) {
            report($e);
        }
    }

    public function sendTestEmail(string $to): void
    {
        $settings = MailSettings::get();
        $recipients = $this->parseRecipients($to);
        if ($recipients === []) {
            throw new \InvalidArgumentException('يرجى إدخال بريد إلكتروني صحيح للاستلام.');
        }

        $mailer = $this->resolveMailer($settings);
        $fromAddress = $this->resolveFromAddress($settings);
        $fromName = $settings['mailFromName'] ?: (StoreSettings::get()['nameEn'] ?? 'Queen Souhaila');

        $mailer->raw(
            'هذه رسالة اختبار من لوحة تحكم كوين سهيلة للتأكد من جاهزية إشعارات الطلبات الجديدة عبر البريد الإلكتروني.',
            function ($message) use ($recipients, $fromAddress, $fromName): void {
                $message->to($recipients)
                    ->subject('اختبار إعدادات البريد — Queen Souhaila');
                if ($fromAddress) {
                    $message->from($fromAddress, $fromName);
                }
            }
        );
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return Mailer|MailFake
     */
    protected function resolveMailer(array $settings)
    {
        $host = trim((string) ($settings['mailHost'] ?? ''));
        if ($host === '') {
            return Mail::mailer(config('mail.default'));
        }

        $encryption = (string) ($settings['mailEncryption'] ?? 'tls');
        $port = (int) ($settings['mailPort'] ?? 587);

        Config::set('mail.mailers.admin_smtp', [
            'transport' => 'smtp',
            'scheme' => $encryption === 'ssl' ? 'smtps' : ($encryption === 'none' ? 'smtp' : null),
            'host' => $host,
            'port' => $port > 0 ? $port : 587,
            'username' => $settings['mailUsername'] ?: null,
            'password' => $settings['mailPassword'] ?: null,
            'timeout' => 15,
            'local_domain' => config('mail.mailers.smtp.local_domain'),
        ]);

        Mail::purge('admin_smtp');

        return Mail::mailer('admin_smtp');
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    protected function applyFrom(NewOrderAdminMail $mailable, array $settings): void
    {
        $address = $this->resolveFromAddress($settings);
        if ($address) {
            $name = $settings['mailFromName'] ?: (StoreSettings::get()['nameEn'] ?? 'Queen Souhaila');
            $mailable->from($address, (string) $name);
        }
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    protected function resolveFromAddress(array $settings): ?string
    {
        $candidates = [
            $settings['mailFromAddress'] ?? null,
            $settings['mailUsername'] ?? null,
            config('mail.from.address'),
        ];

        foreach ($candidates as $candidate) {
            $trimmed = trim((string) $candidate);
            if ($trimmed !== '' && filter_var($trimmed, FILTER_VALIDATE_EMAIL)) {
                return $trimmed;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public function parseRecipients(?string $raw): array
    {
        if (! $raw) {
            return [];
        }

        return array_values(array_filter(
            array_map('trim', preg_split('/[,;\s]+/', $raw) ?: []),
            fn (string $email): bool => filter_var($email, FILTER_VALIDATE_EMAIL) !== false,
        ));
    }
}
