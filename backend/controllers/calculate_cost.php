<?php
declare(strict_types=1);

use Controllers\ReservationController;

require_once __DIR__ . '/../includes/bootstrap.php';
requirePost();
requireOnline();

$required = ['full_name', 'reservation_date', 'start_time', 'duration', 'purpose', 'persons', 'student_id', 'email', 'phone'];
foreach ($required as $field) {
    if (empty($_POST[$field])) {
        jsonResponse(['error' => 'Incomplete form data.']);
    }
}

try {
    $controller = new ReservationController(getConnection());
    $cost = $controller->calculateCost($_POST);
    jsonResponse($cost);
} catch (Throwable $throwable) {
    jsonResponse(['error' => $throwable->getMessage()], 400);
}

