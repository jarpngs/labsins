<?php

namespace App\Providers;

use App\Models\Asisten;
use App\Models\Asprak;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;
use UnexpectedValueException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ResetPassword::toMailUsing(function (CanResetPassword $user, string $token): MailMessage {
            $broker = $this->passwordResetBrokerFor($user);
            $expiresIn = config("auth.passwords.{$broker}.expire");

            return (new MailMessage)
                ->subject('Atur ulang kata sandi')
                ->line('Kami menerima permintaan untuk mengatur ulang kata sandi akun Anda.')
                ->action('Atur ulang kata sandi', route('password.reset', [
                    'broker' => $broker,
                    'token' => $token,
                ]))
                ->line("Tautan ini berlaku selama {$expiresIn} menit.")
                ->line('Jika Anda tidak meminta reset kata sandi, abaikan email ini.');
        });
    }

    private function passwordResetBrokerFor(CanResetPassword $user): string
    {
        return match (true) {
            $user instanceof Asprak => 'asprak',
            $user instanceof Asisten => 'asisten',
            default => throw new UnexpectedValueException('Unsupported password reset account type.'),
        };
    }
}
