<?php

namespace App\Jobs;

use App\Models\Campista;
use App\Models\EquipeTrabalho;
use App\Models\User;
use Filament\Notifications\DatabaseNotification as FilamentDatabaseNotification;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Ramsey\Uuid\Uuid;

class SendNewRegistrationNotification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  class-string<Campista|EquipeTrabalho>  $registrationType
     */
    public function __construct(
        public string $registrationType,
        public int $registrationId,
        public string $registrationName,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        DB::transaction(function (): void {
            if (! $this->registrationType::query()->lockForUpdate()->find($this->registrationId, ['id'])) {
                return;
            }

            User::query()
                ->select('id')
                ->chunkById(100, function (Collection $recipients): void {
                    $recipients->each(function (User $recipient): void {
                        $recipient->notifications()->firstOrCreate(
                            ['id' => self::notificationId($this->registrationType, $this->registrationId, $recipient->getKey())],
                            [
                                'type' => FilamentDatabaseNotification::class,
                                'data' => $this->notification()->getDatabaseMessage(),
                                'read_at' => null,
                            ],
                        );
                    });
                });
        }, attempts: 3);
    }

    public static function deleteFor(Campista|EquipeTrabalho $registration): void
    {
        $notifications = DB::table('notifications')
            ->where('type', FilamentDatabaseNotification::class)
            ->where('notifiable_type', (new User)->getMorphClass());

        // Use the existing notification IDs so messages sent before this change can be removed too.
        (clone $notifications)->select('notifiable_id')->distinct()
            ->chunkById(100, function (Collection $recipients) use ($notifications, $registration): void {
                $ids = $recipients->map(fn ($recipient) => self::notificationId(
                    $registration::class,
                    $registration->getKey(),
                    $recipient->notifiable_id,
                ));

                (clone $notifications)->whereIn('id', $ids)->delete();
            }, 'notifiable_id');
    }

    private static function notificationId(string $registrationType, int $registrationId, int|string $userId): string
    {
        return Uuid::uuid5(
            Uuid::NAMESPACE_URL,
            implode('|', [self::class, $registrationType, $registrationId, $userId]),
        )->toString();
    }

    private function notification(): Notification
    {
        return Notification::make()
            ->info()
            ->title('Nova inscrição')
            ->body(new HtmlString($this->body()));
    }

    private function body(): string
    {
        if ($this->registrationType === Campista::class) {
            return 'Uma nova inscrição foi enviada, para a família: <strong>'
                .e(mb_strtoupper($this->registrationName))
                .'</strong> acesse as inscrições para mais detalhes.';
        }

        return 'Uma nova inscrição para equipe de trabalho foi enviada, para a família: '
            .'<strong>'.e(mb_strtoupper($this->registrationName)).'</strong> '
            .'acesse as inscrições da equipe de trabalho para mais detalhes.';
    }
}
