<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
requirePost();

$reservationId = (int) ($_POST['reservation_id'] ?? 0);
$email = $_POST['email'] ?? null;
$reference = $_POST['reference'] ?? null;

if (!$reservationId) {
    jsonResponse(['error' => 'Invalid reservation ID.'], 422);
}

if (empty($_FILES['payment_proof'])) {
    jsonResponse(['error' => 'Please upload a payment proof file.'], 422);
}

try {
    $filename = saveUpload($_FILES['payment_proof'], __DIR__ . '/../../uploads');
    $controller = new Controllers\ReservationController(getConnection());
    $controller->updatePayment($reservationId, 'pending', $filename);

    if ($email && $reference) {
        header('Location: ../../check_reservation.php?email=' . rawurlencode($email) . '&reference=' . rawurlencode($reference) . '&status=uploaded');
        exit;
    }

    jsonResponse(['message' => 'Payment proof uploaded. Awaiting verification.']);
} catch (Throwable $throwable) {
    jsonResponse(['error' => $throwable->getMessage()], 400);
}

