<?php
// Database configuration (update with actual credentials)
define('DB_HOST', 'localhost');
define('DB_NAME', 'malvar_cafe');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Email configuration (placeholder values)
define('MAIL_FROM', 'reservations@malvarbatcavecafe.ph');
define('MAIL_FROM_NAME', 'Malvar Bat Cave Café');
define('MAIL_SUBJECT_PREFIX', '[Malvar Bat Cave Café]');

// General settings
define('OPERATING_OPEN_HOUR', 13); // 1 PM (24hr)
define('OPERATING_CLOSE_HOUR', 1); // 1 AM next day
define('OPERATING_CLOSE_OFFSET', 25); // 1 AM -> 25th hour of day
define('HOURLY_RATE', 50);
define('MINIMUM_HOURS', 2);
define('MINIMUM_FEE', 75);
define('PROJECTOR_RATE', 150);
define('SPEAKER_RATE', 150);
define('MAX_PERSONS', 20);
define('DOWNPAYMENT_RATE', 0.5);
define('NO_SHOW_MINUTES', 30);
define('TIMEZONE', 'Asia/Manila');

// Maintenance toggle (true = online)
$system_online = true;

