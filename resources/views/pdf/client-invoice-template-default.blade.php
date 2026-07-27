@verbatim
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <title>Рахунок {{invoice_number}}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111; }
        h1 { font-size: 20px; margin-bottom: 4px; }
        .muted { color: #666; }
        .box { border: 1px solid #ddd; padding: 12px; margin-top: 16px; }
        .row { margin-bottom: 8px; }
        .amount { font-size: 22px; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Рахунок на оплату</h1>
    <div class="muted">№ {{invoice_number}} · {{date}}</div>

    <div class="box">
        <div class="row"><strong>Клієнт:</strong> {{client_name}}</div>
        <div class="row"><strong>Автомобіль:</strong> {{vehicle}}</div>
        <div class="row"><strong>Призначення:</strong> Платіж за договором оренди</div>
        <div class="row"><strong>Термін оплати:</strong> {{due_date}}</div>
        <div class="row amount">{{amount_dual}}</div>
    </div>

    <div class="box">
        <div class="row"><strong>Оплатити онлайн:</strong></div>
        <div class="row">{{payment_url}}</div>
    </div>
</body>
</html>
@endverbatim
