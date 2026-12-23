<?php

namespace App\Observers;

use App\Models\AppNotification;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class AppNotificationObserver implements ShouldHandleEventsAfterCommit
{
    /**
     * Kirim email setelah notifikasi berhasil dibuat
     * dan transaksi database selesai.
     */
    public function created(AppNotification $notification): void
    {
        try {
            $user = $notification->user;

            if (!$user || !$user->email) {
                return;
            }

            $amount = $notification->amount !== null
                ? 'Rp ' . number_format($notification->amount, 0, ',', '.')
                : null;

            $body = "Halo {$user->name},\n\n";
            $body .= "Ada notifikasi baru dari LET'S PAY.\n\n";
            $body .= "Judul: {$notification->title}\n";
            $body .= "Keterangan: {$notification->description}\n";

            if ($amount !== null) {
                $body .= "Jumlah: {$amount}\n";
            }

            if ($notification->recipient) {
                $body .= "Penerima: {$notification->recipient}\n";
            }

            $body .= "\nTerima kasih telah menggunakan LET'S PAY.";

            Mail::raw($body, function ($message) use ($user, $notification) {
                $message->to($user->email)
                    ->subject("LET'S PAY - {$notification->title}");
            });
        } catch (Throwable $e) {
            Log::error('Gagal mengirim email notifikasi LETS PAY', [
                'notification_id' => $notification->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
