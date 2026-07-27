<?php

return [
    'default_usd_uah_rate' => (float) env('CLIENT_PORTAL_USD_UAH_RATE', 45),

    'fleet_statuses' => [
        'at_base' => 'На базі',
        'rent' => 'Оренда',
        'buyout' => 'Викуп',
    ],

    'contract_modes' => [
        'buyout' => 'Викуп (оренда з правом викупу)',
        'rent' => 'Оренда',
    ],

    'rent_presets' => [
        'standard_day' => [
            'label' => 'Стандарт · доба',
            'rent_type' => 'fixed',
            'period_unit' => 'day',
            'period_cost' => 50,
            'mileage_limit' => 250,
            'excess_mileage_rate' => 0.5,
            'deposit_amount' => 500,
            'currency' => 'USD',
            'auto_renew' => true,
            'renew_term' => 1,
        ],
        'standard_week' => [
            'label' => 'Стандарт · тиждень',
            'rent_type' => 'fixed',
            'period_unit' => 'week',
            'period_cost' => 300,
            'mileage_limit' => 1500,
            'excess_mileage_rate' => 0.5,
            'deposit_amount' => 500,
            'currency' => 'USD',
            'auto_renew' => true,
            'renew_term' => 1,
        ],
        'standard_month' => [
            'label' => 'Стандарт · місяць',
            'rent_type' => 'fixed',
            'period_unit' => 'month',
            'period_cost' => 1000,
            'mileage_limit' => 4000,
            'excess_mileage_rate' => 0.4,
            'deposit_amount' => 1000,
            'currency' => 'USD',
            'auto_renew' => true,
            'renew_term' => 1,
        ],
        'taxi_4w' => [
            'label' => 'Таксі · 4 тижні',
            'rent_type' => 'fixed',
            'period_unit' => 'period_4w',
            'period_cost' => 800,
            'mileage_limit' => 5000,
            'excess_mileage_rate' => 0.35,
            'deposit_amount' => 800,
            'currency' => 'USD',
            'auto_renew' => true,
            'renew_term' => 1,
        ],
    ],

    'rent_types' => [
        'fixed' => 'Фіксований',
        'flexible' => 'Гнучкий',
    ],

    'rent_period_units' => [
        'day' => 'День',
        'week' => 'Тиждень',
        'month' => 'Місяць',
        'period_4w' => '4 тижні',
    ],

    'buyout_presets' => [
        'standard_3y' => [
            'label' => 'Стандарт · 3 роки',
            'payment_period' => 'monthly',
            'term_years' => 3,
            'interest_type' => 'full_buyout',
            'overpayment_rate' => 40,
            'one_time_commission' => 0,
            'penalty_rate' => 0,
            'penalty_after_days' => 3,
            'deposit_amount' => 0,
            'create_maintenance_deposit' => true,
            'currency' => 'UAH',
        ],
        'standard_4y' => [
            'label' => 'Стандарт · 4 роки',
            'payment_period' => 'monthly',
            'term_years' => 4,
            'interest_type' => 'full_buyout',
            'overpayment_rate' => 40,
            'one_time_commission' => 0,
            'penalty_rate' => 0,
            'penalty_after_days' => 3,
            'deposit_amount' => 0,
            'create_maintenance_deposit' => true,
            'currency' => 'UAH',
        ],
        'taxi_4w' => [
            'label' => 'Таксі · 4 тижні · 3 роки',
            'payment_period' => 'period_4w',
            'term_years' => 3,
            'interest_type' => 'full_buyout',
            'overpayment_rate' => 40,
            'one_time_commission' => 0,
            'penalty_rate' => 0,
            'penalty_after_days' => 3,
            'deposit_amount' => 500,
            'create_maintenance_deposit' => true,
            'currency' => 'USD',
        ],
    ],

    'buyout_payment_periods' => [
        'monthly' => 'Щомісячно',
        'period_4w' => 'Кожні 4 тижні',
        'weekly' => 'Щотижня',
    ],

    'buyout_term_years' => [
        1 => 'Один рік',
        2 => 'Два роки',
        3 => 'Три роки',
        4 => 'Чотири роки',
        5 => 'Пʼять років',
    ],

    'buyout_interest_types' => [
        'full_buyout' => 'Повна вартість викупу',
        'remainder' => 'Від залишку',
    ],

    'yes_no' => [
        '1' => 'Так',
        '0' => 'Ні',
    ],

    'demo_channels' => [
        [
            'slug' => 'meta',
            'name' => 'Meta (Facebook / Instagram)',
            'leads_min' => 2,
            'leads_max' => 9,
            'clicks_min' => 40,
            'clicks_max' => 120,
            'cpc' => 0.38,
            'revenue_per_lead' => 150,
        ],
        [
            'slug' => 'tiktok',
            'name' => 'TikTok',
            'leads_min' => 3,
            'leads_max' => 12,
            'clicks_min' => 60,
            'clicks_max' => 180,
            'cpc' => 0.22,
            'revenue_per_lead' => 95,
        ],
        [
            'slug' => 'youtube',
            'name' => 'YouTube',
            'leads_min' => 1,
            'leads_max' => 6,
            'clicks_min' => 25,
            'clicks_max' => 70,
            'cpc' => 0.55,
            'revenue_per_lead' => 180,
        ],
        [
            'slug' => 'instagram',
            'name' => 'Instagram',
            'leads_min' => 2,
            'leads_max' => 8,
            'clicks_min' => 35,
            'clicks_max' => 95,
            'cpc' => 0.41,
            'revenue_per_lead' => 130,
        ],
        [
            'slug' => 'olx',
            'name' => 'OLX',
            'leads_min' => 4,
            'leads_max' => 14,
            'clicks_min' => 50,
            'clicks_max' => 140,
            'cpc' => 0.15,
            'revenue_per_lead' => 75,
        ],
    ],

    'client_statuses' => [
        'active' => 'Активний',
        'paused' => 'Пауза',
        'completed' => 'Завершений',
        'archived' => 'В архіві',
    ],

    'city_knowledge' => [
        'none' => 'Немає',
        'basic' => 'Базове',
        'average' => 'Середнє',
        'good' => 'Добре',
        'excellent' => 'Відмінне',
    ],

    'payment_statuses' => [
        'pending' => 'Очікує',
        'paid' => 'Сплачено',
        'overdue' => 'Прострочено',
        'cancelled' => 'Скасовано',
    ],

    'payment_types' => [
        'rent' => 'Оренда / викуп',
        'down_payment' => 'Перший внесок',
        'deposit' => 'Застава',
        'to_balance' => 'Баланс ТО (поповнення)',
        'to_spend' => 'Баланс ТО (списання)',
        'insurance' => 'Страховка',
        'service' => 'Сервіс',
        'other' => 'Інше',
    ],

    'contract_statuses' => [
        'active' => 'Активний',
        'completed' => 'Завершений',
        'cancelled' => 'Скасований',
        'paused' => 'Пауза',
    ],

    'maintenance_statuses' => [
        'planned' => 'Заплановано',
        'scheduled' => 'Призначено',
        'completed' => 'Виконано',
        'cancelled' => 'Скасовано',
    ],

    'maintenance_types' => [
        'service' => 'ТО / сервіс',
        'oil_change' => 'Заміна оливи',
        'inspection' => 'Техогляд',
        'other' => 'Інше',
    ],
];
