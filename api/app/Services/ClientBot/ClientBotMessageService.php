<?php

namespace App\Services\ClientBot;

use App\Models\RentalClient;
use App\Services\ClientPortal\ClientPortalSettings;

/**
 * Тексти інтерактивного бота (прив’язка, self-service).
 */
class ClientBotMessageService
{
    public function __construct(
        private readonly ClientPortalSettings $fx,
    ) {}

    public function greeting(RentalClient $client): string
    {
        $firstName = explode(' ', trim($client->full_name))[0] ?? $client->full_name;
        $buyout = $this->isBuyout($client);

        if ($buyout) {
            return "Добрий день, {$firstName}.\n\n"
                ."Це бот Pikhlak для клієнтів оренди з викупом.\n\n"
                ."Оберіть пункт меню або напишіть питання, наприклад:\n"
                ."• Скільки мені залишилось платити?\n"
                ."• Коли наступне ТО?\n"
                ."• Коли наступний платіж?";
        }

        $next = $client->nextSchedulePayment();

        if (! $next) {
            return "Добрий день, {$firstName}.\n\nОберіть пункт меню нижче.";
        }

        $contract = $client->activeContract();
        $dual = $this->fx->formatDualAmount(
            (int) $client->project_id,
            (float) $next->amount,
            $contract?->currency ?? 'USD'
        );

        return "Добрий день, {$firstName}.\n\n"
            .'Дата наступного платежу: <b>'.$next->due_date->format('d.m.Y')."</b>.\n"
            .'Сума платежу: <b>'.$dual.'</b>';
    }

    public function linkPrompt(): string
    {
        return "Підключіть акаунт одним зі способів:\n\n"
            ."• Натисніть <b>«Поділитися контактом»</b>\n"
            ."• Або оберіть <b>«За номером договору»</b> і введіть номер";
    }

    public function contractNumberPrompt(): string
    {
        return 'Введіть <b>номер договору</b> одним повідомленням (наприклад: <code>PK-2024-001</code>).';
    }

    /** @return array<string, mixed> */
    public function linkKeyboard(): array
    {
        return [
            'keyboard' => [
                [['text' => '📱 Поділитися контактом', 'request_contact' => true]],
                [['text' => '📄 За номером договору']],
            ],
            'resize_keyboard' => true,
            'one_time_keyboard' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function linkedKeyboard(): array
    {
        return ['remove_keyboard' => true];
    }

    /** @return array<string, mixed> */
    public function linkedMenu(?RentalClient $client = null): array
    {
        $buyout = $client ? $this->isBuyout($client) : true;
        $items = $buyout
            ? config('client_bot_ai.menu_buyout', config('client_bot_ai.menu', []))
            : config('client_bot_ai.menu_rent', []);

        $rows = [];
        $row = [];

        foreach ($items as $item) {
            $row[] = [
                'text' => $item['label'],
                'callback_data' => $item['command'],
            ];

            if (count($row) === 2) {
                $rows[] = $row;
                $row = [];
            }
        }

        if ($row !== []) {
            $rows[] = $row;
        }

        return ['inline_keyboard' => $rows];
    }

    public function linkSuccess(RentalClient $client): string
    {
        $vehicle = $client->currentVehicle();
        $car = $vehicle ? trim($vehicle->make.' '.$vehicle->model) : 'ваш автомобіль';

        return "Акаунт прив’язано. {$client->full_name}, ви отримуватимете сповіщення щодо {$car}.";
    }

    public function linkFailed(): string
    {
        return 'Не вдалося знайти клієнта. Перевірте контакт або номер договору і спробуйте знову.';
    }

    public function isBuyout(RentalClient $client): bool
    {
        $contract = $client->activeContract();

        return (bool) ($contract?->buyout_option ?? false);
    }
}
