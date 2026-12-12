<?php

namespace App\Modules\Notifications\Services;

use App\Contracts\NotificationServiceInterface;
use App\Models\User;
use App\Modules\Notifications\Mail\OrderMail;
use App\Modules\Notifications\Models\NotificationLog;
use Illuminate\Support\Facades\Mail;
use Throwable;

class NotificationService implements NotificationServiceInterface
{
    public function send(User $user, string $template, array $data = []): void
    {
        try {
            Mail::to($user->email)->send(new OrderMail($template, $data));

            $this->log($user, $template, $data, 'sent');
        } catch (Throwable $e) {
            $this->log($user, $template, $data, 'failed', $e->getMessage());
        }
    }

    private function log(User $user, string $template, array $data, string $status, ?string $error = null): void
    {
        NotificationLog::create([
            'user_id' => $user->id,
            'template' => $template,
            'channel' => 'mail',
            'status' => $status,
            'data' => $data,
            'error' => $error,
        ]);
    }
}
