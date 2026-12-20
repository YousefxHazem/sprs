<?php

return [
    // The Python prediction service (ml/service/app.py).
    'service_url' => env('SPRS_SERVICE_URL', 'http://127.0.0.1:5001'),
    'service_key' => env('SPRS_API_KEY', ''),
    'service_timeout' => (int) env('SPRS_SERVICE_TIMEOUT', 30),

    // Bahrain working week: Sunday to Thursday.
    'weekend_days' => [5, 6], // Carbon: 5 = Friday, 6 = Saturday

    // Send email alerts as well as in-app alerts. With MAIL_MAILER=log they are written to the log.
    'email_alerts' => (bool) env('SPRS_EMAIL_ALERTS', true),
];
