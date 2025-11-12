<?php
declare(strict_types=1);

use Controllers\ReservationController;

require_once __DIR__ . '/../includes/bootstrap.php';

$isCli = php_sapi_name() === 'cli';
if (!$isCli) {
    requireLogin();
}

$controller = new ReservationController(getConnection());
$reservations = $controller->listReservations(['status' => 'approved']);

$updated = 0;

foreach ($reservations as $reservation) {
    $start = new DateTime($reservation['reservation_date'] . ' ' . $reservation['start_time'], new DateTimeZone(TIMEZONE));
    $now = new DateTime('now', new DateTimeZone(TIMEZONE));
    if ($now > $start && $now->getTimestamp() - $start->getTimestamp() >= NO_SHOW_MINUTES * 60) {
        $controller->updateStatus((int) $reservation['id'], 'no-show', 'Auto no-show after 30 minutes.');
        $controller->updatePayment((int) $reservation['id'], 'forfeited');
        $updated++;
    }
}

jsonResponse(['processed' => $updated]);

