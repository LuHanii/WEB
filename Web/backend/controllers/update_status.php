<?php
declare(strict_types=1);

use Controllers\ReservationController;

require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Invalid request method.'], 405);
}

$payload = json_decode(file_get_contents('php://input'), true);

$id = (int) ($payload['id'] ?? 0);
$action = $payload['action'] ?? '';
$reason = $payload['reason'] ?? null;

if (!$id || !$action) {
    jsonResponse(['error' => 'Invalid payload.'], 422);
}

$statusMap = [
    'approve' => 'approved',
    'reject' => 'rejected',
    'cancel' => 'cancelled',
];

if (!isset($statusMap[$action])) {
    jsonResponse(['error' => 'Unknown action.'], 422);
}

try {
    $controller = new ReservationController(getConnection());
    $reservation = $controller->getReservationById($id);
    if (!$reservation) {
        jsonResponse(['error' => 'Reservation not found.'], 404);
    }

    if ($action === 'approve' && $reservation['payment_status'] !== 'verified') {
        jsonResponse(['error' => 'Payment must be verified before approval.'], 422);
    }

    $controller->updateStatus($id, $statusMap[$action], $reason);

    if ($action === 'reject') {
        $controller->updatePayment($id, 'refunded');
    } elseif ($action === 'cancel') {
        $controller->updatePayment($id, 'refunded');
    }

    jsonResponse(['message' => 'Status updated.']);
} catch (Throwable $throwable) {
    jsonResponse(['error' => $throwable->getMessage()], 400);
}

