<?php
declare(strict_types=1);

use Controllers\ReservationController;

require_once __DIR__ . '/../includes/bootstrap.php';
requirePost();

$reservationId = (int) ($_POST['reservation_id'] ?? 0);
$reason = trim($_POST['reason'] ?? '');
$email = $_POST['email'] ?? null;
$reference = $_POST['reference'] ?? null;

if (!$reservationId) {
    jsonResponse(['error' => 'Invalid reservation ID.'], 422);
}

try {
    $controller = new ReservationController(getConnection());
    $reservation = $controller->getReservationStatus($email, $reference);
    if (!$reservation || (int) $reservation['id'] !== $reservationId) {
        jsonResponse(['error' => 'Reservation not found.'], 404);
    }

    $start = new DateTime($reservation['reservation_date'] . ' ' . $reservation['start_time'], new DateTimeZone(TIMEZONE));
    $now = new DateTime('now', new DateTimeZone(TIMEZONE));
    $diffHours = ($start->getTimestamp() - $now->getTimestamp()) / 3600;

    if ($diffHours < 24) {
        jsonResponse(['error' => 'Cancellations require at least 24 hours notice.'], 422);
    }

    $controller->updateStatus($reservationId, 'cancelled', $reason ?: 'Guest cancellation');
    $controller->updatePayment($reservationId, 'refunded');

    if ($email && $reference) {
        header('Location: ../../check_reservation.php?email=' . rawurlencode($email) . '&reference=' . rawurlencode($reference) . '&status=cancelled');
        exit;
    }

    jsonResponse(['message' => 'Reservation cancelled successfully.']);
} catch (Throwable $throwable) {
    jsonResponse(['error' => $throwable->getMessage()], 400);
}

