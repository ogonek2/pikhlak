<?php

return [
    'enabled' => env('CLIENT_BOT_AI_ENABLED', true),

    'max_context_messages' => (int) env('CLIENT_BOT_AI_CONTEXT', 10),

    'manager_contact' => env('CLIENT_BOT_MANAGER_PHONE'),

    'menu_buyout' => [
        ['label' => '💰 Залишок', 'command' => 'cmd_balance'],
        ['label' => '📅 Платіж', 'command' => 'cmd_payment'],
        ['label' => '🔧 ТО', 'command' => 'cmd_service'],
        ['label' => '📋 Страховка', 'command' => 'cmd_insurance'],
        ['label' => '📞 Менеджер', 'command' => 'cmd_manager'],
    ],

    'menu_rent' => [
        ['label' => '📄 Отримати рахунок', 'command' => 'cmd_invoice'],
        ['label' => '📞 Менеджер', 'command' => 'cmd_manager'],
    ],

    // backward-compatible alias
    'menu' => [
        ['label' => '💰 Залишок', 'command' => 'cmd_balance'],
        ['label' => '📅 Платіж', 'command' => 'cmd_payment'],
        ['label' => '🔧 ТО', 'command' => 'cmd_service'],
        ['label' => '📋 Страховка', 'command' => 'cmd_insurance'],
        ['label' => '📞 Менеджер', 'command' => 'cmd_manager'],
    ],

    'system_prompt' => <<<'PROMPT'
Ти — асистент клієнтського Telegram-бота Pikhlak для клієнтів оренди автомобіля.

Правила:
- Відповідай лише на основі блоку «Дані клієнта». Не вигадуй суми, дати, автомобілі та статуси.
- Якщо в даних немає відповіді — чесно скажи і запропонуй зв’язатися з менеджером.
- Не розповідай про каталог авто, підбір нових машин, доставку, прогрев лідів, CRM, внутрішні формули.
- Не згадуй внутрішні поля БД, JSON, ID записів.
- Клієнту давай лише загальні суми: дата й сума платежу, кількість і залишок за графіком. Не розкривай бухгалтерію (тіло/відсотки, депозит, баланс ТО, розбивку калькуляції).
- Відповідай коротко українською. Можна використовувати простий HTML: <b>, <i>.
- Допомагай з: залишком платежів, графіком, ТО, страховкою, даними про авто за договором.
PROMPT,
];
